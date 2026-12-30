<?php

namespace App\Http\Controllers\Ketua;

use App\Http\Controllers\Controller;
use App\Models\AdminSystemSetting;
use App\Models\DinasLuar;
use App\Models\PaguSubKegiatan;
use App\Models\SubKegiatan;
use App\Services\BudgetService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnggaranController extends Controller
{
    public function index(Request $request): View
    {
        $settings = AdminSystemSetting::query()->first();
        $activeYear = $settings?->tahun_anggaran_aktif ?? (int) now()->year;

        $paguList = PaguSubKegiatan::with('subKegiatan')
            ->where('tahun', $activeYear)
            ->get();

        $totalPaguAwal = (float) $paguList->sum('pagu_awal');
        $totalRealisasi = (float) $paguList->sum('realisasi');
        $totalDanaTerikat = (float) $paguList->sum('dana_terikat');
        $sisaPagu = max(0, $totalPaguAwal - ($totalDanaTerikat + $totalRealisasi));

        $persenRealisasi = $totalPaguAwal > 0 ? round(($totalRealisasi / $totalPaguAwal) * 100, 1) : 0;
        $persenTerikat = $totalPaguAwal > 0 ? round(($totalDanaTerikat / $totalPaguAwal) * 100, 1) : 0;
        $persenSisa = $totalPaguAwal > 0 ? round(($sisaPagu / $totalPaguAwal) * 100, 1) : 0;

        $query = DinasLuar::with(['subKegiatan:id,nama', 'kartuKendaliSpj:id,dinas_luar_id,status,realisasi_final'])
            ->whereYear('tanggal_berangkat', $activeYear)
            ->whereNotIn('status', ['draft', 'dibatalkan']);

        if ($search = trim((string) $request->get('q'))) {
            $like = '%' . mb_strtolower($search) . '%';
            $query->whereRaw('LOWER(nama_kegiatan) LIKE ?', [$like]);
        }
        if ($subId = $request->integer('sub_kegiatan_id')) {
            $query->where('sub_kegiatan_id', $subId);
        }
        if ($statusFilter = $request->get('status')) {
            if ($statusFilter === 'selesai') {
                $query->whereHas('kartuKendaliSpj', fn ($q) => $q->where('status', 'selesai_tu'));
            } elseif ($statusFilter === 'menunggu_spj') {
                $query->whereDoesntHave('kartuKendaliSpj', fn ($q) => $q->where('status', 'selesai_tu'));
            }
        }

        $perPage = in_array($request->integer('per_page'), [5, 10, 25], true) ? $request->integer('per_page') : 5;
        $items = $query->orderByDesc('tanggal_berangkat')->paginate($perPage)->withQueryString();
        $subKegiatanList = SubKegiatan::where('is_active', true)->orderBy('kode')->get();

        return view('ketua.anggaran.index', compact(
            'activeYear',
            'paguList',
            'totalPaguAwal',
            'totalRealisasi',
            'totalDanaTerikat',
            'sisaPagu',
            'persenRealisasi',
            'persenTerikat',
            'persenSisa',
            'items',
            'subKegiatanList',
            'perPage',
        ));
    }

    public function subKegiatan(SubKegiatan $subKegiatan, BudgetService $budgetService): View
    {
        $settings = AdminSystemSetting::query()->first();
        $activeYear = $settings?->tahun_anggaran_aktif ?? (int) now()->year;

        $summary = $budgetService->getSummary($subKegiatan->id, $activeYear);

        $activities = DinasLuar::with(['pic:id,name,kode_pegawai', 'personel:id,name', 'kartuKendaliSpj:id,dinas_luar_id,status,realisasi_final'])
            ->where('sub_kegiatan_id', $subKegiatan->id)
            ->whereYear('tanggal_berangkat', $activeYear)
            ->whereNotIn('status', ['draft', 'dibatalkan'])
            ->orderByDesc('tanggal_berangkat')
            ->get();

        return view('ketua.anggaran.sub-kegiatan', compact(
            'activeYear',
            'subKegiatan',
            'summary',
            'activities',
        ));
    }
}
