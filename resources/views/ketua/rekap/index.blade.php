@extends('layouts.ketua')

@section('title', 'Rekap Kegiatan & Capaian Tim')

@section('breadcrumb')
    <span>Ruang Kerja Ketua Tim</span>
    <span>/</span>
    <span class="text-white">Laporan &amp; Rekap</span>
@endsection

@section('content')
    <section class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-col">
            <span class="text-[12px] font-semibold tracking-wide text-[#006D35] uppercase">REKAP KEGIATAN INFOKOM</span>
            <h1 class="font-headline text-[24px] font-bold text-[#1A1C20]">Rekap Kegiatan &amp; Capaian Tim</h1>
            <p class="text-[14px] text-[#424750]">Pilih periode harian, mingguan, bulanan, triwulanan, atau tahunan untuk memantau capaian kegiatan tim.</p>
        </div>
        <form method="GET" action="{{ route('ketua.rekap.index') }}" class="flex items-center gap-2">
            <input type="hidden" name="periode" value="{{ $periode }}">
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            @if($periode === 'triwulanan')
                <select name="triwulan" onchange="this.form.submit()" class="rounded-lg border border-[#C3C6D2] bg-white px-3 py-1.5 text-[13px]">
                    @foreach($twNames as $twKey => $twLabel)
                        <option value="{{ $twKey }}" @selected($triwulan === $twKey)>{{ $twLabel }}</option>
                    @endforeach
                </select>
            @endif
            <select name="tahun" onchange="this.form.submit()" class="rounded-lg border border-[#C3C6D2] bg-white px-3 py-1.5 text-[13px]">
                @for($y = now()->year + 1; $y >= now()->year - 2; $y--)
                    <option value="{{ $y }}" @selected($tahun === $y)>{{ $y }}</option>
                @endfor
            </select>
        </form>
    </section>

    {{-- Periode Rekap Pills --}}
    <div class="flex flex-wrap items-center gap-2">
        <span class="text-[12px] font-bold text-[#424750] uppercase mr-1">PERIODE REKAP:</span>
        @foreach(['harian' => 'Harian', 'mingguan' => 'Mingguan', 'bulanan' => 'Bulanan', 'triwulanan' => 'Triwulanan', 'tahunan' => 'Tahunan'] as $pKey => $pLabel)
            <a href="{{ route('ketua.rekap.index', ['periode' => $pKey, 'tahun' => $tahun, 'triwulan' => $triwulan, 'tab' => $activeTab]) }}"
               class="px-3.5 py-1.5 rounded-lg text-[13px] font-semibold transition-colors {{ $periode === $pKey ? 'bg-[#004282] text-white' : 'bg-white border border-[#C3C6D2] text-[#424750] hover:bg-[#F5F7FA]' }}">
                {{ $pLabel }}
            </a>
        @endforeach
    </div>

    {{-- Banner Laporan & Export --}}
    <section class="bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-5">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-[#D5E3FF] text-[#004282] flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]">calendar_month</span>
                </div>
                <div>
                    <h2 class="font-headline text-[18px] font-bold text-[#1A1C20]">
                        Laporan {{ $periode === 'triwulanan' ? ($twNames[$triwulan] ?? 'Triwulan') : ucfirst($periode) }} TA {{ $tahun }}
                    </h2>
                    <p class="text-[13px] text-[#424750]">Tim Informasi dan Komunikasi (Infokom) Data kegiatan yang belum selesai tetap ditampilkan untuk dipantau.</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('ketua.rekap.export.excel', ['tahun' => $tahun, 'triwulan' => $periode === 'triwulanan' ? $triwulan : null]) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#08A956] text-white text-xs font-semibold shadow-sm hover:bg-[#068A45]">
                    <span class="material-symbols-outlined text-[16px]">table_view</span>
                    <span>Rekap Kegiatan {{ $tahun }}.xlsx</span>
                </a>
                <a href="{{ route('ketua.rekap.export.pdf', ['tahun' => $tahun, 'triwulan' => $periode === 'triwulanan' ? $triwulan : null]) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#004282] text-white text-xs font-semibold shadow-sm hover:bg-[#003163]">
                    <span class="material-symbols-outlined text-[16px]">picture_as_pdf</span>
                    <span>Laporan Kegiatan {{ $tahun }}.pdf</span>
                </a>
            </div>
        </div>

        {{-- 4 Summary Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="p-4 rounded-xl bg-[#F5F7FA] flex flex-col gap-1">
                <span class="text-[12px] text-[#424750]">Total Kegiatan</span>
                <span class="font-display text-[26px] font-extrabold text-[#1A1C20] tabular-nums">{{ $totalKegiatan }}</span>
                <span class="text-[12px] text-[#424750]">Terdaftar pada periode ini</span>
            </div>
            <div class="p-4 rounded-xl bg-[#C4FFCC]/45 flex flex-col gap-1">
                <span class="text-[12px] text-[#006D35]">Selesai</span>
                <span class="font-display text-[26px] font-extrabold text-[#006D35] tabular-nums">{{ $selesaiCount }}</span>
                <span class="text-[12px] text-[#424750]">Terlaksana &amp; terdata</span>
            </div>
            <div class="p-4 rounded-xl bg-[#D5E3FF]/50 flex flex-col gap-1">
                <span class="text-[12px] text-[#004282]">Dalam Proses</span>
                <span class="font-display text-[26px] font-extrabold text-[#004282] tabular-nums">{{ $prosesCount }}</span>
                <span class="text-[12px] text-[#424750]">Sedang berjalan</span>
            </div>
            <div class="p-4 rounded-xl bg-[#FFDCC3]/55 flex flex-col gap-1">
                <span class="text-[12px] text-[#904D00]">Belum Terlaksana</span>
                <span class="font-display text-[26px] font-extrabold text-[#904D00] tabular-nums">{{ $belumCount }}</span>
                <span class="text-[12px] text-[#424750]">Dipantau ke periode berikut</span>
            </div>
        </div>

        <div class="p-3.5 rounded-xl bg-[#F5F7FA] flex items-center justify-between gap-4">
            <span class="text-[13px] font-semibold text-[#1A1C20]">Penyelesaian Periode Ini</span>
            <div class="flex items-center gap-3 flex-1 max-w-md">
                <div class="flex-1 h-2.5 rounded-full bg-white overflow-hidden">
                    <div class="bg-[#08A956] h-2.5 rounded-full" style="width: {{ $penyelesaianPersen }}%;"></div>
                </div>
                <span class="font-mono text-[13px] font-bold text-[#006D35] tabular-nums">{{ $penyelesaianPersen }}%</span>
            </div>
        </div>
    </section>

    {{-- Sub-Tabs --}}
    <section class="bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-4">
        <div class="flex flex-wrap items-center gap-2 border-b border-[#C3C6D2] pb-3">
            @foreach([
                'rincian' => '1. Rincian Kegiatan',
                'bukti' => '2. Bukti Kegiatan (Google Drive)',
                'anggaran' => '3. Rekap Anggaran & Pagu',
            ] as $tKey => $tLabel)
                <a href="{{ route('ketua.rekap.index', ['periode' => $periode, 'tahun' => $tahun, 'triwulan' => $triwulan, 'tab' => $tKey]) }}"
                   class="px-3.5 py-2 rounded-lg text-[13px] font-semibold transition-colors {{ $activeTab === $tKey ? 'bg-[#004282] text-white' : 'text-[#424750] hover:bg-[#F5F7FA]' }}">
                    {{ $tLabel }}
                </a>
            @endforeach
        </div>

        @if($activeTab === 'anggaran')
            <div class="overflow-x-auto border border-[#C3C6D2] rounded-lg">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-[#F5F7FA] border-b border-[#C3C6D2]">
                        <tr>
                            <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Sub-Kegiatan</th>
                            <th class="px-4 py-3 text-[12px] font-semibold text-[#424750] text-right">Pagu Awal</th>
                            <th class="px-4 py-3 text-[12px] font-semibold text-[#424750] text-right">Dana Terikat</th>
                            <th class="px-4 py-3 text-[12px] font-semibold text-[#424750] text-right">Realisasi</th>
                            <th class="px-4 py-3 text-[12px] font-semibold text-[#424750] text-right">Sisa Pagu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#C3C6D2]">
                        @foreach($paguList as $p)
                            @php $sisa = max(0, (float)$p->pagu_awal - ((float)$p->dana_terikat + (float)$p->realisasi)); @endphp
                            <tr>
                                <td class="px-4 py-3 text-[13px] font-semibold text-[#1A1C20]">{{ $p->subKegiatan?->nama }}</td>
                                <td class="px-4 py-3 font-mono text-[13px] text-right tabular-nums">Rp{{ number_format((float)$p->pagu_awal, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 font-mono text-[13px] text-right tabular-nums text-[#904D00]">Rp{{ number_format((float)$p->dana_terikat, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 font-mono text-[13px] text-right tabular-nums text-[#006D35]">Rp{{ number_format((float)$p->realisasi, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 font-mono text-[13px] font-bold text-right tabular-nums text-[#004282]">Rp{{ number_format($sisa, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @elseif($activeTab === 'bukti')
            <div class="overflow-x-auto border border-[#C3C6D2] rounded-lg">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-[#F5F7FA] border-b border-[#C3C6D2]">
                        <tr>
                            <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Nama Kegiatan</th>
                            <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">PIC</th>
                            <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Tautan Google Drive</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#C3C6D2]">
                        @forelse($allItems as $item)
                            <tr>
                                <td class="px-4 py-3 text-[13px] font-semibold text-[#1A1C20]">{{ $item->nama_kegiatan }}</td>
                                <td class="px-4 py-3 text-[13px] text-[#424750]">{{ $item->user?->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-[13px]">
                                    @if($item->link_bukti_dukung)
                                        <a href="{{ $item->link_bukti_dukung }}" target="_blank" rel="noopener" class="text-[#004282] font-semibold hover:underline">Buka Folder Drive</a>
                                    @else
                                        <span class="text-[#737781]">Belum ditautkan</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-4 py-6 text-center text-[13px] text-[#424750]">Belum ada kegiatan pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
            <div class="overflow-x-auto border border-[#C3C6D2] rounded-lg">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-[#F5F7FA] border-b border-[#C3C6D2]">
                        <tr>
                            <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">No.</th>
                            <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Nama Kegiatan</th>
                            <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Bulan / Periode</th>
                            <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">PIC</th>
                            <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#C3C6D2]">
                        @forelse($allItems as $item)
                            @php
                                $pill = match ($item->status_progres) {
                                    'selesai' => 'bg-[#C4FFCC] text-[#00210C]',
                                    'berjalan' => 'bg-[#D5E3FF] text-[#001B3C]',
                                    default => 'bg-[#FFDCC3] text-[#2F1500]',
                                };
                            @endphp
                            <tr>
                                <td class="px-4 py-3 font-mono text-[13px] text-[#424750]">{{ $loop->iteration }}</td>
                                <td class="px-4 py-3 text-[14px] font-semibold text-[#1A1C20]">{{ $item->nama_kegiatan }}</td>
                                <td class="px-4 py-3 text-[13px] text-[#424750]">{{ $bulanNames[$item->bulan_ke] ?? $item->label_periode }}</td>
                                <td class="px-4 py-3 text-[13px] text-[#424750]">{{ $item->user?->name ?? '-' }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $pill }}">
                                        {{ $item->label_status }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-[13px] text-[#424750]">Tidak ada kegiatan tercatat pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <p class="text-[12px] text-[#424750]">
        Catatan: Laporan rekap monitoring SIM-KENDALI INFOKOM digunakan untuk evaluasi internal Tim Infokom dan bukan pengganti sistem pelaporan resmi pada SAKTI / OM-SPAN.
    </p>
@endsection
