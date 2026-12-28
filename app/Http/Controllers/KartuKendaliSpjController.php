<?php

namespace App\Http\Controllers;

use App\Models\KartuKendaliSpj;
use App\Models\PengeluaranSpj;
use App\Services\AuditService;
use App\Services\SpjService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class KartuKendaliSpjController extends Controller
{
    public function index(Request $request, SpjService $spjService): View
    {
        $user = $request->user();
        $spjService->syncForAll();

        $list = KartuKendaliSpj::with(['dinasLuar.subKegiatan', 'dinasLuar.personel', 'pic'])
            ->where(function ($q) use ($user) {
                $q->where('pic_user_id', $user->id)
                    ->orWhereHas('dinasLuar.personelLinks', fn ($sub) => $sub->where('user_id', $user->id));
            })
            ->orderByDesc('tanggal_dibuat')
            ->get();

        $activeSpj = $list->firstWhere('status', '!=', 'selesai_tu') ?? $list->first();

        return view('spj.index', compact('list', 'activeSpj'));
    }

    public function show(Request $request, KartuKendaliSpj $spj, SpjService $spjService): View
    {
        Gate::authorize('view', $spj);
        $user = $request->user();
        $spjService->syncForAll();

        $spj->load(['dinasLuar.subKegiatan', 'dinasLuar.personel', 'pic', 'pengeluaran', 'verifiedBy']);

        $list = KartuKendaliSpj::with(['dinasLuar', 'pic'])
            ->where(function ($q) use ($user) {
                $q->where('pic_user_id', $user->id)
                    ->orWhereHas('dinasLuar.personelLinks', fn ($sub) => $sub->where('user_id', $user->id));
            })
            ->orderByDesc('tanggal_dibuat')
            ->get();

        if ($spj->status === 'selesai_tu') {
            return view('spj.completed', compact('spj', 'list'));
        }

        return view('spj.show', compact('spj', 'list'));
    }

    public function update(Request $request, KartuKendaliSpj $spj): RedirectResponse
    {
        Gate::authorize('update', $spj);

        $validated = $request->validate([
            'chk_surat_tugas' => ['required', 'in:belum_lengkap,lengkap'],
            'chk_sppd' => ['required', 'in:belum_lengkap,lengkap'],
            'chk_transportasi' => ['required', 'in:belum_lengkap,lengkap'],
            'chk_penginapan' => ['required', 'in:belum_lengkap,lengkap,tidak_perlu'],
            'chk_pengeluaran_riil' => ['required', 'in:belum_lengkap,lengkap'],
            'chk_laporan_dokumentasi' => ['required', 'in:belum_lengkap,lengkap'],
            'link_drive_laporan' => ['nullable', 'url', 'max:500'],
            'catatan_staff' => ['nullable', 'string', 'max:1500'],
        ], [
            'link_drive_laporan.url' => 'Format Link Google Drive tidak valid. Pastikan diawali https://',
        ]);

        $lama = $spj->only([
            'chk_surat_tugas', 'chk_sppd', 'chk_transportasi', 'chk_penginapan',
            'chk_pengeluaran_riil', 'chk_laporan_dokumentasi', 'link_drive_laporan', 'status',
        ]);

        $spj->fill($validated);

        $isSubmit = $request->input('action') === 'submit';
        if ($isSubmit) {
            if ($spj->checklist_completed_count < 6) {
                return back()->withErrors([
                    'checklist' => 'Lengkapi seluruh 6 dokumen wajib (pilih "Tidak Perlu" untuk penginapan jika pulang-pergi) sebelum mengajukan verifikasi.',
                ]);
            }
            if (empty($spj->link_drive_laporan)) {
                return back()->withErrors([
                    'link_drive_laporan' => 'Tautan folder Google Drive laporan & dokumentasi wajib diisi sebelum diajukan.',
                ]);
            }
            $spj->status = 'menunggu_verifikasi';
        } elseif ($spj->status === 'menunggu_kelengkapan') {
            $spj->status = 'dalam_proses';
        }

        $spj->save();

        AuditService::log(
            $isSubmit ? 'ajukan_verifikasi_spj' : 'update_checklist_spj',
            'kartu_kendali_spj',
            $spj->id,
            $lama,
            $spj->only([
                'chk_surat_tugas', 'chk_sppd', 'chk_transportasi', 'chk_penginapan',
                'chk_pengeluaran_riil', 'chk_laporan_dokumentasi', 'link_drive_laporan', 'status',
            ]),
            $isSubmit ? 'Mengajukan SPJ untuk verifikasi Admin Keuangan.' : 'Memperbarui checklist & tautan Drive SPJ.'
        );

        return back()->with('success', $isSubmit
            ? 'Berkas SPJ berhasil diajukan dan berstatus Menunggu Verifikasi Admin Keuangan.'
            : 'Checklist dan tautan Google Drive SPJ berhasil disimpan.');
    }

    public function storePengeluaran(Request $request, KartuKendaliSpj $spj): RedirectResponse
    {
        Gate::authorize('update', $spj);

        $validated = $request->validate([
            'jenis_pengeluaran' => ['required', 'string', 'max:120'],
            'nominal' => ['required', 'numeric', 'min:1'],
            'tanggal' => ['required', 'date'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'link_bukti' => ['nullable', 'url', 'max:500'],
        ], [
            'jenis_pengeluaran.required' => 'Jenis pengeluaran wajib diisi.',
            'nominal.min' => 'Nominal harus lebih dari 0.',
            'link_bukti.url' => 'Format tautan bukti Drive tidak valid.',
        ]);

        PengeluaranSpj::create([
            'kartu_kendali_spj_id' => $spj->id,
            'user_id' => $request->user()->id,
            'jenis_pengeluaran' => $validated['jenis_pengeluaran'],
            'nominal' => $validated['nominal'],
            'tanggal' => $validated['tanggal'],
            'keterangan' => $validated['keterangan'] ?? null,
            'link_bukti' => $validated['link_bukti'] ?? null,
        ]);

        $total = (float) $spj->pengeluaran()->sum('nominal');
        $spj->update(['total_pengeluaran_riil' => $total]);

        AuditService::log('tambah_pengeluaran_spj', 'pengeluaran_spj', $spj->id, null, $validated, 'Mencatat pengeluaran riil SPJ.');

        return back()->with('success', 'Rincian pengeluaran riil berhasil ditambahkan.');
    }

    public function destroyPengeluaran(Request $request, KartuKendaliSpj $spj, PengeluaranSpj $pengeluaran): RedirectResponse
    {
        Gate::authorize('update', $spj);
        abort_unless($pengeluaran->kartu_kendali_spj_id === $spj->id, 404);

        $pengeluaran->delete();
        $spj->update(['total_pengeluaran_riil' => (float) $spj->pengeluaran()->sum('nominal')]);

        return back()->with('success', 'Baris pengeluaran riil dihapus.');
    }
}
