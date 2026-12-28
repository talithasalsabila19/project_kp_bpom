<?php

namespace App\Http\Controllers;

use App\Models\AdminSystemSetting;
use App\Models\AuditLog;
use App\Models\DinasLuar;
use App\Models\KartuKendaliSpj;
use App\Models\PaguSubKegiatan;
use App\Models\PengeluaranSpj;
use App\Models\RencanaKerja;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $settings = AdminSystemSetting::query()->first();
        $activeYear = $settings?->tahun_anggaran_aktif ?? (int) now()->year;
        $filters = $request->validate([
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
        ]);
        $year = (int) ($filters['tahun'] ?? $activeYear);

        $budgets = PaguSubKegiatan::query()->where('tahun', $year);
        $plans = RencanaKerja::query()->where('tahun', $year);
        $spjByYear = KartuKendaliSpj::query()
            ->whereHas('dinasLuar', fn (Builder $query) => $query->whereYear('tanggal_berangkat', $year));

        $statusSpj = (clone $spjByYear)
            ->selectRaw(
                "SUM(CASE WHEN status = 'selesai_tu' THEN 1 ELSE 0 END) AS lengkap, "
                ."SUM(CASE WHEN status IN ('menunggu_kelengkapan', 'dalam_proses') THEN 1 ELSE 0 END) AS belum_lengkap, "
                ."SUM(CASE WHEN status IN ('menunggu_verifikasi', 'revisi_berkas') THEN 1 ELSE 0 END) AS dalam_pemeriksaan",
            )
            ->first();

        $months = [
            'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
            'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
        ];
        $monthlyActivities = $this->monthlyTotals(RencanaKerja::query(), 'tanggal_mulai', $year, 'count');
        $monthlyExpenses = $this->monthlyTotals(PengeluaranSpj::query(), 'tanggal', $year, 'sum', 'nominal');

        $chartData = [
            'labels' => $months,
            'activities' => array_values(array_replace(array_fill(1, 12, 0), $monthlyActivities)),
            'realization' => array_values(array_replace(array_fill(1, 12, 0), $monthlyExpenses)),
        ];

        $stats = [
            'pegawai' => User::query()->where('is_active', true)->count(),
            'rencana' => (clone $plans)->count(),
            'terlaksana' => (clone $plans)->where('status_progres', 'selesai')->count(),
            'perjalanan' => DinasLuar::query()->whereYear('tanggal_berangkat', $year)->count(),
            'pagu' => (float) (clone $budgets)->sum('pagu_awal'),
            'realisasi' => (float) (clone $budgets)->sum('realisasi'),
            'terikat' => (float) (clone $budgets)->sum('dana_terikat'),
            'sisa' => max(0, (float) (clone $budgets)->sum('pagu_awal')
                - (float) (clone $budgets)->sum('realisasi')
                - (float) (clone $budgets)->sum('dana_terikat')),
        ];

        $spjSummary = [
            'lengkap' => (int) ($statusSpj->lengkap ?? 0),
            'belum_lengkap' => (int) ($statusSpj->belum_lengkap ?? 0),
            'dalam_pemeriksaan' => (int) ($statusSpj->dalam_pemeriksaan ?? 0),
        ];

        $activities = AuditLog::query()
            ->with('user:id,name')
            ->latest('created_at')
            ->limit(8)
            ->get();

        return view('admin.dashboard.index', compact(
            'activeYear',
            'year',
            'settings',
            'stats',
            'spjSummary',
            'chartData',
            'activities',
        ));
    }

    /**
     * @return array<int, int|float>
     */
    private function monthlyTotals(
        Builder $query,
        string $dateColumn,
        int $year,
        string $aggregate,
        ?string $valueColumn = null,
    ): array {
        $driver = DB::connection()->getDriverName();
        $monthExpression = match ($driver) {
            'pgsql' => "EXTRACT(MONTH FROM {$dateColumn})",
            'sqlite' => "CAST(strftime('%m', {$dateColumn}) AS INTEGER)",
            'mysql', 'mariadb' => "MONTH({$dateColumn})",
            default => throw new \RuntimeException("Dashboard charts do not support the {$driver} database driver."),
        };

        $valueExpression = $aggregate === 'count'
            ? 'COUNT(*)'
            : "SUM({$valueColumn})";

        return $query
            ->whereYear($dateColumn, $year)
            ->selectRaw("{$monthExpression} AS month_number, {$valueExpression} AS aggregate_value")
            ->groupByRaw($monthExpression)
            ->pluck('aggregate_value', 'month_number')
            ->mapWithKeys(fn ($value, $month): array => [(int) $month => (float) $value])
            ->all();
    }
}
