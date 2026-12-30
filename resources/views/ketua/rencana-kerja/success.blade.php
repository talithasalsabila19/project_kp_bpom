@extends('layouts.ketua')

@section('title', 'Rencana Kerja Berhasil Ditambah')

@section('breadcrumb')
    <a href="{{ route('ketua.rencana-kerja.index') }}" class="hover:underline">Rencana Kerja</a>
    <span>/</span>
    <span class="text-white">Berhasil Ditambah</span>
@endsection

@section('topbar_right')
    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded bg-white/15 text-white text-[12px] font-semibold">
        <span class="material-symbols-outlined text-[15px]">check_circle</span>
        <span>Tersimpan ke Daftar Aktif</span>
    </span>
@endsection

@section('content')
    <div class="max-w-2xl mx-auto w-full bg-white border border-[#C3C6D2] rounded-2xl p-8 flex flex-col items-center text-center gap-5 my-4">
        <div class="w-14 h-14 rounded-full bg-[#C4FFCC] text-[#006D35] flex items-center justify-center">
            <span class="material-symbols-outlined text-[28px]">check_circle</span>
        </div>

        <div>
            <span class="text-[11px] font-bold tracking-wider text-[#006D35] uppercase">KONFIRMASI PENYIMPANAN</span>
            <h1 class="font-headline text-[24px] font-bold text-[#1A1C20] mt-1">Rencana Kerja Berhasil Ditambahkan</h1>
            <p class="text-[14px] text-[#424750] mt-1">
                Kegiatan baru telah tercatat di daftar Rencana Kerja Ketua Tim dan siap digunakan untuk pengajuan Dinas Luar.
            </p>
        </div>

        <div class="w-full p-5 rounded-xl bg-[#F5F7FA] border border-[#C3C6D2] grid grid-cols-1 sm:grid-cols-2 gap-4 text-left">
            <div>
                <span class="text-[12px] text-[#424750]">Nama Kegiatan</span>
                <p class="text-[15px] font-bold text-[#1A1C20] mt-0.5">{{ $rencanaKerja->nama_kegiatan }}</p>
            </div>
            <div>
                <span class="text-[12px] text-[#424750]">Penanggung Jawab (PIC)</span>
                <p class="text-[15px] font-bold text-[#004282] mt-0.5">{{ $rencanaKerja->user?->name ?? 'Ketua Tim Infokom' }}</p>
            </div>
            <div>
                <span class="text-[12px] text-[#424750]">Indikator PK &amp; Kode Arsip</span>
                <p class="font-mono text-[13px] font-semibold text-[#1A1C20] mt-0.5">
                    {{ $rencanaKerja->indikatorPk?->kode ?? '-' }} {{ $rencanaKerja->klasifikasiArsip?->kode ?? '-' }}
                </p>
            </div>
            <div>
                <span class="text-[12px] text-[#424750]">Status Persetujuan</span>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#C4FFCC] text-[#00210C] text-[12px] font-semibold mt-1">
                    Disetujui &amp; Aktif
                </span>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
            <a href="{{ route('ketua.rencana-kerja.index') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">
                <span class="material-symbols-outlined text-[17px]">list_alt</span>
                <span>Kembali ke Daftar Rencana Kerja</span>
            </a>
            <a href="{{ route('ketua.dinas-luar.create', ['rencana_kerja_id' => $rencanaKerja->id]) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-[#004282] text-white text-xs font-semibold shadow-sm hover:bg-[#003163]">
                <span class="material-symbols-outlined text-[17px]">arrow_forward</span>
                <span>Lanjut Tambah Dinas Luar</span>
            </a>
        </div>
    </div>
@endsection
