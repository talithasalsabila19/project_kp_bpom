@extends('layouts.app')

@section('title', 'Jadwal Dinas Tersimpan')
@section('breadcrumb', 'Dinas Luar / Konfirmasi')

@section('content')
<div class="mx-auto max-w-xl py-8">
    <div class="sim-card p-8 text-center">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-[#08A956]">
            <i data-lucide="check-circle-2" class="h-9 w-9"></i>
        </div>
        <p class="mt-4 text-[11px] font-bold uppercase tracking-wider text-[#08A956]">Pengajuan Dinas Luar Berhasil</p>
        <h1 class="mt-1 text-xl font-extrabold text-slate-900">Jadwal Dinas Luar Berhasil Disimpan</h1>
        <p class="mt-2 text-xs leading-relaxed text-slate-500">
            Seluruh personel yang terdaftar otomatis menerima notifikasi dan melihat jadwal ini di dashboard serta kalender mereka.
        </p>

        <div class="mt-6 grid grid-cols-1 gap-3 rounded-xl border border-slate-200 bg-[#F5F7FA] p-4 text-left text-xs sm:grid-cols-2">
            <div>
                <p class="text-[10.5px] font-semibold uppercase text-slate-400">Kegiatan &amp; Tujuan</p>
                <p class="mt-0.5 font-bold text-slate-900">{{ $dinasLuar->nama_kegiatan }} — {{ $dinasLuar->tujuan }}</p>
            </div>
            <div>
                <p class="text-[10.5px] font-semibold uppercase text-slate-400">Tanggal Pelaksanaan</p>
                <p class="mt-0.5 font-bold text-slate-900">{{ $dinasLuar->tanggal_berangkat->format('d M') }} – {{ $dinasLuar->tanggal_pulang->format('d M Y') }}</p>
            </div>
            <div>
                <p class="text-[10.5px] font-semibold uppercase text-slate-400">Tim yang Berangkat</p>
                <p class="mt-0.5 font-semibold text-slate-700">{{ $dinasLuar->personel->pluck('name')->implode(', ') }}</p>
            </div>
            <div>
                <p class="text-[10.5px] font-semibold uppercase text-slate-400">Estimasi Total Biaya</p>
                <p class="mt-0.5 font-bold text-[#004282]">Rp{{ number_format((float)$dinasLuar->estimasi_biaya, 0, ',', '.') }}</p>
            </div>
        </div>

        <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
            <a href="{{ route('dinas-luar.jadwal-saya') }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                Lihat Jadwal Dinas Saya
            </a>
            <a href="{{ route('dinas-luar.persiapan', $dinasLuar) }}" class="rounded-xl bg-[#004282] px-5 py-2.5 text-xs font-semibold text-white hover:bg-[#003163]">
                Buka Persiapan Dinas
            </a>
        </div>
    </div>
</div>
@endsection
