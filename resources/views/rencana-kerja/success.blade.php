@extends('layouts.app')

@section('title', 'Rencana Kerja Berhasil Disimpan')
@section('breadcrumb', 'Rencana Kerja / Konfirmasi')

@section('content')
<div class="mx-auto max-w-xl py-8">
    <div class="sim-card p-8 text-center">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-[#08A956]">
            <i data-lucide="check-circle-2" class="h-9 w-9"></i>
        </div>
        <p class="mt-4 text-[11px] font-bold uppercase tracking-wider text-[#08A956]">Konfirmasi Penyimpanan</p>
        <h1 class="mt-1 text-xl font-extrabold text-slate-900">
            {{ $rencanaKerja->status_dokumen === 'draft' ? 'Draft Rencana Kerja Tersimpan' : 'Rencana Kerja Berhasil Diajukan' }}
        </h1>
        <p class="mt-2 text-xs leading-relaxed text-slate-500">
            Data telah tersimpan di basis data SIM-KENDALI INFOKOM.
            @if($rencanaKerja->nominal_komitmen > 0)
                Estimasi anggaran sebesar <strong>Rp{{ number_format((float)$rencanaKerja->nominal_komitmen, 0, ',', '.') }}</strong> telah tercatat sebagai dana terikat/komitmen.
            @endif
        </p>

        <div class="mt-6 grid grid-cols-1 gap-3 rounded-xl border border-slate-200 bg-[#F5F7FA] p-4 text-left text-xs sm:grid-cols-2">
            <div>
                <p class="text-[10.5px] font-semibold uppercase text-slate-400">Nama Kegiatan</p>
                <p class="mt-0.5 font-bold text-slate-900">{{ $rencanaKerja->nama_kegiatan }}</p>
            </div>
            <div>
                <p class="text-[10.5px] font-semibold uppercase text-slate-400">PIC / Penanggung Jawab</p>
                <p class="mt-0.5 font-bold text-slate-900">{{ $rencanaKerja->user?->name }} ({{ $rencanaKerja->user?->kode_pegawai }})</p>
            </div>
            <div>
                <p class="text-[10.5px] font-semibold uppercase text-slate-400">Sub-Kegiatan</p>
                <p class="mt-0.5 font-semibold text-slate-700">{{ $rencanaKerja->subKegiatan?->nama }}</p>
            </div>
            <div>
                <p class="text-[10.5px] font-semibold uppercase text-slate-400">Status</p>
                <span class="mt-0.5 inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $rencanaKerja->badge_status_classes }}">
                    {{ $rencanaKerja->status_dokumen === 'draft' ? 'Draft' : $rencanaKerja->label_status }}
                </span>
            </div>
        </div>

        <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
            <a href="{{ route('rencana-kerja.create') }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                Tambah Lagi
            </a>
            @if($rencanaKerja->butuh_dinas_luar)
                <a href="{{ route('dinas-luar.create', ['rencana_kerja_id' => $rencanaKerja->id]) }}" class="rounded-xl bg-[#08A956] px-4 py-2.5 text-xs font-semibold text-white hover:bg-[#068A45]">
                    Lanjut Isi Dinas Luar
                </a>
            @endif
            <a href="{{ route('rencana-kerja.index') }}" class="rounded-xl bg-[#004282] px-5 py-2.5 text-xs font-semibold text-white hover:bg-[#003163]">
                Lihat Daftar Rencana Kerja
            </a>
        </div>
    </div>
</div>
@endsection
