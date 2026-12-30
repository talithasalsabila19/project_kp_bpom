@extends('layouts.ketua')

@section('title', 'Pemantauan Anggaran & Realisasi Kegiatan')

@section('breadcrumb')
    <span>Ruang Kerja Ketua Tim</span>
    <span>/</span>
    <span class="text-white">Pemantauan Anggaran &amp; Status Realisasi</span>
@endsection

@section('sidebar_card')
    <div class="p-3 rounded-xl bg-[#C4FFCC]/40 border border-[#006D35]/30 flex flex-col gap-2">
        <span class="text-[11px] font-bold tracking-wide text-[#006D35] uppercase">SINKRONISASI PERAN</span>
        <p class="text-[13px] leading-snug text-[#424750]">Angka realisasi &amp; SPJ diperbarui langsung oleh Admin Keuangan.</p>
        <a href="{{ route('ketua.spj.index') }}"
           class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-[#08A956] text-white text-xs font-semibold shadow-sm hover:bg-[#068A45] transition-colors">
            <span class="material-symbols-outlined text-[15px]">fact_check</span>
            <span>Pantau Berkas SPJ</span>
        </a>
    </div>
@endsection

@section('content')
    <section class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-col">
            <span class="text-[12px] font-semibold tracking-wide text-[#006D35] uppercase">PEMANTAUAN STATUS REALISASI ANGGARAN</span>
            <h1 class="font-headline text-[24px] font-bold text-[#1A1C20]">Pemantauan Anggaran &amp; Realisasi Kegiatan</h1>
            <p class="text-[14px] text-[#424750]">Ringkasan serapan pagu, dana terikat, dan status realisasi {{ $paguList->count() }} sub-kegiatan Tim Infokom TA {{ $activeYear }}</p>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('ketua.rekap.export.excel', ['tahun' => $activeYear]) }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#08A956] text-white text-xs font-semibold shadow-sm hover:bg-[#068A45] transition-colors">
                <span class="material-symbols-outlined text-[16px]">table_view</span>
                <span>Unduh Excel</span>
            </a>
            <a href="{{ route('ketua.rekap.export.pdf', ['tahun' => $activeYear]) }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                <span class="material-symbols-outlined text-[16px]">picture_as_pdf</span>
                <span>Unduh PDF</span>
            </a>
        </div>
    </section>

    {{-- 4 KPI Cards --}}
    <section class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4 items-stretch">
        <article class="bg-white border border-[#C3C6D2] rounded-xl p-5 flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between">
                <span class="text-[12px] font-bold text-[#424750] uppercase">TOTAL PAGU AWAL</span>
                <span class="w-7 h-7 rounded-lg bg-[#D5E3FF] text-[#004282] flex items-center justify-center">
                    <span class="material-symbols-outlined text-[16px]">account_balance_wallet</span>
                </span>
            </div>
            <p class="font-display text-[26px] font-extrabold text-[#1A1C20] tabular-nums">Rp{{ number_format($totalPaguAwal, 0, ',', '.') }}</p>
            <p class="text-[12px] text-[#424750]">Alokasi resmi {{ $paguList->count() }} sub-kegiatan</p>
        </article>

        <article class="bg-white border border-[#C3C6D2] rounded-xl p-5 flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between">
                <span class="text-[12px] font-bold text-[#004282] uppercase">REALISASI SPJ ({{ number_format($persenRealisasi, 1, ',', '.') }}%)</span>
                <span class="w-7 h-7 rounded-lg bg-[#D5E3FF] text-[#004282] flex items-center justify-center">
                    <span class="material-symbols-outlined text-[16px]">check_circle</span>
                </span>
            </div>
            <p class="font-display text-[26px] font-extrabold text-[#004282] tabular-nums">Rp{{ number_format($totalRealisasi, 0, ',', '.') }}</p>
            <p class="text-[12px] text-[#424750]">Terverifikasi Admin Keuangan</p>
        </article>

        <article class="bg-white border border-[#C3C6D2] rounded-xl p-5 flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between">
                <span class="text-[12px] font-bold text-[#904D00] uppercase">DANA TERIKAT ({{ number_format($persenTerikat, 1, ',', '.') }}%)</span>
                <span class="w-7 h-7 rounded-lg bg-[#FFDCC3] text-[#904D00] flex items-center justify-center">
                    <span class="material-symbols-outlined text-[16px]">lock</span>
                </span>
            </div>
            <p class="font-display text-[26px] font-extrabold text-[#904D00] tabular-nums">Rp{{ number_format($totalDanaTerikat, 0, ',', '.') }}</p>
            <p class="text-[12px] text-[#424750]">Komitmen menunggu SPJ</p>
        </article>

        <article class="bg-white border border-[#C3C6D2] rounded-xl p-5 flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between">
                <span class="text-[12px] font-bold text-[#006D35] uppercase">SISA PAGU ({{ number_format($persenSisa, 1, ',', '.') }}%)</span>
                <span class="w-7 h-7 rounded-lg bg-[#C4FFCC] text-[#006D35] flex items-center justify-center">
                    <span class="material-symbols-outlined text-[16px]">savings</span>
                </span>
            </div>
            <p class="font-display text-[26px] font-extrabold text-[#006D35] tabular-nums">Rp{{ number_format($sisaPagu, 0, ',', '.') }}</p>
            <p class="text-[12px] text-[#424750]">Sisa ruang anggaran tersedia</p>
        </article>
    </section>

    {{-- Daftar & Riwayat Kegiatan --}}
    <section class="bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-4">
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-[#004282] text-[20px]">table_chart</span>
            <h2 class="font-headline text-[18px] font-bold text-[#1A1C20]">Daftar &amp; Riwayat Kegiatan</h2>
            <span class="px-2 py-0.5 rounded-full bg-[#D5E3FF] text-[#001B3C] font-mono text-[12px] font-semibold">{{ $items->total() }}</span>
        </div>

        <form method="GET" action="{{ route('ketua.anggaran.index') }}" class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 flex-1 min-w-[260px]">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama kegiatan..."
                       class="flex-1 min-w-[200px] rounded-lg border border-[#C3C6D2] bg-white px-3.5 py-2 text-[13px]">
                <select name="sub_kegiatan_id" onchange="this.form.submit()" class="rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                    <option value="">Semua Sub-Kegiatan</option>
                    @foreach($subKegiatanList as $sub)
                        <option value="{{ $sub->id }}" @selected(request('sub_kegiatan_id') == $sub->id)>{{ $sub->nama }}</option>
                    @endforeach
                </select>
                <select name="status" onchange="this.form.submit()" class="rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                    <option value="">Semua Status</option>
                    <option value="selesai" @selected(request('status') === 'selesai')>Selesai</option>
                    <option value="menunggu_spj" @selected(request('status') === 'menunggu_spj')>Menunggu SPJ</option>
                </select>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-[12px] text-[#424750]">Tampilkan:</span>
                <select name="per_page" onchange="this.form.submit()" class="rounded-lg border border-[#C3C6D2] bg-white px-2.5 py-1.5 text-[12px]">
                    @foreach([5, 10, 25] as $n)
                        <option value="{{ $n }}" @selected($perPage === $n)>{{ $n }} baris</option>
                    @endforeach
                </select>
            </div>
        </form>

        <div class="overflow-x-auto border border-[#C3C6D2] rounded-lg">
            <table class="w-full text-left border-collapse">
                <thead class="bg-[#F5F7FA] border-b border-[#C3C6D2]">
                    <tr>
                        <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">KEGIATAN</th>
                        <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">SUB-KEGIATAN</th>
                        <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">TGL KEGIATAN</th>
                        <th class="px-4 py-3 text-[12px] font-semibold text-[#424750] text-right">ESTIMASI / TERIKAT</th>
                        <th class="px-4 py-3 text-[12px] font-semibold text-[#424750] text-right">REALISASI AKHIR</th>
                        <th class="px-4 py-3 text-[12px] font-semibold text-[#424750] text-right">STATUS VERIFIKASI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#C3C6D2]">
                    @forelse($items as $dl)
                        @php
                            $spj = $dl->kartuKendaliSpj;
                            $isSelesai = $spj && $spj->status === 'selesai_tu';
                            $realisasi = $isSelesai ? (float) ($spj->realisasi_final ?? $dl->estimasi_biaya) : 0;
                        @endphp
                        <tr class="hover:bg-[#F5F7FA]/50">
                            <td class="px-4 py-3.5 text-[14px] font-bold text-[#1A1C20]">
                                <a href="{{ route('ketua.dinas-luar.show', $dl) }}" class="hover:text-[#004282] hover:underline">
                                    {{ $dl->nama_kegiatan }}
                                </a>
                            </td>
                            <td class="px-4 py-3.5 text-[13px] text-[#424750]">{{ $dl->subKegiatan?->nama ?? '-' }}</td>
                            <td class="px-4 py-3.5 font-mono text-[13px] text-[#1A1C20] tabular-nums whitespace-nowrap">{{ $dl->tanggal_berangkat->translatedFormat('d M Y') }}</td>
                            <td class="px-4 py-3.5 font-mono text-[13px] text-[#1A1C20] text-right tabular-nums">
                                Rp{{ number_format((float) $dl->estimasi_biaya, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3.5 font-mono text-[13px] font-semibold text-right tabular-nums {{ $isSelesai ? 'text-[#006D35]' : 'text-[#424750]' }}">
                                {{ $isSelesai ? 'Rp' . number_format($realisasi, 0, ',', '.') : '—' }}
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $isSelesai ? 'bg-[#C4FFCC] text-[#00210C]' : 'bg-[#FFDCC3] text-[#2F1500]' }}">
                                    {{ $isSelesai ? 'Selesai' : 'Menunggu SPJ' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-[13px] text-[#424750]">Belum ada kegiatan anggaran pada tahun {{ $activeYear }}.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $items->links() }}</div>
    </section>
@endsection
