@extends('layouts.ketua')

@section('title', 'Detail Serapan Pagu — ' . $subKegiatan->nama)

@section('breadcrumb')
    <a href="{{ route('ketua.dashboard') }}" class="hover:underline">Dashboard</a>
    <span>/</span>
    <span class="text-white">Detail Serapan Pagu — {{ $subKegiatan->nama }}</span>
@endsection

@section('topbar_right')
    <a href="{{ route('ketua.dashboard') }}"
       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded bg-white/15 text-white text-[12px] font-semibold hover:bg-white/25 transition-colors">
        <span class="material-symbols-outlined text-[15px]">arrow_back</span>
        <span>Kembali ke Dashboard</span>
    </a>
@endsection

@section('content')
    <section class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <span class="text-[12px] font-semibold tracking-wide text-[#006D35] uppercase">RINCIAN ANGGARAN SUB-KEGIATAN {{ $subKegiatan->kode }}</span>
            <h1 class="font-headline text-[24px] font-bold text-[#1A1C20]">{{ $subKegiatan->nama }}</h1>
            <p class="text-[14px] text-[#424750]">Rincian penggunaan pagu, dana komitmen perjalanan dinas, dan realisasi SPJ terverifikasi.</p>
        </div>
        <a href="{{ route('ketua.anggaran.index') }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#004282] text-white text-xs font-semibold shadow-sm hover:bg-[#003163]">
            <span class="material-symbols-outlined text-[16px]">monitoring</span>
            <span>Buka Pemantauan Anggaran</span>
        </a>
    </section>

    @php
        $awal = (float) ($summary['pagu_awal'] ?? 0);
        $real = (float) ($summary['realisasi'] ?? 0);
        $terikat = (float) ($summary['dana_terikat'] ?? 0);
        $sisa = (float) ($summary['sisa_pagu'] ?? 0);
        $pctReal = $awal > 0 ? round(($real / $awal) * 100, 1) : 0;
        $pctTerikat = $awal > 0 ? round(($terikat / $awal) * 100, 1) : 0;
        $pctSisa = $awal > 0 ? round(($sisa / $awal) * 100, 1) : 0;
    @endphp

    <section class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
        <article class="bg-white border border-[#C3C6D2] rounded-xl p-5 flex flex-col gap-1">
            <span class="text-[12px] font-semibold text-[#424750]">Pagu Awal {{ $activeYear }}</span>
            <p class="font-display text-[24px] font-extrabold text-[#1A1C20] tabular-nums">Rp{{ number_format($awal, 0, ',', '.') }}</p>
            <span class="text-[12px] text-[#424750]">100% alokasi sub-kegiatan</span>
        </article>
        <article class="bg-white border border-[#C3C6D2] rounded-xl p-5 flex flex-col gap-1">
            <span class="text-[12px] font-semibold text-[#424750]">Realisasi SPJ Selesai</span>
            <p class="font-display text-[24px] font-extrabold text-[#006D35] tabular-nums">Rp{{ number_format($real, 0, ',', '.') }}</p>
            <span class="text-[12px] text-[#424750]">{{ number_format($pctReal, 1, ',', '.') }}% sudah serah TU</span>
        </article>
        <article class="bg-white border border-[#C3C6D2] rounded-xl p-5 flex flex-col gap-1">
            <span class="text-[12px] font-semibold text-[#424750]">Dana Terikat (Komitmen)</span>
            <p class="font-display text-[24px] font-extrabold text-[#904D00] tabular-nums">Rp{{ number_format($terikat, 0, ',', '.') }}</p>
            <span class="text-[12px] text-[#424750]">{{ number_format($pctTerikat, 1, ',', '.') }}% jadwal berjalan</span>
        </article>
        <article class="bg-white border border-[#C3C6D2] rounded-xl p-5 flex flex-col gap-1">
            <span class="text-[12px] font-semibold text-[#424750]">Sisa Pagu Tersedia</span>
            <p class="font-display text-[24px] font-extrabold text-[#004282] tabular-nums">Rp{{ number_format($sisa, 0, ',', '.') }}</p>
            <span class="text-[12px] text-[#424750]">{{ number_format($pctSisa, 1, ',', '.') }}% siap digunakan</span>
        </article>
    </section>

    <section class="bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-4">
        <div class="flex items-center justify-between">
            <h2 class="font-headline text-[18px] font-bold text-[#1A1C20]">Daftar Kegiatan Pemakai Pagu Ini</h2>
            <span class="text-[13px] text-[#424750]">{{ $activities->count() }} kegiatan tercatat di TA {{ $activeYear }}</span>
        </div>

        <div class="overflow-x-auto border border-[#C3C6D2] rounded-lg">
            <table class="w-full text-left border-collapse">
                <thead class="bg-[#F5F7FA] border-b border-[#C3C6D2]">
                    <tr>
                        <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Kegiatan &amp; PIC</th>
                        <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Tanggal</th>
                        <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Jenis Dana</th>
                        <th class="px-4 py-3 text-[12px] font-semibold text-[#424750] text-right">Nominal</th>
                        <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#C3C6D2]">
                    @forelse($activities as $act)
                        @php
                            $spj = $act->kartuKendaliSpj;
                            $isFinal = $spj && $spj->status === 'selesai_tu';
                            $nominal = $isFinal ? (float) ($spj->realisasi_final ?? $act->estimasi_biaya) : (float) $act->estimasi_biaya;
                        @endphp
                        <tr class="hover:bg-[#F5F7FA]/50">
                            <td class="px-4 py-3.5">
                                <a href="{{ route('ketua.dinas-luar.show', $act) }}" class="text-[14px] font-semibold text-[#004282] hover:underline">
                                    {{ $act->nama_kegiatan }}
                                </a>
                                <div class="text-[12px] text-[#424750]">
                                    PIC: {{ $act->pic?->name }} ({{ $act->pic?->kode_pegawai ?? 'STF' }}) {{ $act->personel->count() }} Personel
                                </div>
                            </td>
                            <td class="px-4 py-3.5 font-mono text-[13px] text-[#1A1C20] tabular-nums">
                                {{ $act->tanggal_berangkat->format('d') }}–{{ $act->tanggal_pulang->translatedFormat('d M Y') }}
                            </td>
                            <td class="px-4 py-3.5 text-[13px] {{ $isFinal ? 'text-[#006D35] font-semibold' : 'text-[#424750]' }}">
                                {{ $isFinal ? 'Realisasi Final' : 'Dana Terikat' }}
                            </td>
                            <td class="px-4 py-3.5 font-mono text-[13px] font-semibold text-right tabular-nums text-[#1A1C20]">
                                Rp{{ number_format($nominal, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $isFinal ? 'bg-[#C4FFCC] text-[#00210C]' : 'bg-[#D5E3FF] text-[#001B3C]' }}">
                                    {{ $isFinal ? 'Selesai Serah TU' : $act->label_status }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-[13px] text-[#424750]">Belum ada kegiatan yang menggunakan pagu sub-kegiatan ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
