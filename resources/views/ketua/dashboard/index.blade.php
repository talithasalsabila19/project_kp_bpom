@extends('layouts.ketua')

@section('title', 'Dashboard')

@section('breadcrumb')
    <span>Ruang Kerja Ketua Tim</span>
    <span>/</span>
    <span class="text-white">Dashboard Kendali Operasional</span>
@endsection

@section('topbar_right')
    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded bg-white/15 text-white text-[12px] font-semibold">
        <span class="material-symbols-outlined text-[15px]" aria-hidden="true">calendar_today</span>
        <span class="tabular-nums">{{ $today->translatedFormat('F Y') }} {{ $twRoman }}</span>
    </span>
@endsection

@section('content')
    <section class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-col">
            <span class="text-[12px] font-semibold tracking-wide text-[#006D35] uppercase">RINGKASAN KENDALI KETUA TIM</span>
            <h1 class="font-headline text-[24px] font-bold text-[#1A1C20] leading-tight">Dashboard Kendali Operasional</h1>
            <p class="text-[14px] text-[#424750]">Ringkasan rencana kerja, dinas luar, kelengkapan SPJ, dan pagu internal TA {{ $activeYear }}</p>
        </div>
    </section>

    {{-- 4 KPI Cards --}}
    <section class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4 items-stretch">
        <article class="h-full bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col justify-between gap-3">
            <header class="flex items-center justify-between gap-2">
                <h2 class="text-[15px] font-semibold text-[#424750]">Total Pagu Awal {{ $activeYear }}</h2>
                <span class="material-symbols-outlined text-[#004282] text-[20px]" aria-hidden="true">account_balance_wallet</span>
            </header>
            <div class="flex flex-col gap-1">
                <p class="font-display text-[26px] font-extrabold text-[#1A1C20] tabular-nums leading-tight">Rp{{ number_format($totalPaguAwal, 0, ',', '.') }}</p>
                <p class="text-[13px] text-[#424750]">Alokasi resmi {{ $paguList->count() }} sub-kegiatan</p>
            </div>
        </article>

        <article class="h-full bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col justify-between gap-3">
            <header class="flex items-center justify-between gap-2">
                <h2 class="text-[15px] font-semibold text-[#424750]">Dana Terikat (Komitmen)</h2>
                <span class="material-symbols-outlined text-[#904D00] text-[20px]" aria-hidden="true">lock_clock</span>
            </header>
            <div class="flex flex-col gap-1">
                <p class="font-display text-[26px] font-extrabold text-[#1A1C20] tabular-nums leading-tight">Rp{{ number_format($totalDanaTerikat, 0, ',', '.') }}</p>
                <p class="text-[13px] text-[#424750]">{{ $dinasTervalidasiCount }} kegiatan dinas tervalidasi</p>
            </div>
        </article>

        <article class="h-full bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col justify-between gap-3">
            <header class="flex items-center justify-between gap-2">
                <h2 class="text-[15px] font-semibold text-[#424750]">Realisasi SPJ Selesai</h2>
                <span class="material-symbols-outlined text-[#006D35] text-[20px]" aria-hidden="true">check_circle</span>
            </header>
            <div class="flex flex-col gap-1">
                <p class="font-display text-[26px] font-extrabold text-[#006D35] tabular-nums leading-tight">Rp{{ number_format($totalRealisasi, 0, ',', '.') }}</p>
                <p class="text-[13px] text-[#424750]">Telah diverifikasi &amp; serah TU</p>
            </div>
        </article>

        <article class="h-full bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col justify-between gap-3">
            <header class="flex items-center justify-between gap-2">
                <h2 class="text-[15px] font-semibold text-[#424750]">Estimasi Sisa Pagu</h2>
                <span class="material-symbols-outlined text-[#004282] text-[20px]" aria-hidden="true">savings</span>
            </header>
            <div class="flex flex-col gap-1">
                <p class="font-display text-[26px] font-extrabold text-[#004282] tabular-nums leading-tight">Rp{{ number_format($estimasiSisaPagu, 0, ',', '.') }}</p>
                <p class="text-[13px] text-[#424750]">{{ number_format($persenSisa, 1, ',', '.') }}% ruang anggaran tersedia</p>
            </div>
        </article>
    </section>

    {{-- Main Two-Column Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        {{-- Left 2/3 --}}
        <div class="lg:col-span-2 flex flex-col gap-6">
            {{-- Agenda Perjalanan Dinas Berjalan --}}
            <section class="bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-4">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="font-headline text-[20px] font-bold text-[#1A1C20]">Agenda Perjalanan Dinas Berjalan</h2>
                        <p class="text-[14px] text-[#424750]">Penugasan personel tim Infokom periode {{ $today->translatedFormat('F Y') }}</p>
                    </div>
                    <a href="{{ route('ketua.dinas-luar.index') }}" class="text-[13px] font-semibold text-[#004282] hover:underline">Lihat Semua</a>
                </div>

                <div class="overflow-x-auto border border-[#C3C6D2] rounded-lg">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-[#F5F7FA] border-b border-[#C3C6D2]">
                            <tr>
                                <th scope="col" class="px-4 py-2.5 text-[12px] font-semibold text-[#424750]">Kegiatan &amp; Tujuan</th>
                                <th scope="col" class="px-4 py-2.5 text-[12px] font-semibold text-[#424750]">Tanggal</th>
                                <th scope="col" class="px-4 py-2.5 text-[12px] font-semibold text-[#424750]">Personel</th>
                                <th scope="col" class="px-4 py-2.5 text-[12px] font-semibold text-[#424750]">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#C3C6D2]">
                            @forelse($agendaDinas as $dl)
                                @php
                                    $personelNames = collect([$dl->pic?->name . ' (PIC)'])
                                        ->merge($dl->personel->where('id', '!=', $dl->pic_user_id)->pluck('name'))
                                        ->filter()
                                        ->implode(', ');
                                    $badgeStyle = match ($dl->status) {
                                        'terjadwal', 'berlangsung' => 'bg-[#D5E3FF] text-[#001B3C]',
                                        'selesai' => 'bg-[#C4FFCC] text-[#00210C]',
                                        'menunggu_validasi', 'menunggu_nomor_surat' => 'bg-[#FFDCC3] text-[#2F1500]',
                                        default => 'bg-[#F5F7FA] text-[#424750]',
                                    };
                                @endphp
                                <tr class="hover:bg-[#F5F7FA]/60 transition-colors">
                                    <td class="px-4 py-3.5">
                                        <a href="{{ route('ketua.dinas-luar.show', $dl) }}" class="text-[15px] font-semibold text-[#004282] hover:underline">
                                            {{ $dl->nama_kegiatan }}
                                        </a>
                                        <div class="text-[13px] text-[#424750]">{{ $dl->tujuan }}</div>
                                    </td>
                                    <td class="px-4 py-3.5 text-[14px] text-[#1A1C20] tabular-nums whitespace-nowrap">
                                        {{ $dl->tanggal_berangkat->format('d') }}–{{ $dl->tanggal_pulang->translatedFormat('d M Y') }}
                                    </td>
                                    <td class="px-4 py-3.5 text-[14px] text-[#1A1C20]">{{ $personelNames }}</td>
                                    <td class="px-4 py-3.5">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[12px] font-semibold {{ $badgeStyle }}">
                                            {{ $dl->label_status }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-[13px] text-[#424750]">
                                        Belum ada agenda perjalanan dinas tercatat.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Serapan Pagu Per Sub-Kegiatan --}}
            <section class="bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-headline text-[20px] font-bold text-[#1A1C20]">Serapan Pagu Per Sub-Kegiatan</h2>
                        <span class="text-[12px] font-semibold text-[#424750]">Formula: Pagu Awal − (Terikat + Realisasi)</span>
                    </div>
                </div>
                <div class="flex flex-col gap-4">
                    @forelse($paguList as $pagu)
                        @php
                            $awal = (float) $pagu->pagu_awal;
                            $terikat = (float) $pagu->dana_terikat;
                            $real = (float) $pagu->realisasi;
                            $sisa = max(0, $awal - ($terikat + $real));
                            $pctReal = $awal > 0 ? min(100, round(($real / $awal) * 100, 1)) : 0;
                            $pctTerikat = $awal > 0 ? min(100 - $pctReal, round(($terikat / $awal) * 100, 1)) : 0;
                        @endphp
                        <div class="flex flex-col gap-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <a href="{{ route('ketua.anggaran.sub-kegiatan', $pagu->sub_kegiatan_id) }}"
                                   class="text-[15px] font-semibold text-[#004282] hover:underline inline-flex items-center gap-1">
                                    <span>{{ $pagu->subKegiatan?->nama ?? 'Sub-Kegiatan' }}</span>
                                    <span class="material-symbols-outlined text-[15px]" aria-hidden="true">arrow_forward</span>
                                </a>
                                <span class="font-mono text-[13px] text-[#1A1C20] tabular-nums">
                                    Sisa Rp{{ number_format($sisa, 0, ',', '.') }} / Rp{{ number_format($awal, 0, ',', '.') }}
                                </span>
                            </div>
                            <div class="w-full h-2.5 rounded-full bg-[#F5F7FA] overflow-hidden flex">
                                @if($pctReal > 0)
                                    <div class="bg-[#006D35] h-2.5" style="width: {{ $pctReal }}%;" title="Realisasi"></div>
                                @endif
                                @if($pctTerikat > 0)
                                    <div class="bg-[#904D00] h-2.5" style="width: {{ $pctTerikat }}%;" title="Dana Terikat"></div>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-[13px] text-[#424750]">Data pagu sub-kegiatan tahun {{ $activeYear }} belum ditetapkan.</p>
                    @endforelse
                </div>
            </section>
        </div>

        {{-- Right 1/3: Perlu Perhatian --}}
        <aside class="bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-4">
            <h2 class="font-headline text-[20px] font-bold text-[#1A1C20]">Perlu Perhatian</h2>
            <div class="flex flex-col gap-3">
                <a href="{{ route('ketua.rencana-kerja.index') }}"
                   class="p-4 rounded-lg bg-[#D5E3FF] text-[#001B3C] flex items-center justify-between gap-3 hover:opacity-95 transition-opacity">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">fact_check</span>
                        <div>
                            <p class="text-[15px] font-semibold">Usulan Rencana Kerja Staf</p>
                            <p class="text-[13px]">Menunggu persetujuan / ACC Ketua</p>
                        </div>
                    </div>
                    <span class="font-display text-[20px] font-bold tabular-nums">{{ $usulanRkCount }}</span>
                </a>

                <a href="{{ route('ketua.dinas-luar.pending') }}"
                   class="p-4 rounded-lg bg-[#FFDCC3] text-[#2F1500] flex items-center justify-between gap-3 hover:opacity-95 transition-opacity">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">pending_actions</span>
                        <div>
                            <p class="text-[15px] font-semibold">Menunggu Validasi Jadwal</p>
                            <p class="text-[13px]">Usulan PIC perlu persetujuan</p>
                        </div>
                    </div>
                    <span class="font-display text-[20px] font-bold tabular-nums">{{ $pendingDinasCount }}</span>
                </a>

                <a href="{{ route('ketua.spj.overdue') }}"
                   class="p-4 rounded-lg bg-[#F5F7FA] border border-[#C3C6D2] text-[#1A1C20] flex items-center justify-between gap-3 hover:bg-[#E2E2E8] transition-colors">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-[20px] text-[#BA1A1A]" aria-hidden="true">schedule</span>
                        <div>
                            <p class="text-[15px] font-semibold">SPJ Belum Lengkap / Overdue</p>
                            <p class="text-[13px] text-[#424750]">{{ $spjAktifCount }} belum lengkap {{ $spjOverdueCount }} terlambat (&gt;5 hari)</p>
                        </div>
                    </div>
                    <span class="font-display text-[20px] font-bold text-[#BA1A1A] tabular-nums">{{ $spjBelumLengkapCount }}</span>
                </a>
            </div>

            <div class="pt-4 border-t border-[#C3C6D2] flex flex-col gap-2.5">
                <h3 class="text-[15px] font-semibold text-[#1A1C20]">Capaian Rencana Kerja {{ $twRoman }}</h3>
                <div class="flex items-center justify-between">
                    <span class="text-[13px] text-[#424750]">Indikator PK Berbukti Dukung</span>
                    <span class="font-mono text-[13px] text-[#006D35] font-semibold tabular-nums">{{ $rkTwPersen }}% ({{ $rkTwBerbukti }}/{{ $rkTwTotal }})</span>
                </div>
                <div class="w-full h-2.5 rounded-full bg-[#F5F7FA] overflow-hidden">
                    <div class="bg-[#08A956] h-2.5 rounded-full" style="width: {{ $rkTwPersen }}%;"></div>
                </div>
            </div>
        </aside>
    </div>
@endsection
