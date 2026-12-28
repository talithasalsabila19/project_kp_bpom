@extends('layouts.admin')

@section('title', 'Dashboard Admin Sistem')
@section('breadcrumb', 'Dashboard')

@section('content')
<div class="admin-dashboard space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="font-semibold text-slate-900">Dashboard Admin Sistem</h1>
            <p class="mt-1 text-sm text-slate-500">Ringkasan kegiatan, anggaran, dan kelengkapan administrasi Infokom.</p>
        </div>
        <form method="GET" action="{{ route('admin.dashboard') }}" class="flex items-end gap-2">
            <label class="grid gap-1 text-xs font-medium text-slate-600">
                Tahun anggaran
                <select name="tahun" class="min-w-32 rounded-md border-slate-300 bg-white px-3 py-2 text-sm">
                    @foreach(range(now()->year - 2, now()->year + 2) as $optionYear)
                        <option value="{{ $optionYear }}" @selected($year === $optionYear)>{{ $optionYear }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="sim-button-primary h-[42px]">Terapkan</button>
            @if($year === $activeYear)
                <span class="mb-2 hidden items-center gap-1 text-xs font-medium text-[#004282] lg:inline-flex">
                    <i data-lucide="circle-check" class="h-3.5 w-3.5"></i>
                    Tahun aktif
                </span>
            @endif
        </form>
    </div>

    <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Statistik sistem">
        @php
            $statCards = [
                ['label' => 'Total Pegawai', 'value' => number_format($stats['pegawai']), 'icon' => 'users', 'tone' => 'blue'],
                ['label' => 'Total Rencana Kerja', 'value' => number_format($stats['rencana']), 'icon' => 'clipboard-list', 'tone' => 'slate'],
                ['label' => 'Kegiatan Terlaksana', 'value' => number_format($stats['terlaksana']), 'icon' => 'circle-check', 'tone' => 'green'],
                ['label' => 'Perjalanan Dinas', 'value' => number_format($stats['perjalanan']), 'icon' => 'map-pin', 'tone' => 'slate'],
                ['label' => 'Total Pagu', 'value' => 'Rp ' . number_format($stats['pagu'], 0, ',', '.'), 'icon' => 'landmark', 'tone' => 'blue'],
                ['label' => 'Total Realisasi', 'value' => 'Rp ' . number_format($stats['realisasi'], 0, ',', '.'), 'icon' => 'wallet', 'tone' => 'slate'],
                ['label' => 'Dana Terikat', 'value' => 'Rp ' . number_format($stats['terikat'], 0, ',', '.'), 'icon' => 'lock-keyhole', 'tone' => 'slate'],
                ['label' => 'Sisa Anggaran', 'value' => 'Rp ' . number_format($stats['sisa'], 0, ',', '.'), 'icon' => 'banknote', 'tone' => 'blue'],
            ];
        @endphp
        @foreach($statCards as $card)
            <article class="sim-card admin-stat-card flex min-h-28 items-start justify-between gap-3 p-4 sm:p-5">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-500">{{ $card['label'] }}</p>
                    <p class="mt-2 break-words text-xl font-semibold leading-tight text-slate-900">{{ $card['value'] }}</p>
                    <p class="mt-1 text-[11px] text-slate-500">Tahun {{ $year }}</p>
                </div>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $card['tone'] === 'green' ? 'bg-emerald-50 text-emerald-700' : ($card['tone'] === 'blue' ? 'bg-[#EAF2FA] text-[#004282]' : 'bg-slate-100 text-slate-600') }}">
                    <i data-lucide="{{ $card['icon'] }}" class="h-[18px] w-[18px]"></i>
                </span>
            </article>
        @endforeach
    </section>

    <section class="grid grid-cols-1 gap-4 xl:grid-cols-2" aria-label="Grafik sistem">
        <article class="sim-card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-base font-semibold text-slate-800">Realisasi Anggaran per Bulan</h2>
                <p class="mt-1 text-xs text-slate-500">Berdasarkan catatan pengeluaran SPJ pada tahun {{ $year }}.</p>
            </div>
            <div class="p-4 sm:p-5"><canvas id="budget-chart" height="125" aria-label="Grafik realisasi anggaran bulanan"></canvas></div>
        </article>
        <article class="sim-card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-base font-semibold text-slate-800">Jumlah Kegiatan per Bulan</h2>
                <p class="mt-1 text-xs text-slate-500">Rencana kerja menurut tanggal mulai pada tahun {{ $year }}.</p>
            </div>
            <div class="p-4 sm:p-5"><canvas id="activity-chart" height="125" aria-label="Grafik jumlah kegiatan per bulan"></canvas></div>
        </article>
    </section>

    <section class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <article class="sim-card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-base font-semibold text-slate-800">Status SPJ</h2>
                <p class="mt-1 text-xs text-slate-500">Posisi administrasi perjalanan dinas tahun {{ $year }}.</p>
            </div>
            <div class="space-y-3 p-5">
                @foreach([
                    ['Lengkap', $spjSummary['lengkap'], 'bg-emerald-500'],
                    ['Belum lengkap', $spjSummary['belum_lengkap'], 'bg-amber-500'],
                    ['Dalam pemeriksaan', $spjSummary['dalam_pemeriksaan'], 'bg-blue-500'],
                ] as [$label, $count, $color])
                    <div class="flex items-center justify-between gap-3">
                        <span class="flex items-center gap-2 text-sm text-slate-600">
                            <span class="h-2.5 w-2.5 rounded-full {{ $color }}"></span>{{ $label }}
                        </span>
                        <span class="text-sm font-semibold text-slate-800">{{ number_format($count) }}</span>
                    </div>
                @endforeach
            </div>
        </article>

        <article class="sim-card overflow-hidden xl:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">Aktivitas Terbaru</h2>
                    <p class="mt-1 text-xs text-slate-500">Perubahan terakhir yang tercatat di sistem.</p>
                </div>
                <span class="hidden rounded-md bg-slate-50 px-2.5 py-1.5 text-xs text-slate-600 sm:inline">
                    TA {{ $activeYear }} aktif
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[600px] text-left">
                    <thead><tr><th class="px-5 py-3">Aktivitas</th><th class="px-4 py-3">Pengguna</th><th class="px-5 py-3 text-right">Waktu</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($activities as $activity)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <p class="text-sm font-medium text-slate-800">{{ str($activity->aksi)->replace('_', ' ')->title() }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $activity->keterangan ?: $activity->tabel }}</p>
                                </td>
                                <td class="px-4 py-3 text-sm text-slate-600">{{ $activity->user?->name ?? 'Sistem' }}</td>
                                <td class="px-5 py-3 text-right text-xs text-slate-500">{{ $activity->created_at?->diffForHumans() ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada aktivitas yang tercatat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>
    </section>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const charts = @js($chartData);
    const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });

    if (window.Chart) {
        new window.Chart(document.getElementById('budget-chart'), {
            type: 'bar',
            data: {
                labels: charts.labels,
                datasets: [{
                    label: 'Realisasi',
                    data: charts.realization,
                    backgroundColor: '#7BA6D1',
                    borderRadius: 4,
                    maxBarThickness: 28,
                }],
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: (context) => rupiah.format(context.raw) } },
                },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, ticks: { callback: (value) => rupiah.format(value) } },
                },
            },
        });

        new window.Chart(document.getElementById('activity-chart'), {
            type: 'line',
            data: {
                labels: charts.labels,
                datasets: [{
                    label: 'Kegiatan',
                    data: charts.activities,
                    borderColor: '#004282',
                    backgroundColor: 'rgba(0, 66, 130, 0.08)',
                    fill: true,
                    tension: 0.25,
                    pointRadius: 3,
                }],
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                },
            },
        });
    }
});
</script>
@endpush
