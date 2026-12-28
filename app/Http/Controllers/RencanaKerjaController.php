<?php

namespace App\Http\Controllers;

use App\Models\IndikatorPk;
use App\Models\MasterKlasifikasiArsip;
use App\Models\RencanaKerja;
use App\Models\SubKegiatan;
use App\Services\AuditService;
use App\Services\BudgetService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RencanaKerjaController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $base = RencanaKerja::where('user_id', $user->id);

        $stats = [
            'total' => (clone $base)->count(),
            'belum_mulai' => (clone $base)->where('status_progres', 'belum_mulai')->count(),
            'berjalan' => (clone $base)->where('status_progres', 'berjalan')->count(),
            'selesai' => (clone $base)->where('status_progres', 'selesai')->count(),
            'tertunda' => (clone $base)->where('status_progres', 'tertunda')->count(),
        ];

        $query = RencanaKerja::with(['subKegiatan', 'indikatorPk', 'klasifikasiArsip', 'dinasLuar'])
            ->where('user_id', $user->id);

        if ($search = trim((string) $request->get('q'))) {
            $query->where(function ($q) use ($search) {
                $like = '%' . strtolower($search) . '%';
                $q->whereRaw('LOWER(nama_kegiatan) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(deskripsi, \'\')) LIKE ?', [$like]);
            });
        }
        if ($tahun = $request->get('tahun')) {
            $query->where('tahun', (int) $tahun);
        }
        if ($tw = $request->get('triwulan')) {
            $query->where('triwulan', (int) $tw);
        }
        if ($bulan = $request->get('bulan')) {
            $query->where('bulan_ke', (int) $bulan);
        }
        if ($status = $request->get('status')) {
            $query->where('status_progres', $status);
        }
        if ($subId = $request->get('sub_kegiatan_id')) {
            $query->where('sub_kegiatan_id', (int) $subId);
        }

        $items = $query->orderByDesc('tanggal_mulai')->paginate(10)->withQueryString();
        $subKegiatanList = SubKegiatan::where('is_active', true)->orderBy('kode')->get();
        $tahunList = RencanaKerja::where('user_id', $user->id)->select('tahun')->distinct()->orderByDesc('tahun')->pluck('tahun');
        if ($tahunList->isEmpty()) {
            $tahunList = collect([Carbon::today()->year]);
        }

        return view('rencana-kerja.index', compact('items', 'stats', 'subKegiatanList', 'tahunList'));
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $subKegiatanList = SubKegiatan::where('is_active', true)->orderBy('kode')->get();
        $indikatorPkList = IndikatorPk::where('is_active', true)->orderBy('kode')->get();
        $arsipList = MasterKlasifikasiArsip::where('is_active', true)->orderBy('kode')->get();
        $riwayatSingkat = RencanaKerja::with('subKegiatan')
            ->where('user_id', $user->id)
            ->latest()
            ->take(4)
            ->get();

        $tahunDefault = (int) Carbon::today()->year;

        return view('rencana-kerja.create', compact(
            'user',
            'subKegiatanList',
            'indikatorPkList',
            'arsipList',
            'riwayatSingkat',
            'tahunDefault'
        ));
    }

    public function paguSummary(Request $request, BudgetService $budgetService): JsonResponse
    {
        $subId = (int) $request->get('sub_kegiatan_id');
        $tahun = (int) $request->get('tahun', Carbon::today()->year);
        $exclude = (float) $request->get('exclude_komitmen', 0);

        if (! $subId) {
            return response()->json(['tersedia' => false]);
        }

        return response()->json($budgetService->getSummary($subId, $tahun, $exclude));
    }

    public function store(Request $request, BudgetService $budgetService): RedirectResponse
    {
        $isDraft = $request->input('action') === 'draft';

        $validated = $request->validate([
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'sub_kegiatan_id' => ['required', 'exists:sub_kegiatan,id'],
            'indikator_pk_id' => ['nullable', 'exists:indikator_pk,id'],
            'klasifikasi_arsip_id' => ['nullable', 'exists:master_klasifikasi_arsip,id'],
            'jenis_periode' => ['required', 'in:mingguan,bulanan,triwulanan'],
            'tahun' => ['required', 'integer', 'min:2024', 'max:2035'],
            'minggu_ke' => ['nullable', 'integer', 'min:1', 'max:53'],
            'bulan_ke' => ['nullable', 'integer', 'min:1', 'max:12'],
            'triwulan' => ['nullable', 'integer', 'min:1', 'max:4'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'estimasi_anggaran' => ['required', 'numeric', 'min:0'],
            'keterangan_anggaran' => ['nullable', 'string', 'max:1000'],
            'butuh_dinas_luar' => ['required', 'boolean'],
            'status_progres' => ['nullable', 'in:belum_mulai,berjalan,selesai,tertunda'],
            'link_bukti_dukung' => ['nullable', 'url', 'max:500'],
            'keterangan_dokumen' => ['nullable', 'string', 'max:1000'],
        ], [
            'nama_kegiatan.required' => 'Nama kegiatan wajib diisi.',
            'sub_kegiatan_id.required' => 'Pilih sub-kegiatan dari master data.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'estimasi_anggaran.numeric' => 'Estimasi anggaran harus berupa angka.',
            'link_bukti_dukung.url' => 'Format tautan Google Drive tidak valid (harus diawali https://).',
        ]);

        // Hitung otomatis triwulan & bulan jika tidak dikirim eksplisit
        $mulai = Carbon::parse($validated['tanggal_mulai']);
        $validated['bulan_ke'] = $validated['bulan_ke'] ?? $mulai->month;
        $validated['triwulan'] = $validated['triwulan'] ?? (int) ceil($mulai->month / 3);
        $validated['user_id'] = $request->user()->id;
        $validated['status_dokumen'] = $isDraft ? 'draft' : 'diajukan';
        $validated['status_progres'] = $validated['status_progres'] ?? ($isDraft ? 'belum_mulai' : 'berjalan');
        $validated['progres_persen'] = match ($validated['status_progres']) {
            'selesai' => 100,
            'berjalan' => 40,
            'tertunda' => 20,
            default => 0,
        };
        $validated['nominal_komitmen'] = $isDraft ? 0 : (float) $validated['estimasi_anggaran'];

        $rencana = DB::transaction(function () use ($validated, $isDraft, $budgetService) {
            if (! $isDraft && (float) $validated['estimasi_anggaran'] > 0) {
                $budgetService->adjustCommitment(
                    (int) $validated['sub_kegiatan_id'],
                    (int) $validated['tahun'],
                    0.0,
                    (float) $validated['estimasi_anggaran'],
                    'Rencana Kerja: ' . $validated['nama_kegiatan']
                );
            }

            $rk = RencanaKerja::create($validated);

            AuditService::log(
                $isDraft ? 'buat_draft_rencana_kerja' : 'ajukan_rencana_kerja',
                'rencana_kerja',
                $rk->id,
                null,
                $rk->only(['nama_kegiatan', 'sub_kegiatan_id', 'estimasi_anggaran', 'nominal_komitmen', 'status_dokumen']),
                'Membuat rencana kerja baru: ' . $rk->nama_kegiatan
            );

            return $rk;
        });

        if ($request->boolean('lanjut_dinas_luar') && $rencana->butuh_dinas_luar) {
            return redirect()
                ->route('dinas-luar.create', ['rencana_kerja_id' => $rencana->id])
                ->with('success', 'Rencana kerja berhasil disimpan. Silakan lanjutkan pengisian jadwal perjalanan dinas.');
        }

        return redirect()
            ->route('rencana-kerja.success', $rencana)
            ->with('success', $isDraft ? 'Rencana kerja disimpan sebagai draft.' : 'Rencana kerja berhasil diajukan dan komitmen anggaran tercatat.');
    }

    public function success(RencanaKerja $rencanaKerja): View
    {
        Gate::authorize('view', $rencanaKerja);
        $rencanaKerja->load(['subKegiatan', 'indikatorPk', 'klasifikasiArsip', 'user']);
        return view('rencana-kerja.success', compact('rencanaKerja'));
    }

    public function show(RencanaKerja $rencanaKerja): View
    {
        Gate::authorize('view', $rencanaKerja);
        $rencanaKerja->load(['subKegiatan', 'indikatorPk', 'klasifikasiArsip', 'dinasLuar', 'user']);
        return view('rencana-kerja.show', compact('rencanaKerja'));
    }

    public function edit(RencanaKerja $rencanaKerja): View
    {
        Gate::authorize('update', $rencanaKerja);
        $subKegiatanList = SubKegiatan::where('is_active', true)->orderBy('kode')->get();
        $indikatorPkList = IndikatorPk::where('is_active', true)->orderBy('kode')->get();
        $arsipList = MasterKlasifikasiArsip::where('is_active', true)->orderBy('kode')->get();

        return view('rencana-kerja.edit', compact('rencanaKerja', 'subKegiatanList', 'indikatorPkList', 'arsipList'));
    }

    public function update(Request $request, RencanaKerja $rencanaKerja, BudgetService $budgetService): RedirectResponse
    {
        Gate::authorize('update', $rencanaKerja);

        $isDraft = $request->input('action') === 'draft';

        $validated = $request->validate([
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'sub_kegiatan_id' => ['required', 'exists:sub_kegiatan,id'],
            'indikator_pk_id' => ['nullable', 'exists:indikator_pk,id'],
            'klasifikasi_arsip_id' => ['nullable', 'exists:master_klasifikasi_arsip,id'],
            'jenis_periode' => ['required', 'in:mingguan,bulanan,triwulanan'],
            'tahun' => ['required', 'integer', 'min:2024', 'max:2035'],
            'minggu_ke' => ['nullable', 'integer', 'min:1', 'max:53'],
            'bulan_ke' => ['nullable', 'integer', 'min:1', 'max:12'],
            'triwulan' => ['nullable', 'integer', 'min:1', 'max:4'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'estimasi_anggaran' => ['required', 'numeric', 'min:0'],
            'keterangan_anggaran' => ['nullable', 'string', 'max:1000'],
            'butuh_dinas_luar' => ['required', 'boolean'],
            'status_progres' => ['required', 'in:belum_mulai,berjalan,selesai,tertunda'],
            'progres_persen' => ['required', 'integer', 'min:0', 'max:100'],
            'link_bukti_dukung' => ['nullable', 'url', 'max:500'],
            'keterangan_dokumen' => ['nullable', 'string', 'max:1000'],
        ]);

        $lama = $rencanaKerja->only(['nama_kegiatan', 'sub_kegiatan_id', 'tahun', 'estimasi_anggaran', 'nominal_komitmen', 'status_progres', 'link_bukti_dukung']);
        $oldSubId = (int) $rencanaKerja->sub_kegiatan_id;
        $oldTahun = (int) $rencanaKerja->tahun;
        $oldKomitmen = (float) $rencanaKerja->nominal_komitmen;

        $newSubId = (int) $validated['sub_kegiatan_id'];
        $newTahun = (int) $validated['tahun'];
        $newKomitmen = $isDraft ? 0.0 : (float) $validated['estimasi_anggaran'];

        $validated['status_dokumen'] = $isDraft ? 'draft' : 'diajukan';
        $validated['nominal_komitmen'] = $newKomitmen;

        DB::transaction(function () use ($rencanaKerja, $validated, $oldSubId, $oldTahun, $oldKomitmen, $newSubId, $newTahun, $newKomitmen, $lama, $budgetService) {
            if ($oldSubId !== $newSubId || $oldTahun !== $newTahun) {
                $budgetService->adjustCommitment($oldSubId, $oldTahun, $oldKomitmen, 0.0, 'Pindah Sub-Kegiatan: ' . $validated['nama_kegiatan']);
                $budgetService->adjustCommitment($newSubId, $newTahun, 0.0, $newKomitmen, 'Rencana Kerja: ' . $validated['nama_kegiatan']);
            } else {
                $budgetService->adjustCommitment($newSubId, $newTahun, $oldKomitmen, $newKomitmen, 'Perubahan Rencana Kerja: ' . $validated['nama_kegiatan']);
            }

            $rencanaKerja->update($validated);

            AuditService::log(
                'update_rencana_kerja',
                'rencana_kerja',
                $rencanaKerja->id,
                $lama,
                $rencanaKerja->only(['nama_kegiatan', 'sub_kegiatan_id', 'tahun', 'estimasi_anggaran', 'nominal_komitmen', 'status_progres', 'link_bukti_dukung']),
                'Memperbarui rencana kerja: ' . $rencanaKerja->nama_kegiatan
            );
        });

        return redirect()->route('rencana-kerja.index')->with('success', 'Perubahan rencana kerja berhasil disimpan.');
    }

    public function destroy(RencanaKerja $rencanaKerja, BudgetService $budgetService): RedirectResponse
    {
        Gate::authorize('delete', $rencanaKerja);

        DB::transaction(function () use ($rencanaKerja, $budgetService) {
            $budgetService->releaseRencanaKerjaCommitment($rencanaKerja);
            AuditService::log(
                'hapus_rencana_kerja',
                'rencana_kerja',
                $rencanaKerja->id,
                $rencanaKerja->only(['nama_kegiatan', 'estimasi_anggaran', 'nominal_komitmen']),
                null,
                'Menghapus rencana kerja: ' . $rencanaKerja->nama_kegiatan
            );
            $rencanaKerja->delete();
        });

        return redirect()->route('rencana-kerja.index')->with('success', 'Rencana kerja berhasil dihapus dan komitmen pagu telah dilepas.');
    }
}
