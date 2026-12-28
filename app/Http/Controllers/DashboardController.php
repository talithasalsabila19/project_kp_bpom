<?php

namespace App\Http\Controllers;

use App\Models\DinasLuar;
use App\Models\KartuKendaliSpj;
use App\Models\Notifikasi;
use App\Models\RencanaKerja;
use App\Services\SpjService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, SpjService $spjService): View
    {
        $user = $request->user()->load(['subKegiatan', 'role']);
        $today = Carbon::today();

        // Sinkronisasi otomatis SPJ H+1 saat halaman dashboard dibuka
        $spjService->syncForAll();

        $totalRencana = RencanaKerja::where('user_id', $user->id)->count();
        $kegiatanSelesai = RencanaKerja::where('user_id', $user->id)
            ->where('status_progres', 'selesai')
            ->count();

        $dinasMendatangQuery = DinasLuar::with(['pic', 'personel', 'subKegiatan'])
            ->whereNotIn('status', ['draft', 'dibatalkan', 'selesai'])
            ->whereDate('tanggal_pulang', '>=', $today->toDateString())
            ->where(function ($q) use ($user) {
                $q->where('pic_user_id', $user->id)
                    ->orWhereHas('personelLinks', fn ($sub) => $sub->where('user_id', $user->id));
            })
            ->orderBy('tanggal_berangkat');

        $dinasMendatangCount = (clone $dinasMendatangQuery)->count();
        $jadwalMendatang = $dinasMendatangQuery->first();

        $spjQuery = KartuKendaliSpj::with(['dinasLuar', 'pic'])
            ->where(function ($q) use ($user) {
                $q->where('pic_user_id', $user->id)
                    ->orWhereHas('dinasLuar.personelLinks', fn ($sub) => $sub->where('user_id', $user->id));
            });

        $spjBelumLengkapList = (clone $spjQuery)
            ->whereIn('status', ['menunggu_kelengkapan', 'dalam_proses', 'revisi_berkas'])
            ->orderBy('tenggat_spj')
            ->get();

        $spjBelumLengkapCount = $spjBelumLengkapList->count();

        $notifikasi = Notifikasi::where('user_id', $user->id)
            ->orderBy('is_read')
            ->latest()
            ->take(5)
            ->get();

        $rencanaTerbaru = RencanaKerja::with('subKegiatan')
            ->where('user_id', $user->id)
            ->orderBy('tanggal_mulai', 'desc')
            ->take(6)
            ->get();

        $spjTerbaru = (clone $spjQuery)
            ->latest()
            ->take(4)
            ->get();

        return view('dashboard.index', compact(
            'user',
            'today',
            'totalRencana',
            'kegiatanSelesai',
            'dinasMendatangCount',
            'jadwalMendatang',
            'spjBelumLengkapCount',
            'spjBelumLengkapList',
            'notifikasi',
            'rencanaTerbaru',
            'spjTerbaru',
        ));
    }
}
