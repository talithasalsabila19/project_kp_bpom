@extends('layouts.ketua')

@section('title', 'Daftar SPJ Belum Lengkap & Overdue')

@section('breadcrumb')
    <a href="{{ route('ketua.dashboard') }}" class="hover:underline">Dashboard</a>
    <span>/</span>
    <span class="text-white">Perlu Perhatian: SPJ Belum Lengkap &amp; Overdue</span>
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
        <div class="flex flex-col">
            <span class="text-[12px] font-semibold tracking-wide text-[#BA1A1A] uppercase">PERLU PERHATIAN KELENGKAPAN SPJ PASCA-DINAS</span>
            <h1 class="font-headline text-[24px] font-bold text-[#1A1C20]">Daftar SPJ Belum Lengkap &amp; Overdue ({{ $belumLengkapCount }} Berkas)</h1>
            <p class="text-[14px] text-[#424750]">
                {{ max(0, $belumLengkapCount - $overdueCount) }} berkas masih dalam proses kelengkapan dokumen &amp; {{ $overdueCount }} berkas terlambat lebih dari 5 hari kerja.
            </p>
        </div>
        <a href="{{ route('ketua.spj.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-[#004282] text-white text-xs font-semibold shadow-sm hover:bg-[#003163]">
            <span class="material-symbols-outlined text-[17px]">fact_check</span>
            <span>Buka Kartu Kendali Lengkap</span>
        </a>
    </section>

    <section class="bg-white border border-[#C3C6D2] rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-[#F5F7FA] border-b border-[#C3C6D2]">
                    <tr>
                        <th class="px-5 py-3 text-[12px] font-semibold text-[#424750]">Kegiatan &amp; PIC</th>
                        <th class="px-5 py-3 text-[12px] font-semibold text-[#424750]">Tgl Pulang</th>
                        <th class="px-5 py-3 text-[12px] font-semibold text-[#424750]">Progres Berkas</th>
                        <th class="px-5 py-3 text-[12px] font-semibold text-[#424750]">Status</th>
                        <th class="px-5 py-3 text-[12px] font-semibold text-[#424750] text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#C3C6D2]">
                    @forelse($list as $item)
                        @php
                            $done = $item->checklist_completed_count;
                            $pct = (int) round(($done / 6) * 100);
                            $kurang = max(0, 6 - $done);
                            $isOverdue = $item->tenggat_spj && $item->tenggat_spj->lt($today);
                        @endphp
                        <tr class="hover:bg-[#F5F7FA]/50">
                            <td class="px-5 py-4">
                                <p class="text-[15px] font-bold text-[#1A1C20]">{{ $item->dinasLuar?->nama_kegiatan ?? $item->kode_spj }}</p>
                                <p class="text-[13px] text-[#424750]">
                                    PIC: {{ $item->pic?->name }} ({{ $item->pic?->kode_pegawai ?? 'STF' }}) Kurang {{ $kurang }} dokumen
                                </p>
                            </td>
                            <td class="px-5 py-4 font-mono text-[13px] tabular-nums {{ $isOverdue ? 'text-[#BA1A1A] font-semibold' : 'text-[#1A1C20]' }}">
                                {{ $item->dinasLuar?->tanggal_pulang?->translatedFormat('d M Y') ?? '-' }}
                            </td>
                            <td class="px-5 py-4 font-mono text-[13px] font-semibold {{ $isOverdue ? 'text-[#BA1A1A]' : 'text-[#004282]' }}">
                                {{ $done }}/6 ({{ $pct }}%)
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[12px] font-semibold {{ $isOverdue ? 'bg-[#FFDAD6] text-[#410002]' : 'bg-[#FFDCC3] text-[#2F1500]' }}">
                                    {{ $isOverdue ? 'Overdue (>5 Hari)' : 'Belum Lengkap' }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('ketua.spj.show', $item) }}" class="text-[13px] font-semibold text-[#004282] hover:underline">
                                    Periksa Berkas
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-[13px] text-[#424750]">
                                Seluruh berkas SPJ sudah lengkap.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
