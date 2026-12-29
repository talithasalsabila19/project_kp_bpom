<?php

namespace App\Http\Controllers;

use App\Models\AdminSystemSetting;
use App\Models\AuditLog;
use App\Models\IndikatorPk;
use App\Models\JadwalLayananPublik;
use App\Models\MakStruktur;
use App\Models\Role;
use App\Models\SubKegiatan;
use App\Models\User;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $settings = AdminSystemSetting::query()->first();
        $activeYear = $settings?->tahun_anggaran_aktif ?? (int) now()->year;

        $totalPegawaiAktif = User::query()->where('is_active', true)->count();
        $totalPegawaiSemua = User::query()->count();
        $totalAkunNonaktif = User::query()->where('is_active', false)->count();

        $totalSubKegiatan = SubKegiatan::query()->where('is_active', true)->count();
        $totalKegiatanUtama = SubKegiatan::query()->whereNull('parent_id')->where('is_active', true)->count();

        $totalMakAkun = MakStruktur::query()
            ->where('level', 'akun')
            ->where('is_active', true)
            ->distinct()
            ->count('kode');
        $totalMakBaris = MakStruktur::query()->where('is_active', true)->count();

        $totalIndikatorPk = IndikatorPk::query()->where('is_active', true)->count();
        $indikatorTahun = IndikatorPk::query()->where('is_active', true)->max('tahun') ?? $activeYear;

        $jadwalCounts = [
            'tatap_muka' => JadwalLayananPublik::query()
                ->where('jenis_layanan', 'tatap_muka')
                ->whereNotIn('status', ['dibatalkan'])
                ->count(),
            'cmb' => JadwalLayananPublik::query()
                ->where('jenis_layanan', 'cmb')
                ->whereNotIn('status', ['dibatalkan'])
                ->count(),
            'mpp' => JadwalLayananPublik::query()
                ->where('jenis_layanan', 'mpp')
                ->whereNotIn('status', ['dibatalkan'])
                ->count(),
        ];

        $totalJadwalAktif = array_sum($jadwalCounts);
        $totalSynced = JadwalLayananPublik::query()
            ->whereNotIn('status', ['dibatalkan'])
            ->where('sync_status', 'tersinkron')
            ->count();

        $roleDistribution = Role::query()
            ->withCount('users')
            ->orderBy('id')
            ->get();

        $activities = AuditLog::query()
            ->with('user:id,name')
            ->latest('created_at')
            ->limit(8)
            ->get();

        return view('admin.dashboard.index', compact(
            'settings',
            'activeYear',
            'totalPegawaiAktif',
            'totalPegawaiSemua',
            'totalAkunNonaktif',
            'totalSubKegiatan',
            'totalKegiatanUtama',
            'totalMakAkun',
            'totalMakBaris',
            'totalIndikatorPk',
            'indikatorTahun',
            'jadwalCounts',
            'totalJadwalAktif',
            'totalSynced',
            'roleDistribution',
            'activities',
        ));
    }
}
