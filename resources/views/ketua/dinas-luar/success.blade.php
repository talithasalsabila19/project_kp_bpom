@extends('layouts.ketua')

@section('title', 'Jadwal Dinas Luar Berhasil Ditambahkan')

@section('breadcrumb')
    <a href="{{ route('ketua.dinas-luar.index') }}" class="hover:underline">Dinas Luar</a>
    <span>/</span>
    <span class="text-white">Berhasil Ditambah</span>
@endsection

@section('topbar_right')
    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded bg-white/15 text-white text-[12px] font-semibold">
        <span class="material-symbols-outlined text-[15px]">check_circle</span>
        <span>Jadwal &amp; Komitmen Pagu Tercatat</span>
    </span>
@endsection

@section('content')
    <div class="max-w-2xl mx-auto w-full bg-white border border-[#C3C6D2] rounded-2xl p-8 flex flex-col items-center text-center gap-5 my-4">
        <div class="w-14 h-14 rounded-full bg-[#C4FFCC] text-[#006D35] flex items-center justify-center">
            <span class="material-symbols-outlined text-[28px]">check_circle</span>
        </div>

        <div>
            <span class="text-[11px] font-bold tracking-wider text-[#006D35] uppercase">PENUGASAN DINAS LUAR BERHASIL DISIMPAN</span>
            <h1 class="font-headline text-[24px] font-bold text-[#1A1C20] mt-1">Jadwal Dinas Luar Berhasil Ditambahkan</h1>
            <p class="text-[14px] text-[#424750] mt-1">
                Jadwal penugasan telah disetujui otomatis oleh Ketua Tim, dana komitmen terkunci, dan Kartu Kendali SPJ akan aktif H+1 setelah pulang.
            </p>
        </div>

        <div class="w-full p-5 rounded-xl bg-[#F5F7FA] border border-[#C3C6D2] grid grid-cols-1 sm:grid-cols-2 gap-4 text-left">
            <div>
                <span class="text-[12px] text-[#424750]">Kegiatan &amp; Tujuan</span>
                <p class="text-[15px] font-bold text-[#1A1C20] mt-0.5">{{ $dinasLuar->nama_kegiatan }} {{ $dinasLuar->tujuan }}</p>
            </div>
            <div>
                <span class="text-[12px] text-[#424750]">Tanggal Pelaksanaan</span>
                <p class="text-[15px] font-bold text-[#1A1C20] mt-0.5 tabular-nums">
                    {{ $dinasLuar->tanggal_berangkat->format('d') }}–{{ $dinasLuar->tanggal_pulang->translatedFormat('d F Y') }}
                </p>
            </div>
            <div>
                <span class="text-[12px] text-[#424750]">Personel Berangkat</span>
                <p class="text-[14px] font-bold text-[#004282] mt-0.5">{{ $dinasLuar->personel->pluck('name')->implode(', ') }}</p>
            </div>
            <div>
                <span class="text-[12px] text-[#424750]">Estimasi &amp; Sisa Pagu Baru</span>
                <p class="font-mono text-[14px] font-bold text-[#006D35] mt-0.5 tabular-nums">
                    Rp{{ number_format((float) $dinasLuar->estimasi_biaya, 0, ',', '.') }} Sisa Rp{{ number_format((float) ($paguSummary['sisa_pagu'] ?? 0), 0, ',', '.') }}
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
            <a href="{{ route('ketua.dinas-luar.index') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">
                <span class="material-symbols-outlined text-[17px]">list_alt</span>
                <span>Kembali ke Dinas Luar</span>
            </a>
            <a href="{{ route('ketua.spj.index') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-[#004282] text-white text-xs font-semibold shadow-sm hover:bg-[#003163]">
                <span class="material-symbols-outlined text-[17px]">fact_check</span>
                <span>Lihat Kartu Kendali SPJ</span>
            </a>
        </div>
    </div>
@endsection
