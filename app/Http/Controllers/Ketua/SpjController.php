<?php

namespace App\Http\Controllers\Ketua;

use App\Http\Controllers\Controller;
use App\Models\KartuKendaliSpj;
use App\Models\Notifikasi;
use App\Models\User;
use App\Services\AuditService;
use App\Services\SpjService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SpjController extends Controller
{
    public function index(Request $request, SpjService $spjService): View
    {
        $spjService->syncForAll();
        $today = Carbon::today();
        $filter = $request->get('filter', 'semua');

        $all = KartuKendaliSpj::with(['dinasLuar.subKegiatan', 'dinasLuar.personel', 'pic'])
            ->orderByDesc('tanggal_dibuat')
            ->get();

        $counts = [
            'semua' => $all->count(),
            'lengkap' => $all->filter(fn ($s) => $s->checklist_completed_count >= 6 || in_array($s->status, ['menunggu_verifikasi', 'selesai_tu'], true))->count(),
            'menunggu' => $all->filter(fn ($s) => in_array($s->status, ['menunggu_kelengkapan', 'dalam_proses', 'revisi_berkas'], true))->count(),
            'overdue' => $all->filter(fn ($s) => $s->status !== 'selesai_tu' && $s->tenggat_spj && $s->tenggat_spj->lt($today))->count(),
        ];

        $list = match ($filter) {
            'lengkap' => $all->filter(fn ($s) => $s->checklist_completed_count >= 6 || in_array($s->status, ['menunggu_verifikasi', 'selesai_tu'], true))->values(),
            'menunggu' => $all->filter(fn ($s) => in_array($s->status, ['menunggu_kelengkapan', 'dalam_proses', 'revisi_berkas'], true))->values(),
            'overdue' => $all->filter(fn ($s) => $s->status !== 'selesai_tu' && $s->tenggat_spj && $s->tenggat_spj->lt($today))->values(),
            default => $all,
        };

        $selectedId = $request->integer('selected');
        $activeSpj = $selectedId
            ? $all->firstWhere('id', $selectedId)
            : ($list->firstWhere('status', '!=', 'selesai_tu') ?? $list->first());

        return view('ketua.spj.index', compact('list', 'all', 'counts', 'filter', 'activeSpj', 'today'));
    }

    public function overdue(SpjService $spjService): View
    {
        $spjService->syncForAll();
        $today = Carbon::today();

        $list = KartuKendaliSpj::with(['dinasLuar.subKegiatan', 'pic'])
            ->whereIn('status', ['menunggu_kelengkapan', 'dalam_proses', 'revisi_berkas'])
            ->orderBy('tenggat_spj')
            ->get();

        $overdueCount = $list->filter(fn ($s) => $s->tenggat_spj && $s->tenggat_spj->lt($today))->count();
        $belumLengkapCount = $list->count();

        return view('ketua.spj.overdue', compact('list', 'today', 'overdueCount', 'belumLengkapCount'));
    }

    public function show(KartuKendaliSpj $spj, SpjService $spjService): View
    {
        $spjService->syncForAll();
        $spj->load(['dinasLuar.subKegiatan', 'dinasLuar.personel', 'pic', 'pengeluaran', 'verifiedBy']);
        $today = Carbon::today();
        $isOverdue = $spj->status !== 'selesai_tu' && $spj->tenggat_spj && $spj->tenggat_spj->lt($today);
        $selisih = (float) $spj->dana_diterima - (float) $spj->total_pengeluaran_riil;

        return view('ketua.spj.show', compact('spj', 'today', 'isOverdue', 'selisih'));
    }

    public function updateDrive(Request $request, KartuKendaliSpj $spj): RedirectResponse
    {
        $validated = $request->validate([
            'link_drive_laporan' => ['required', 'url', 'max:500'],
        ], [
            'link_drive_laporan.url' => 'Format tautan Google Drive tidak valid (harus diawali https://).',
        ]);

        $spj->update(['link_drive_laporan' => $validated['link_drive_laporan']]);

        return back()->with('success', 'Tautan folder Google Drive SPJ berhasil disimpan.');
    }

    public function remind(Request $request, KartuKendaliSpj $spj): RedirectResponse
    {
        $catatan = trim((string) $request->input('catatan'));
        $pesan = $catatan !== ''
            ? $catatan
            : "Mohon segera lengkapi berkas SPJ {$spj->kode_spj} ({$spj->dinasLuar?->nama_kegiatan}) di folder Google Drive.";

        Notifikasi::create([
            'user_id' => $spj->pic_user_id,
            'tipe' => $spj->is_overdue ? 'spj_overdue' : 'spj_h3',
            'judul' => 'Pengingat Kelengkapan SPJ dari Ketua Tim',
            'pesan' => $pesan,
            'tautan' => route('spj.show', $spj->id),
            'referensi_tipe' => 'kartu_kendali_spj',
            'referensi_id' => $spj->id,
            'level' => 'warning',
        ]);

        AuditService::log('ketua_kirim_pengingat_spj', 'kartu_kendali_spj', $spj->id, null, ['pesan' => $pesan], "Ketua Tim mengirim pengingat SPJ ke {$spj->pic?->name}.");

        return back()->with('success', "Pengingat kelengkapan SPJ berhasil dikirim ke {$spj->pic?->name}.");
    }

    public function revisi(Request $request, KartuKendaliSpj $spj): RedirectResponse
    {
        $validated = $request->validate([
            'catatan_revisi' => ['required', 'string', 'max:1500'],
        ], [
            'catatan_revisi.required' => 'Catatan perbaikan berkas wajib diisi saat meminta revisi.',
        ]);

        $lama = $spj->only(['status', 'catatan_revisi']);
        $spj->update([
            'status' => 'revisi_berkas',
            'catatan_revisi' => $validated['catatan_revisi'],
            'tanggal_revisi' => now(),
        ]);

        Notifikasi::create([
            'user_id' => $spj->pic_user_id,
            'tipe' => 'spj_revisi',
            'judul' => 'Berkas SPJ Perlu Revisi',
            'pesan' => "Ketua Tim meminta revisi pada SPJ {$spj->kode_spj}: {$validated['catatan_revisi']}",
            'tautan' => route('spj.show', $spj->id),
            'referensi_tipe' => 'kartu_kendali_spj',
            'referensi_id' => $spj->id,
            'level' => 'danger',
        ]);

        AuditService::log('ketua_revisi_spj', 'kartu_kendali_spj', $spj->id, $lama, ['status' => 'revisi_berkas', 'catatan_revisi' => $validated['catatan_revisi']], "Ketua Tim meminta revisi SPJ {$spj->kode_spj}.");

        return back()->with('success', "Permintaan revisi SPJ {$spj->kode_spj} telah dikirim ke {$spj->pic?->name}.");
    }

    public function forward(Request $request, KartuKendaliSpj $spj): RedirectResponse
    {
        if ($spj->checklist_completed_count < 6) {
            return back()->withErrors(['checklist' => 'Seluruh 6 dokumen wajib harus berstatus lengkap sebelum diteruskan ke Admin Keuangan.']);
        }

        $lama = $spj->only(['status']);
        $spj->update([
            'status' => 'menunggu_verifikasi',
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        Notifikasi::create([
            'user_id' => $spj->pic_user_id,
            'tipe' => 'sistem',
            'judul' => 'Berkas SPJ Diteruskan ke Admin Keuangan',
            'pesan' => "Ketua Tim telah memeriksa SPJ {$spj->kode_spj} dan meneruskannya ke Admin Keuangan.",
            'tautan' => route('spj.show', $spj->id),
            'referensi_tipe' => 'kartu_kendali_spj',
            'referensi_id' => $spj->id,
            'level' => 'success',
        ]);

        $adminIds = User::whereHas('role', fn ($q) => $q->whereIn('name', ['admin_sistem', 'admin_keuangan']))->pluck('id');
        foreach ($adminIds as $aid) {
            Notifikasi::create([
                'user_id' => $aid,
                'tipe' => 'sistem',
                'judul' => 'SPJ Siap Verifikasi Final',
                'pesan' => "SPJ {$spj->kode_spj} ({$spj->dinasLuar?->nama_kegiatan}) telah diperiksa Ketua Tim.",
                'referensi_tipe' => 'kartu_kendali_spj',
                'referensi_id' => $spj->id,
                'level' => 'info',
            ]);
        }

        AuditService::log('ketua_teruskan_spj', 'kartu_kendali_spj', $spj->id, $lama, ['status' => 'menunggu_verifikasi'], "Ketua Tim meneruskan SPJ {$spj->kode_spj} ke Admin Keuangan.");

        return back()->with('success', "SPJ {$spj->kode_spj} dinyatakan lengkap dan diteruskan ke Admin Keuangan.");
    }
}
