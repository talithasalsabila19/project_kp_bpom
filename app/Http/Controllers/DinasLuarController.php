<?php

namespace App\Http\Controllers;

use App\Models\DinasLuar;
use App\Models\Notifikasi;
use App\Models\PersonelDinas;
use App\Models\RencanaKerja;
use App\Models\SubKegiatan;
use App\Models\User;
use App\Services\AuditService;
use App\Services\BudgetService;
use App\Services\ConflictCheckService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DinasLuarController extends Controller
{
    public function create(Request $request, ConflictCheckService $conflictService): View
    {
        $user = $request->user();
        $subKegiatanList = SubKegiatan::where('is_active', true)->orderBy('kode')->get();
        $staffList = User::with('subKegiatan')
            ->whereHas('role', fn ($q) => $q->where('name', 'staff'))
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $rencanaKerja = null;
        if ($rkId = $request->integer('rencana_kerja_id')) {
            $rencanaKerja = RencanaKerja::where('user_id', $user->id)->find($rkId);
        }

        $pengajuanSaya = DinasLuar::with(['personel', 'subKegiatan'])
            ->where(function ($q) use ($user) {
                $q->where('pic_user_id', $user->id)
                    ->orWhereHas('personelLinks', fn ($sub) => $sub->where('user_id', $user->id));
            })
            ->latest()
            ->take(5)
            ->get();

        $defaultStart = $rencanaKerja?->tanggal_mulai?->toDateString() ?? Carbon::today()->addDays(2)->toDateString();
        $defaultEnd = $rencanaKerja?->tanggal_selesai?->toDateString() ?? Carbon::today()->addDays(3)->toDateString();
        $availability = $conflictService->availabilityMap($defaultStart, $defaultEnd);

        return view('dinas-luar.create', compact(
            'user',
            'subKegiatanList',
            'staffList',
            'rencanaKerja',
            'pengajuanSaya',
            'defaultStart',
            'defaultEnd',
            'availability'
        ));
    }

    public function checkConflict(Request $request, ConflictCheckService $conflictService): JsonResponse
    {
        $start = $request->get('tanggal_berangkat');
        $end = $request->get('tanggal_pulang');
        $excludeId = $request->integer('exclude_id') ?: null;
        $userIds = $request->input('personel_ids', []);

        if (! $start || ! $end) {
            return response()->json(['conflicts' => [], 'availability' => []]);
        }

        return response()->json([
            'conflicts' => $conflictService->check((array) $userIds, $start, $end, $excludeId),
            'availability' => $conflictService->availabilityMap($start, $end, $excludeId),
        ]);
    }

    public function store(Request $request, ConflictCheckService $conflictService, BudgetService $budgetService): RedirectResponse
    {
        $isDraft = $request->input('action') === 'draft';

        $validated = $request->validate([
            'rencana_kerja_id' => ['nullable', 'exists:rencana_kerja,id'],
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'sub_kegiatan_id' => ['required', 'exists:sub_kegiatan,id'],
            'tujuan' => ['required', 'string', 'max:150'],
            'tanggal_berangkat' => ['required', 'date'],
            'tanggal_pulang' => ['required', 'date', 'after_or_equal:tanggal_berangkat'],
            'nomor_surat_tugas' => ['nullable', 'string', 'max:120'],
            'link_surat_tugas' => ['nullable', 'url', 'max:500'],
            'link_sppd' => ['nullable', 'url', 'max:500'],
            'personel_ids' => ['required', 'array', 'min:1'],
            'personel_ids.*' => ['exists:users,id'],
            'biaya_transportasi' => ['required', 'numeric', 'min:0'],
            'biaya_uang_harian' => ['required', 'numeric', 'min:0'],
            'biaya_penginapan' => ['required', 'numeric', 'min:0'],
            'biaya_lainnya' => ['required', 'numeric', 'min:0'],
            'ada_penginapan' => ['nullable', 'boolean'],
            'dasar_penugasan' => ['nullable', 'string', 'max:1000'],
        ], [
            'nama_kegiatan.required' => 'Nama kegiatan wajib diisi.',
            'tujuan.required' => 'Tujuan kabupaten/kota wajib diisi.',
            'tanggal_pulang.after_or_equal' => 'Tanggal pulang tidak boleh sebelum tanggal berangkat.',
            'personel_ids.required' => 'Pilih minimal 1 personel yang mengikuti dinas luar.',
        ]);

        $personelIds = array_values(array_unique(array_map('intval', $validated['personel_ids'])));
        if (! in_array($request->user()->id, $personelIds, true)) {
            array_unshift($personelIds, $request->user()->id);
        }

        // Cek bentrok otomatis (server-side enforcement)
        $conflicts = $conflictService->check($personelIds, $validated['tanggal_berangkat'], $validated['tanggal_pulang']);
        if (! $isDraft && ! empty($conflicts)) {
            $msgs = array_map(
                fn ($c) => "{$c['nama']} ({$c['nip']}) bentrok dengan {$c['kegiatan']} pada {$c['tanggal']}",
                array_slice($conflicts, 0, 5)
            );
            return back()
                ->withInput()
                ->withErrors(['personel_ids' => 'Terdeteksi bentrok jadwal: ' . implode('; ', $msgs) . '. Ubah tanggal atau personel terlebih dahulu.']);
        }

        $totalBiaya = (float) $validated['biaya_transportasi']
            + (float) $validated['biaya_uang_harian']
            + (float) $validated['biaya_penginapan']
            + (float) $validated['biaya_lainnya'];

        $perPersonel = count($personelIds) > 0 ? round($totalBiaya / count($personelIds), 2) : 0;
        $hasNomorSt = ! empty(trim((string) ($validated['nomor_surat_tugas'] ?? '')));
        $status = $isDraft
            ? 'draft'
            : ($hasNomorSt ? 'terjadwal' : 'menunggu_nomor_surat');

        // Hindari penghitungan ganda bila dinas luar terhubung ke rencana kerja yang sudah berkomitmen
        $linkedToRk = ! empty($validated['rencana_kerja_id']);
        $komitmenDinas = ($isDraft || $linkedToRk) ? 0.0 : $totalBiaya;

        $dinas = DB::transaction(function () use ($validated, $request, $personelIds, $totalBiaya, $perPersonel, $hasNomorSt, $status, $komitmenDinas, $conflicts, $isDraft, $budgetService) {
            if ($komitmenDinas > 0) {
                $tahun = (int) Carbon::parse($validated['tanggal_berangkat'])->year;
                $budgetService->adjustCommitment(
                    (int) $validated['sub_kegiatan_id'],
                    $tahun,
                    0.0,
                    $komitmenDinas,
                    'Dinas Luar: ' . $validated['nama_kegiatan']
                );
            }

            $dl = DinasLuar::create([
                'rencana_kerja_id' => $validated['rencana_kerja_id'] ?? null,
                'pic_user_id' => $request->user()->id,
                'sub_kegiatan_id' => $validated['sub_kegiatan_id'],
                'nama_kegiatan' => $validated['nama_kegiatan'],
                'tujuan' => $validated['tujuan'],
                'tanggal_berangkat' => $validated['tanggal_berangkat'],
                'tanggal_pulang' => $validated['tanggal_pulang'],
                'nomor_surat_tugas' => $hasNomorSt ? trim($validated['nomor_surat_tugas']) : null,
                'status_surat_tugas' => $hasNomorSt ? 'terbit' : 'menunggu_nomor',
                'link_surat_tugas' => $validated['link_surat_tugas'] ?? null,
                'status_sppd' => ! empty($validated['link_sppd']) ? 'terbit' : 'menunggu_terbit',
                'link_sppd' => $validated['link_sppd'] ?? null,
                'biaya_transportasi' => $validated['biaya_transportasi'],
                'biaya_uang_harian' => $validated['biaya_uang_harian'],
                'biaya_penginapan' => $validated['biaya_penginapan'],
                'biaya_lainnya' => $validated['biaya_lainnya'],
                'estimasi_biaya' => $totalBiaya,
                'nominal_komitmen' => $komitmenDinas,
                'ada_penginapan' => $request->boolean('ada_penginapan') || (float) $validated['biaya_penginapan'] > 0,
                'dasar_penugasan' => $validated['dasar_penugasan'] ?? null,
                'status' => $status,
                'ada_bentrok' => ! empty($conflicts),
                'catatan_bentrok' => ! empty($conflicts) ? json_encode($conflicts) : null,
                'persiapan_checklist' => [
                    'surat_tugas' => $hasNomorSt,
                    'sppd' => ! empty($validated['link_sppd']),
                    'konfirmasi_personel' => false,
                    'jadwal_keberangkatan' => false,
                ],
            ]);

            foreach ($personelIds as $uid) {
                $isPic = $uid === $request->user()->id;
                PersonelDinas::create([
                    'dinas_luar_id' => $dl->id,
                    'user_id' => $uid,
                    'peran' => $isPic ? 'pic' : 'anggota',
                    'estimasi_biaya_personel' => $perPersonel,
                    'status_konfirmasi' => $isPic ? 'dikonfirmasi' : 'terjadwal',
                ]);

                if (! $isDraft) {
                    Notifikasi::create([
                        'user_id' => $uid,
                        'tipe' => $hasNomorSt ? 'persiapan_dinas' : 'surat_tugas',
                        'judul' => $isPic ? 'Jadwal Dinas Luar Tercatat' : 'Anda Dijadwalkan Dinas Luar',
                        'pesan' => sprintf(
                            'Anda dijadwalkan mengikuti kegiatan %s di %s pada %s s.d. %s%s.',
                            $dl->nama_kegiatan,
                            $dl->tujuan,
                            $dl->tanggal_berangkat->format('d M Y'),
                            $dl->tanggal_pulang->format('d M Y'),
                            $hasNomorSt ? " (ST: {$dl->nomor_surat_tugas})" : ' (Menunggu Nomor ST)'
                        ),
                        'tautan' => '/dinas-luar/' . $dl->id . '/persiapan',
                        'referensi_tipe' => 'dinas_luar',
                        'referensi_id' => $dl->id,
                        'level' => $hasNomorSt ? 'success' : 'info',
                    ]);
                }
            }

            AuditService::log(
                $isDraft ? 'buat_draft_dinas_luar' : 'simpan_dinas_luar',
                'dinas_luar',
                $dl->id,
                null,
                [
                    'nama_kegiatan' => $dl->nama_kegiatan,
                    'tujuan' => $dl->tujuan,
                    'tanggal' => [$dl->tanggal_berangkat->toDateString(), $dl->tanggal_pulang->toDateString()],
                    'personel_ids' => $personelIds,
                    'estimasi_biaya' => $totalBiaya,
                ],
                'Menyimpan jadwal dinas luar: ' . $dl->nama_kegiatan
            );

            return $dl;
        });

        return redirect()
            ->route('dinas-luar.success', $dinas)
            ->with('success', $isDraft ? 'Jadwal dinas luar disimpan sebagai draft.' : 'Jadwal dinas luar berhasil disimpan.');
    }

    public function success(DinasLuar $dinasLuar): View
    {
        Gate::authorize('view', $dinasLuar);
        $dinasLuar->load(['pic', 'personel', 'subKegiatan']);
        return view('dinas-luar.success', compact('dinasLuar'));
    }

    public function show(DinasLuar $dinasLuar): View
    {
        Gate::authorize('view', $dinasLuar);
        $dinasLuar->load(['pic', 'personel', 'subKegiatan', 'rencanaKerja', 'kartuKendaliSpj']);
        return view('dinas-luar.show', compact('dinasLuar'));
    }

    public function persiapan(DinasLuar $dinasLuar): View
    {
        Gate::authorize('view', $dinasLuar);
        $dinasLuar->load(['pic', 'personel', 'subKegiatan']);
        return view('dinas-luar.persiapan', compact('dinasLuar'));
    }

    public function updatePersiapan(Request $request, DinasLuar $dinasLuar): RedirectResponse
    {
        Gate::authorize('view', $dinasLuar);

        $checklist = [
            'surat_tugas' => $request->boolean('surat_tugas'),
            'sppd' => $request->boolean('sppd'),
            'konfirmasi_personel' => $request->boolean('konfirmasi_personel'),
            'jadwal_keberangkatan' => $request->boolean('jadwal_keberangkatan'),
        ];

        $dinasLuar->update(['persiapan_checklist' => $checklist]);

        AuditService::log('update_checklist_persiapan', 'dinas_luar', $dinasLuar->id, null, $checklist, 'Memperbarui checklist persiapan dinas luar.');

        return back()->with('success', 'Checklist persiapan dinas berhasil diperbarui.');
    }

    public function jadwalSaya(Request $request): View
    {
        $user = $request->user();

        $query = DinasLuar::with(['pic', 'personel', 'subKegiatan', 'kartuKendaliSpj'])
            ->where(function ($q) use ($user) {
                $q->where('pic_user_id', $user->id)
                    ->orWhereHas('personelLinks', fn ($sub) => $sub->where('user_id', $user->id));
            });

        if ($bulan = $request->integer('bulan')) {
            $query->whereMonth('tanggal_berangkat', $bulan);
        }
        if ($tahun = $request->integer('tahun')) {
            $query->whereYear('tanggal_berangkat', $tahun);
        }
        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        $jadwal = $query->orderByDesc('tanggal_berangkat')->get();

        $events = $jadwal->map(fn (DinasLuar $dl) => [
            'id' => $dl->id,
            'title' => $dl->nama_kegiatan . ' — ' . $dl->tujuan,
            'start' => $dl->tanggal_berangkat->toDateString(),
            'end' => $dl->tanggal_pulang->copy()->addDay()->toDateString(),
            'url' => route('dinas-luar.show', $dl->id),
            'backgroundColor' => match ($dl->status) {
                'selesai' => '#08A956',
                'menunggu_nomor_surat' => '#D97706',
                'draft' => '#64748B',
                default => '#004282',
            },
            'borderColor' => 'transparent',
            'extendedProps' => [
                'tujuan' => $dl->tujuan,
                'pic' => $dl->pic?->name ?? '-',
                'personel' => $dl->personel->pluck('name')->implode(', '),
                'status' => $dl->label_status,
            ],
        ])->values();

        return view('dinas-luar.jadwal-saya', compact('jadwal', 'events'));
    }

    public function kalenderTim(Request $request): View
    {
        $query = DinasLuar::with(['pic', 'personel'])
            ->whereNotIn('status', ['draft', 'dibatalkan']);

        if ($tahun = $request->integer('tahun')) {
            $query->whereYear('tanggal_berangkat', $tahun);
        }

        $jadwalTim = $query->orderByDesc('tanggal_berangkat')->get();

        // Batasi informasi sensitif (tanpa rincian nominal biaya per orang di kalender tim)
        $events = $jadwalTim->map(fn (DinasLuar $dl) => [
            'id' => $dl->id,
            'title' => $dl->nama_kegiatan . ' (' . $dl->tujuan . ')',
            'start' => $dl->tanggal_berangkat->toDateString(),
            'end' => $dl->tanggal_pulang->copy()->addDay()->toDateString(),
            'backgroundColor' => $dl->pic_user_id === $request->user()->id ? '#004282' : '#08A956',
            'borderColor' => 'transparent',
            'extendedProps' => [
                'kegiatan' => $dl->nama_kegiatan,
                'tujuan' => $dl->tujuan,
                'tanggal' => $dl->tanggal_berangkat->format('d M Y') . ' – ' . $dl->tanggal_pulang->format('d M Y'),
                'pic' => $dl->pic?->name ?? '-',
                'personel' => $dl->personel->pluck('name')->implode(', '),
                'status' => $dl->label_status,
            ],
        ])->values();

        return view('dinas-luar.kalender-tim', compact('jadwalTim', 'events'));
    }

    public function updateNomorSt(Request $request, DinasLuar $dinasLuar): RedirectResponse
    {
        Gate::authorize('update', $dinasLuar);

        $validated = $request->validate([
            'nomor_surat_tugas' => ['required', 'string', 'max:120'],
            'link_surat_tugas' => ['nullable', 'url', 'max:500'],
            'link_sppd' => ['nullable', 'url', 'max:500'],
        ]);

        $lama = $dinasLuar->only(['nomor_surat_tugas', 'status_surat_tugas', 'status', 'link_surat_tugas', 'link_sppd']);

        $dinasLuar->update([
            'nomor_surat_tugas' => trim($validated['nomor_surat_tugas']),
            'status_surat_tugas' => 'terbit',
            'link_surat_tugas' => $validated['link_surat_tugas'] ?? $dinasLuar->link_surat_tugas,
            'link_sppd' => $validated['link_sppd'] ?? $dinasLuar->link_sppd,
            'status_sppd' => ! empty($validated['link_sppd']) ? 'terbit' : $dinasLuar->status_sppd,
            'status' => $dinasLuar->status === 'menunggu_nomor_surat' ? 'terjadwal' : $dinasLuar->status,
        ]);

        foreach ($dinasLuar->personel()->get() as $person) {
            Notifikasi::create([
                'user_id' => $person->id,
                'tipe' => 'surat_tugas',
                'judul' => 'Surat Tugas Sudah Tersedia',
                'pesan' => "Nomor ST {$dinasLuar->nomor_surat_tugas} telah tercatat untuk kegiatan {$dinasLuar->nama_kegiatan} ({$dinasLuar->tujuan}).",
                'tautan' => '/dinas-luar/' . $dinasLuar->id,
                'referensi_tipe' => 'dinas_luar',
                'referensi_id' => $dinasLuar->id,
                'level' => 'info',
            ]);
        }

        AuditService::log('input_nomor_st', 'dinas_luar', $dinasLuar->id, $lama, $dinasLuar->only(['nomor_surat_tugas', 'status_surat_tugas', 'status']), 'Input nomor Surat Tugas resmi.');

        return back()->with('success', 'Nomor Surat Tugas berhasil disimpan.');
    }

    public function destroy(DinasLuar $dinasLuar, BudgetService $budgetService): RedirectResponse
    {
        Gate::authorize('delete', $dinasLuar);

        DB::transaction(function () use ($dinasLuar, $budgetService) {
            $budgetService->releaseDinasLuarCommitment($dinasLuar);
            AuditService::log('hapus_dinas_luar', 'dinas_luar', $dinasLuar->id, $dinasLuar->only(['nama_kegiatan', 'tujuan', 'estimasi_biaya']), null, 'Menghapus draft/pengajuan dinas luar.');
            $dinasLuar->delete();
        });

        return redirect()->route('dinas-luar.jadwal-saya')->with('success', 'Jadwal dinas luar berhasil dihapus.');
    }
}
