@extends('layouts.app')

@section('title', 'Rekap Kegiatan')
@section('breadcrumb', 'Rekap Kegiatan')

@section('content')
<div class="space-y-5">
    <div class="sim-card p-5 sm:p-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#08A956]">Laporan Kinerja &amp; Realisasi Staf</p>
                <h1 class="mt-0.5 text-xl font-extrabold text-slate-900">Rekap Kegiatan Staf</h1>
                <p class="mt-1 text-xs text-slate-500">
                    Periode aktif: <strong>{{ $labelPeriode }}</strong>. Kegiatan yang belum selesai tetap ditampilkan dan tidak otomatis dianggap selesai.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('rekap.export.excel', array_filter(['periode' => $periode, 'tahun' => $tahun, 'minggu' => $periode === 'mingguan' ? $minggu : null, 'bulan' => $periode === 'bulanan' ? $bulan : null, 'triwulan' => $periode === 'triwulanan' ? $triwulan : null])) }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-[#08A956] px-4 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-[#068A45]">
                    <i data-lucide="file-spreadsheet" class="h-4 w-4"></i>
                    <span>Unduh Excel (.xlsx)</span>
                </a>
                <a href="{{ route('rekap.export.pdf', array_filter(['periode' => $periode, 'tahun' => $tahun, 'minggu' => $periode === 'mingguan' ? $minggu : null, 'bulan' => $periode === 'bulanan' ? $bulan : null, 'triwulan' => $periode === 'triwulanan' ? $triwulan : null])) }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-[#004282] px-4 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-[#003163]">
                    <i data-lucide="file-text" class="h-4 w-4"></i>
                    <span>Unduh PDF</span>
                </a>
            </div>
        </div>

        {{-- Periode Switcher --}}
        <form method="GET" action="{{ route('rekap.index') }}" class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
            @foreach(['mingguan' => 'Perminggu', 'bulanan' => 'Perbulan', 'triwulanan' => 'Per 3 Bulan', 'tahunan' => 'Pertahun'] as $key => $label)
                <a href="{{ route('rekap.index', array_filter(['periode' => $key, 'tahun' => $tahun, 'minggu' => $key === 'mingguan' ? $minggu : null, 'bulan' => $key === 'bulanan' ? $bulan : null, 'triwulan' => $key === 'triwulanan' ? $triwulan : null])) }}"
                   class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition {{ $periode === $key ? 'bg-[#004282] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">{{ $label }}</a>
            @endforeach

            @if($periode === 'mingguan')
                <select name="minggu" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold">
                    @for($i = 1; $i <= 53; $i++)
                        @php
                            $mingguMulai = \Carbon\Carbon::now()->setISODate($tahun, $i, 1)->startOfDay();
                            $mingguSelesai = $mingguMulai->copy()->addDays(6)->endOfDay();
                            $rentangMinggu = $mingguMulai->translatedFormat('d M') . '–' . $mingguSelesai->translatedFormat('d M Y');
                        @endphp
                        <option value="{{ $i }}" @selected($minggu === $i)>Minggu ke-{{ $i }} ({{ $rentangMinggu }})</option>
                    @endfor
                </select>
            @elseif($periode === 'bulanan')
                <select name="bulan" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold">
                    @foreach(['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'] as $index => $namaBulan)
                        <option value="{{ $index + 1 }}" @selected($bulan === $index + 1)>{{ $namaBulan }}</option>
                    @endforeach
                </select>
            @elseif($periode === 'triwulanan')
                <select name="triwulan" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold">
                    @foreach(['I (Jan–Mar)', 'II (Apr–Jun)', 'III (Jul–Sep)', 'IV (Okt–Des)'] as $index => $namaTriwulan)
                        <option value="{{ $index + 1 }}" @selected($triwulan === $index + 1)>3 Bulanan {{ $namaTriwulan }}</option>
                    @endforeach
                </select>
            @endif
            <div class="ml-auto flex items-center gap-2">
                <input type="hidden" name="periode" value="{{ $periode }}">
                <label class="text-xs font-semibold text-slate-500">Tahun:</label>
                <select name="tahun" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold">
                    @foreach([now()->year - 1, now()->year, now()->year + 1] as $th)
                        <option value="{{ $th }}" @selected($tahun == $th)>{{ $th }}</option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>

    {{-- 4 KPI Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="sim-card p-5">
            <p class="text-[11px] font-bold uppercase text-slate-400">Total Kegiatan</p>
            <p class="mt-1.5 text-3xl font-extrabold text-slate-900">{{ $totalKegiatan }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $selesai }} selesai — {{ $berjalan }} berjalan — {{ $tertunda }} tertunda</p>
        </div>
        <div class="sim-card p-5">
            <p class="text-[11px] font-bold uppercase text-slate-400">Persentase Capaian</p>
            <p class="mt-1.5 text-3xl font-extrabold text-[#08A956]">{{ $capaian }}%</p>
            <p class="mt-1 text-xs text-slate-500">Berdasarkan kegiatan selesai</p>
        </div>
        <div class="sim-card p-5">
            <p class="text-[11px] font-bold uppercase text-slate-400">Perjalanan Dinas &amp; SPJ</p>
            <p class="mt-1.5 text-3xl font-extrabold text-[#004282]">{{ $jumlahDinas }} <span class="text-base font-semibold text-slate-400">dinas</span></p>
            <p class="mt-1 text-xs text-slate-500">{{ $spjSelesai }} SPJ selesai — {{ $spjBelumLengkap }} belum lengkap</p>
        </div>
        <div class="sim-card p-5">
            <p class="text-[11px] font-bold uppercase text-slate-400">Total Estimasi Anggaran</p>
            <p class="mt-1.5 text-2xl font-extrabold text-slate-900">Rp{{ number_format($totalAnggaran, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-slate-500">Akumulasi rencana kerja periode ini</p>
        </div>
    </div>

    {{-- Chart + 3 Quick Export Cards --}}
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        <div class="sim-card p-5 lg:col-span-5">
            <h2 class="text-sm font-bold text-slate-900">Distribusi Status Kegiatan</h2>
            <p class="text-xs text-slate-500">Ringkasan visual capaian {{ $labelPeriode }}.</p>
            <div class="relative mx-auto mt-4 h-52 max-w-[260px]">
                <canvas id="rekapChart"></canvas>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 lg:col-span-7">
            <div class="sim-card p-5 flex flex-col justify-between">
                <div>
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#004282]/10 text-[#004282]">
                        <i data-lucide="clipboard-check" class="h-4 w-4"></i>
                    </div>
                    <h3 class="mt-3 text-sm font-bold text-slate-900">Rekap Kinerja &amp; Bukti</h3>
                    <p class="mt-1 text-xs text-slate-500">Daftar rencana kerja, status, dan tautan bukti dukung Drive.</p>
                </div>
                <div class="mt-4 flex gap-2">
                    <a href="{{ route('rekap.export.excel', array_filter(['periode' => $periode, 'tahun' => $tahun, 'minggu' => $periode === 'mingguan' ? $minggu : null, 'bulan' => $periode === 'bulanan' ? $bulan : null, 'triwulan' => $periode === 'triwulanan' ? $triwulan : null])) }}" class="flex-1 rounded-lg bg-[#08A956] py-1.5 text-center text-[11px] font-semibold text-white">Excel</a>
                    <a href="{{ route('rekap.export.pdf', array_filter(['periode' => $periode, 'tahun' => $tahun, 'minggu' => $periode === 'mingguan' ? $minggu : null, 'bulan' => $periode === 'bulanan' ? $bulan : null, 'triwulan' => $periode === 'triwulanan' ? $triwulan : null])) }}" class="flex-1 rounded-lg bg-[#004282] py-1.5 text-center text-[11px] font-semibold text-white">PDF</a>
                </div>
            </div>
            <div class="sim-card p-5 flex flex-col justify-between">
                <div>
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-50 text-[#08A956]">
                        <i data-lucide="map-pin" class="h-4 w-4"></i>
                    </div>
                    <h3 class="mt-3 text-sm font-bold text-slate-900">Rekap Dinas &amp; SPJ</h3>
                    <p class="mt-1 text-xs text-slate-500">{{ $jumlahDinas }} perjalanan dinas dengan {{ $spjSelesai }} SPJ tuntas.</p>
                </div>
                <a href="{{ route('spj.index') }}" class="mt-4 block w-full rounded-lg border border-slate-200 py-1.5 text-center text-[11px] font-semibold text-[#004282] hover:bg-slate-50">
                    Buka Kartu SPJ
                </a>
            </div>
            <div class="sim-card p-5 flex flex-col justify-between">
                <div>
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                        <i data-lucide="wallet" class="h-4 w-4"></i>
                    </div>
                    <h3 class="mt-3 text-sm font-bold text-slate-900">Estimasi Anggaran</h3>
                    <p class="mt-1 text-xs text-slate-500">Total rencana Rp{{ number_format($totalAnggaran, 0, ',', '.') }}.</p>
                </div>
                <a href="{{ route('rencana-kerja.index') }}" class="mt-4 block w-full rounded-lg border border-slate-200 py-1.5 text-center text-[11px] font-semibold text-[#004282] hover:bg-slate-50">
                    Lihat Rencana
                </a>
            </div>
        </div>
    </div>

    {{-- Full Rekap Table --}}
    <div class="sim-card overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="text-sm font-bold text-slate-900">Daftar Rekap Keseluruhan Kegiatan</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[780px] text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Nama Kegiatan</th>
                        <th class="px-4 py-3">Periode</th>
                        <th class="px-4 py-3">PIC</th>
                        <th class="px-4 py-3 text-right">Estimasi Anggaran</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-5 py-3">Bukti Dukung</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($kegiatan as $rk)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-slate-900">{{ $rk->nama_kegiatan }}</p>
                                <p class="text-[11px] text-slate-500">{{ $rk->subKegiatan?->nama }}</p>
                            </td>
                            <td class="px-4 py-3.5 text-slate-600">{{ $rk->label_periode }}</td>
                            <td class="px-4 py-3.5 font-medium text-slate-800">{{ $rk->user?->name }}</td>
                            <td class="px-4 py-3.5 text-right font-semibold text-slate-800">Rp{{ number_format((float)$rk->estimasi_anggaran, 0, ',', '.') }}</td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $rk->badge_status_classes }}">{{ $rk->label_status }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                @if($rk->link_bukti_dukung)
                                    <a href="{{ $rk->link_bukti_dukung }}" target="_blank" class="font-semibold text-[#08A956] hover:underline">Buka Drive ↗</a>
                                @else
                                    <span class="text-slate-400">Belum ada</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-slate-400">Belum ada data kegiatan pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('rekapChart');
    if (!ctx || !window.Chart) return;
    new window.Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Selesai', 'Berjalan', 'Tertunda', 'Belum Mulai'],
            datasets: [{
                data: [{{ $selesai }}, {{ $berjalan }}, {{ $tertunda }}, {{ $belumMulai }}],
                backgroundColor: ['#08A956', '#004282', '#F59E0B', '#CBD5E1'],
                borderWidth: 0,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '66%',
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } }
            }
        }
    });
});
</script>
@endpush
