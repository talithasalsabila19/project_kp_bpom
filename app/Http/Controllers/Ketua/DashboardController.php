<?php

namespace App\Http\Controllers\Ketua;

use App\Http\Controllers\Controller;
use App\Models\AdminSystemSetting;
use App\Models\DinasLuar;
use App\Models\KartuKendaliSpj;
use App\Models\PaguSubKegiatan;
use App\Models\RencanaKerja;
use App\Services\SpjService;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(SpjService $spjService): View
    {
        $spjService->syncForAll();

        $settings = AdminSystemSetting::query()->first();
        $activeYear = $settings?->tahun_anggaran_aktif ?? (int) now()->year;
        $today = Carbon::today();
        $currentTw = (int) ceil($today->month / 3);
        $twRoman = [1 => 'TW I', 2 => 'TW II', 3 => 'TW III', 4 => 'TW IV'][$currentTw] ?? 'TW I';

        $paguList = PaguSubKegiatan::with('subKegiatan')
            ->where('tahun', $activeYear)
            ->orderBy('sub_kegiatan_id')
            ->get();

        $totalPaguAwal = (float) $paguList->sum('pagu_awal');
        $totalDanaTerikat = (float) $paguList->sum('dana_terikat');
        $totalRealisasi = (float) $paguList->sum('realisasi');
        $estimasiSisaPagu = max(0, $totalPaguAwal - ($totalDanaTerikat + $totalRealisasi));
        $persenSisa = $totalPaguAwal > 0 ? round(($estimasiSisaPagu / $totalPaguAwal) * 100, 1) : 0;

        $dinasTervalidasiCount = DinasLuar::whereIn('status', ['terjadwal', 'berlangsung'])->count();

        $agendaDinas = DinasLuar::with(['pic:id,name', 'personel:id,name', 'subKegiatan:id,nama'])
            ->whereNotIn('status', ['draft', 'dibatalkan'])
            ->orderByDesc('tanggal_berangkat')
            ->take(5)
            ->get();

        $usulanRkCount = RencanaKerja::where('status_dokumen', 'diajukan')->count();
        $pendingDinasCount = DinasLuar::whereIn('status', ['menunggu_validasi', 'menunggu_nomor_surat'])->count();

        $spjBelumLengkap = KartuKendaliSpj::whereIn('status', ['menunggu_kelengkapan', 'dalam_proses', 'revisi_berkas'])->get();
        $spjBelumLengkapCount = $spjBelumLengkap->count();
        $spjOverdueCount = $spjBelumLengkap->filter(fn ($s) => $s->tenggat_spj && $s->tenggat_spj->lt($today))->count();
        $spjAktifCount = max(0, $spjBelumLengkapCount - $spjOverdueCount);

        $rkTwQuery = RencanaKerja::where('tahun', $activeYear)->where('triwulan', $currentTw);
        $rkTwTotal = (clone $rkTwQuery)->count();
        $rkTwBerbukti = (clone $rkTwQuery)->whereNotNull('link_bukti_dukung')->where('link_bukti_dukung', '!=', '')->count();
        $rkTwPersen = $rkTwTotal > 0 ? (int) round(($rkTwBerbukti / $rkTwTotal) * 100) : 0;

        return view('ketua.dashboard.index', compact(
            'activeYear',
            'today',
            'twRoman',
            'paguList',
            'totalPaguAwal',
            'totalDanaTerikat',
            'totalRealisasi',
            'estimasiSisaPagu',
            'persenSisa',
            'dinasTervalidasiCount',
            'agendaDinas',
            'usulanRkCount',
            'pendingDinasCount',
            'spjBelumLengkapCount',
            'spjOverdueCount',
            'spjAktifCount',
            'rkTwTotal',
            'rkTwBerbukti',
            'rkTwPersen',
        ));
    }
}
