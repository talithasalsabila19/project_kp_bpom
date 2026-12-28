@extends('layouts.app')

@section('title', 'Detail Rencana Kerja')
@section('breadcrumb', 'Rencana Kerja / Detail')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-start gap-3">
            <a href="{{ route('rencana-kerja.index') }}" title="Kembali" aria-label="Kembali"
               class="mt-0.5 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-[#004282] shadow-sm transition hover:border-[#004282] hover:bg-blue-50">
                <i data-lucide="arrow-left" class="h-4.5 w-4.5"></i>
            </a>
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">{{ $rencanaKerja->nama_kegiatan }}</h1>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($rencanaKerja->butuh_dinas_luar && $rencanaKerja->dinasLuar->isEmpty())
                <a href="{{ route('dinas-luar.create', ['rencana_kerja_id' => $rencanaKerja->id]) }}"
                   class="rounded-xl bg-[#08A956] px-4 py-2 text-xs font-semibold text-white hover:bg-[#068A45]">
                    + Buat Jadwal Dinas Luar
                </a>
            @endif
            @if($rencanaKerja->canBeEditedBy(auth()->user()))
                <a href="{{ route('rencana-kerja.edit', $rencanaKerja) }}"
                   class="rounded-xl bg-[#004282] px-4 py-2 text-xs font-semibold text-white hover:bg-[#003163]">
                    Edit Rencana Kerja
                </a>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        <div class="sim-card p-6 space-y-5 lg:col-span-8">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full border px-3 py-1 text-xs font-semibold {{ $rencanaKerja->badge_status_classes }}">{{ $rencanaKerja->label_status }}</span>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">{{ strtoupper($rencanaKerja->status_dokumen) }}</span>
                <span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-[#004282]">Progres {{ $rencanaKerja->progres_persen }}%</span>
            </div>

            <div>
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">Deskripsi Kegiatan</h2>
                <p class="mt-1.5 text-sm leading-relaxed text-slate-700">{{ $rencanaKerja->deskripsi ?: 'Belum ada deskripsi.' }}</p>
            </div>

            <div class="grid grid-cols-1 gap-4 rounded-xl bg-[#F5F7FA] p-4 sm:grid-cols-2 text-xs">
                <div>
                    <p class="font-semibold text-slate-400 uppercase">Sub-Kegiatan</p>
                    <p class="mt-0.5 font-bold text-slate-800">{{ $rencanaKerja->subKegiatan?->kode }} — {{ $rencanaKerja->subKegiatan?->nama }}</p>
                </div>
                <div>
                    <p class="font-semibold text-slate-400 uppercase">Periode</p>
                    <p class="mt-0.5 font-bold text-slate-800">{{ $rencanaKerja->label_periode }}</p>
                </div>
                <div>
                    <p class="font-semibold text-slate-400 uppercase">Indikator PK</p>
                    <p class="mt-0.5 font-semibold text-slate-700">{{ $rencanaKerja->indikatorPk?->kode ? $rencanaKerja->indikatorPk->kode . ' — ' . $rencanaKerja->indikatorPk->nama : '-' }}</p>
                </div>
                <div>
                    <p class="font-semibold text-slate-400 uppercase">Kode Klasifikasi Arsip</p>
                    <p class="mt-0.5 font-semibold text-slate-700">{{ $rencanaKerja->klasifikasiArsip?->kode ? $rencanaKerja->klasifikasiArsip->kode . ' — ' . $rencanaKerja->klasifikasiArsip->nama : '-' }}</p>
                </div>
                <div>
                    <p class="font-semibold text-slate-400 uppercase">Tanggal Pelaksanaan</p>
                    <p class="mt-0.5 font-bold text-slate-800">{{ $rencanaKerja->tanggal_mulai->format('d M Y') }} – {{ $rencanaKerja->tanggal_selesai->format('d M Y') }}</p>
                </div>
                <div>
                    <p class="font-semibold text-slate-400 uppercase">Perjalanan Dinas</p>
                    <p class="mt-0.5 font-bold text-slate-800">{{ $rencanaKerja->butuh_dinas_luar ? 'Ya, membutuhkan dinas luar' : 'Tidak' }}</p>
                </div>
            </div>

            <div class="border-t border-slate-100 pt-4">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400">Bukti Dukung Google Drive</h2>
                @if($rencanaKerja->link_bukti_dukung)
                    <div class="mt-2 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50/70 p-3.5">
                        <div class="min-w-0">
                            <p class="truncate text-xs font-semibold text-emerald-900">{{ $rencanaKerja->link_bukti_dukung }}</p>
                            <p class="text-[11px] text-emerald-700">{{ $rencanaKerja->keterangan_dokumen ?: 'Tautan folder Google Drive' }}</p>
                        </div>
                        <a href="{{ $rencanaKerja->link_bukti_dukung }}" target="_blank" rel="noopener"
                           class="inline-flex shrink-0 items-center gap-1.5 rounded-lg bg-[#08A956] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#068A45]">
                            <i data-lucide="external-link" class="h-3.5 w-3.5"></i>
                            Buka Drive
                        </a>
                    </div>
                @else
                    <p class="mt-1.5 text-xs text-slate-500">Belum ada tautan Google Drive yang dilampirkan.</p>
                @endif
            </div>
        </div>

        <div class="space-y-4 lg:col-span-4">
            <div class="sim-card p-5">
                <h3 class="text-sm font-bold text-slate-900">Ringkasan Anggaran</h3>
                <div class="mt-3 space-y-2.5 text-xs">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Estimasi Anggaran</span>
                        <span class="font-bold text-slate-900">Rp{{ number_format((float)$rencanaKerja->estimasi_anggaran, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Komitmen Dana Terikat</span>
                        <span class="font-bold text-[#004282]">Rp{{ number_format((float)$rencanaKerja->nominal_komitmen, 0, ',', '.') }}</span>
                    </div>
                    <div class="border-t border-slate-100 pt-2 text-[11.5px] text-slate-500">
                        {{ $rencanaKerja->keterangan_anggaran ?: 'Tidak ada catatan anggaran tambahan.' }}
                    </div>
                </div>
            </div>

            <div class="sim-card p-5">
                <h3 class="text-sm font-bold text-slate-900">Dinas Luar Terkait</h3>
                <div class="mt-3 space-y-2.5">
                    @forelse($rencanaKerja->dinasLuar as $dl)
                        <a href="{{ route('dinas-luar.show', $dl) }}" class="block rounded-xl border border-slate-200 p-3 hover:border-[#004282]/40">
                            <p class="text-xs font-bold text-slate-900">{{ $dl->tujuan }}</p>
                            <p class="mt-0.5 text-[11px] text-slate-500">{{ $dl->tanggal_berangkat->format('d M') }} – {{ $dl->tanggal_pulang->format('d M Y') }}</p>
                            <span class="mt-1.5 inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold {{ $dl->badge_status_classes }}">{{ $dl->label_status }}</span>
                        </a>
                    @empty
                        <p class="text-xs text-slate-500">Belum ada jadwal dinas luar terhubung.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
