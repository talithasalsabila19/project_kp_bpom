<?php

namespace App\Http\Controllers\Ketua;

use App\Http\Controllers\Controller;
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
use Illuminate\View\View;

class DinasLuarController extends Controller
{
    public function index(): View
    {
        $daftarDinas = DinasLuar::with(['pic:id,name,role_id', 'pic.role:id,name', 'personel:id,name', 'subKegiatan:id,nama'])
            ->whereNotIn('status', ['draft'])
            ->orderByDesc('tanggal_berangkat')
            ->get();

        $pengajuanMenunggu = $daftarDinas->whereIn('status', ['menunggu_validasi', 'menunggu_nomor_surat'])->values();

        return view('ketua.dinas-luar.index', compact('daftarDinas', 'pengajuanMenunggu'));
    }

    public function pending(): View
    {
        $pengajuanMenunggu = DinasLuar::with(['pic:id,name,kode_pegawai', 'personel:id,name,kode_pegawai', 'subKegiatan:id,nama'])
            ->whereIn('status', ['menunggu_validasi', 'menunggu_nomor_surat'])
            ->orderBy('tanggal_berangkat')
            ->get();

        return view('ketua.dinas-luar.pending', compact('pengajuanMenunggu'));
    }

    public function show(DinasLuar $dinasLuar, BudgetService $budgetService): View
    {
        $dinasLuar->load(['pic', 'personel', 'subKegiatan', 'rencanaKerja', 'kartuKendaliSpj']);

        if (in_array($dinasLuar->status, ['menunggu_validasi', 'menunggu_nomor_surat'], true)) {
            $tahun = (int) ($dinasLuar->tanggal_berangkat?->year ?? now()->year);
            $paguSummary = $budgetService->getSummary((int) $dinasLuar->sub_kegiatan_id, $tahun, (float) $dinasLuar->nominal_komitmen);
            $sisaSaatIni = $paguSummary['sisa_pagu'] ?? 0;
            $estimasiSetelahAcc = $sisaSaatIni - ($dinasLuar->nominal_komitmen > 0 ? 0 : (float) $dinasLuar->estimasi_biaya);

            return view('ketua.dinas-luar.approval', compact('dinasLuar', 'paguSummary', 'sisaSaatIni', 'estimasiSetelahAcc'));
        }

        return view('ketua.dinas-luar.show', compact('dinasLuar'));
    }

    public function approve(Request $request, DinasLuar $dinasLuar, ConflictCheckService $conflictService): RedirectResponse
    {
        $validated = $request->validate([
            'catatan_persetujuan' => ['nullable', 'string', 'max:1000'],
        ]);

        $personelIds = $dinasLuar->personel()->pluck('users.id')->push($dinasLuar->pic_user_id)->unique()->all();
        $conflicts = $conflictService->check(
            $personelIds,
            $dinasLuar->tanggal_berangkat->toDateString(),
            $dinasLuar->tanggal_pulang->toDateString(),
            $dinasLuar->id
        );

        if (! empty($conflicts)) {
            $msgs = array_map(fn ($c) => "{$c['nama']} bentrok dengan {$c['kegiatan']} ({$c['tanggal']})", array_slice($conflicts, 0, 3));

            return back()->withErrors(['conflict' => 'Tidak dapat menyetujui karena bentrok jadwal: ' . implode('; ', $msgs)]);
        }

        DB::transaction(function () use ($dinasLuar, $validated, $personelIds): void {
            $lama = $dinasLuar->only(['status']);
            $dinasLuar->status = 'terjadwal';
            if (! empty($validated['catatan_persetujuan'])) {
                $dinasLuar->dasar_penugasan = trim(($dinasLuar->dasar_penugasan ? $dinasLuar->dasar_penugasan . "\n" : '') . 'Catatan Ketua Tim: ' . $validated['catatan_persetujuan']);
            }
            $dinasLuar->save();

            foreach ($personelIds as $uid) {
                Notifikasi::create([
                    'user_id' => $uid,
                    'tipe' => 'persiapan_dinas',
                    'judul' => 'Jadwal Dinas Luar Disetujui Ketua Tim',
                    'pesan' => "Dinas luar \"{$dinasLuar->nama_kegiatan}\" ({$dinasLuar->tujuan}) pada {$dinasLuar->tanggal_berangkat->format('d M Y')} telah divalidasi.",
                    'tautan' => route('dinas-luar.show', $dinasLuar->id),
                    'referensi_tipe' => 'dinas_luar',
                    'referensi_id' => $dinasLuar->id,
                    'level' => 'success',
                ]);
            }

            AuditService::log(
                'acc_dinas_luar',
                'dinas_luar',
                $dinasLuar->id,
                $lama,
                ['status' => 'terjadwal'],
                "Ketua Tim menyetujui dinas luar: {$dinasLuar->nama_kegiatan}"
            );
        });

        return redirect()
            ->route('ketua.dinas-luar.index')
            ->with('success', "Dinas luar \"{$dinasLuar->nama_kegiatan}\" berhasil disetujui.");
    }

    public function reject(Request $request, DinasLuar $dinasLuar, BudgetService $budgetService): RedirectResponse
    {
        $validated = $request->validate([
            'catatan_persetujuan' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($dinasLuar, $validated, $budgetService): void {
            $lama = $dinasLuar->only(['status', 'nominal_komitmen']);
            if ((float) $dinasLuar->nominal_komitmen > 0) {
                $budgetService->releaseDinasLuarCommitment($dinasLuar);
                $dinasLuar->nominal_komitmen = 0;
            }
            $dinasLuar->status = 'dibatalkan';
            $dinasLuar->save();

            Notifikasi::create([
                'user_id' => $dinasLuar->pic_user_id,
                'tipe' => 'perubahan_jadwal',
                'judul' => 'Pengajuan Dinas Luar Ditolak / Perlu Revisi',
                'pesan' => "Pengajuan \"{$dinasLuar->nama_kegiatan}\" ditolak Ketua Tim" . (! empty($validated['catatan_persetujuan']) ? ': ' . $validated['catatan_persetujuan'] : '.'),
                'tautan' => route('dinas-luar.show', $dinasLuar->id),
                'referensi_tipe' => 'dinas_luar',
                'referensi_id' => $dinasLuar->id,
                'level' => 'warning',
            ]);

            AuditService::log(
                'tolak_dinas_luar',
                'dinas_luar',
                $dinasLuar->id,
                $lama,
                ['status' => 'dibatalkan'],
                "Ketua Tim menolak dinas luar: {$dinasLuar->nama_kegiatan}"
            );
        });

        return redirect()
            ->route('ketua.dinas-luar.index')
            ->with('success', "Pengajuan \"{$dinasLuar->nama_kegiatan}\" telah ditolak.");
    }

    public function create(Request $request, ConflictCheckService $conflictService, BudgetService $budgetService): View
    {
        $user = $request->user();
        $subKegiatanList = SubKegiatan::where('is_active', true)->orderBy('kode')->get();
        $rencanaKerjaList = RencanaKerja::with('subKegiatan')
            ->whereIn('status_dokumen', ['disetujui', 'diajukan'])
            ->latest()
            ->take(20)
            ->get();

        $pegawaiList = User::with(['role', 'subKegiatan'])
            ->where('is_active', true)
            ->whereHas('role', fn ($q) => $q->whereIn('name', ['staff', 'ketua_tim']))
            ->orderBy('name')
            ->get();

        $jadwalSaya = DinasLuar::with(['personel', 'subKegiatan'])
            ->where(function ($q) use ($user) {
                $q->where('pic_user_id', $user->id)
                    ->orWhereHas('personelLinks', fn ($sub) => $sub->where('user_id', $user->id));
            })
            ->latest('tanggal_berangkat')
            ->take(4)
            ->get();

        $defaultStart = Carbon::today()->addDays(2)->toDateString();
        $defaultEnd = Carbon::today()->addDays(3)->toDateString();
        $availability = $conflictService->availabilityMap($defaultStart, $defaultEnd);

        $firstSubId = $subKegiatanList->first()?->id;
        $defaultPagu = $firstSubId ? $budgetService->getSummary($firstSubId, (int) now()->year) : ['sisa_pagu' => 0];

        return view('ketua.dinas-luar.create', compact(
            'user',
            'subKegiatanList',
            'rencanaKerjaList',
            'pegawaiList',
            'jadwalSaya',
            'defaultStart',
            'defaultEnd',
            'availability',
            'defaultPagu',
        ));
    }

    public function checkConflict(Request $request, ConflictCheckService $conflictService): JsonResponse
    {
        $start = $request->get('tanggal_berangkat');
        $end = $request->get('tanggal_pulang');
        $userIds = $request->input('personel_ids', []);

        if (! $start || ! $end) {
            return response()->json(['conflicts' => [], 'availability' => []]);
        }

        return response()->json([
            'conflicts' => $conflictService->check((array) $userIds, $start, $end),
            'availability' => $conflictService->availabilityMap($start, $end),
        ]);
    }

    public function store(Request $request, ConflictCheckService $conflictService, BudgetService $budgetService): RedirectResponse
    {
        $validated = $request->validate([
            'rencana_kerja_id' => ['nullable', 'exists:rencana_kerja,id'],
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'sub_kegiatan_id' => ['required', 'exists:sub_kegiatan,id'],
            'tujuan' => ['required', 'string', 'max:150'],
            'tanggal_berangkat' => ['required', 'date'],
            'tanggal_pulang' => ['required', 'date', 'after_or_equal:tanggal_berangkat'],
            'personel_ids' => ['required', 'array', 'min:1'],
            'personel_ids.*' => ['exists:users,id'],
            'estimasi_per_orang' => ['required', 'numeric', 'min:0'],
            'status_surat_tugas' => ['required', 'in:menyusul,terbit'],
            'nomor_surat_tugas' => ['nullable', 'string', 'max:120'],
            'dasar_penugasan' => ['nullable', 'string', 'max:1000'],
        ]);

        $personelIds = array_values(array_unique(array_map('intval', $validated['personel_ids'])));
        $conflicts = $conflictService->check($personelIds, $validated['tanggal_berangkat'], $validated['tanggal_pulang']);

        if (! empty($conflicts)) {
            $msgs = array_map(fn ($c) => "{$c['nama']} ({$c['nip']}) bentrok dengan {$c['kegiatan']} pada {$c['tanggal']}", array_slice($conflicts, 0, 5));

            return back()->withInput()->withErrors(['personel_ids' => 'Terdeteksi bentrok jadwal: ' . implode('; ', $msgs)]);
        }

        $perOrang = (float) $validated['estimasi_per_orang'];
        $totalBiaya = $perOrang * count($personelIds);
        $linkedToRk = ! empty($validated['rencana_kerja_id']);
        $komitmenDinas = $linkedToRk ? 0.0 : $totalBiaya;
        $picId = $personelIds[0];
        $hasSt = $validated['status_surat_tugas'] === 'terbit' && ! empty(trim((string) ($validated['nomor_surat_tugas'] ?? '')));

        $dinas = DB::transaction(function () use ($validated, $personelIds, $perOrang, $totalBiaya, $komitmenDinas, $picId, $hasSt, $budgetService) {
            if ($komitmenDinas > 0) {
                $tahun = (int) Carbon::parse($validated['tanggal_berangkat'])->year;
                $budgetService->adjustCommitment(
                    (int) $validated['sub_kegiatan_id'],
                    $tahun,
                    0.0,
                    $komitmenDinas,
                    'Dinas Luar Ketua: ' . $validated['nama_kegiatan']
                );
            }

            $dl = DinasLuar::create([
                'rencana_kerja_id' => $validated['rencana_kerja_id'] ?? null,
                'pic_user_id' => $picId,
                'sub_kegiatan_id' => (int) $validated['sub_kegiatan_id'],
                'nama_kegiatan' => $validated['nama_kegiatan'],
                'tujuan' => $validated['tujuan'],
                'tanggal_berangkat' => $validated['tanggal_berangkat'],
                'tanggal_pulang' => $validated['tanggal_pulang'],
                'nomor_surat_tugas' => $hasSt ? trim((string) $validated['nomor_surat_tugas']) : null,
                'status_surat_tugas' => $hasSt ? 'terbit' : 'menunggu_nomor',
                'status_sppd' => $hasSt ? 'terbit' : 'menunggu_terbit',
                'biaya_transportasi' => $totalBiaya,
                'biaya_uang_harian' => 0,
                'biaya_penginapan' => 0,
                'biaya_lainnya' => 0,
                'estimasi_biaya' => $totalBiaya,
                'nominal_komitmen' => $komitmenDinas,
                'ada_penginapan' => false,
                'dasar_penugasan' => $validated['dasar_penugasan'] ?? null,
                'status' => 'terjadwal',
                'ada_bentrok' => false,
                'persiapan_checklist' => [
                    'surat_tugas' => $hasSt,
                    'sppd' => $hasSt,
                    'konfirmasi_personel' => true,
                    'jadwal_keberangkatan' => false,
                ],
            ]);

            foreach ($personelIds as $idx => $uid) {
                $isPic = $idx === 0;
                PersonelDinas::create([
                    'dinas_luar_id' => $dl->id,
                    'user_id' => $uid,
                    'peran' => $isPic ? 'pic' : 'anggota',
                    'estimasi_biaya_personel' => $perOrang,
                    'status_konfirmasi' => 'dikonfirmasi',
                ]);

                Notifikasi::create([
                    'user_id' => $uid,
                    'tipe' => 'persiapan_dinas',
                    'judul' => $isPic ? 'Penugasan PIC Dinas Luar' : 'Anda Ditugaskan Dinas Luar',
                    'pesan' => "Ketua Tim menjadwalkan \"{$dl->nama_kegiatan}\" ke {$dl->tujuan} ({$dl->tanggal_berangkat->format('d/m/Y')}–{$dl->tanggal_pulang->format('d/m/Y')}).",
                    'tautan' => route('dinas-luar.show', $dl->id),
                    'referensi_tipe' => 'dinas_luar',
                    'referensi_id' => $dl->id,
                    'level' => 'info',
                ]);
            }

            AuditService::log(
                'buat_dinas_luar_ketua',
                'dinas_luar',
                $dl->id,
                null,
                $dl->only(['nama_kegiatan', 'tujuan', 'estimasi_biaya', 'status']),
                'Ketua Tim menerbitkan jadwal dinas luar: ' . $dl->nama_kegiatan
            );

            return $dl;
        });

        return redirect()->route('ketua.dinas-luar.success', $dinas);
    }

    public function success(DinasLuar $dinasLuar, BudgetService $budgetService): View
    {
        $dinasLuar->load(['pic', 'personel', 'subKegiatan']);
        $tahun = (int) ($dinasLuar->tanggal_berangkat?->year ?? now()->year);
        $paguSummary = $budgetService->getSummary((int) $dinasLuar->sub_kegiatan_id, $tahun);

        return view('ketua.dinas-luar.success', compact('dinasLuar', 'paguSummary'));
    }
}
