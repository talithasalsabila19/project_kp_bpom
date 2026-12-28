@extends('layouts.app')

@section('title', 'Arsip SPJ Selesai')
@section('breadcrumb', 'Kartu Kendali SPJ / Arsip Selesai')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <div class="flex items-start gap-3">
                <a href="{{ route('spj.index') }}"
                   title="Kembali ke Daftar SPJ"
                   aria-label="Kembali ke Daftar SPJ"
                   class="mt-0.5 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-[#004282] shadow-sm transition hover:border-[#004282] hover:bg-blue-50">
                    <i data-lucide="arrow-left" class="h-4.5 w-4.5"></i>
                </a>
                <div class="min-w-0">
                    <h1 class="text-xl font-extrabold text-slate-900">{{ $spj->dinasLuar?->nama_kegiatan }} — {{ $spj->dinasLuar?->tujuan }}</h1>
                    <p class="mt-1 text-xs text-slate-500">Kode SPJ: <span class="font-mono">{{ $spj->kode_spj }}</span> — Selesai &amp; Diserahkan ke TU</p>
                </div>
            </div>
        </div>
        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3.5 py-1.5 text-xs font-bold text-[#08A956]">
            <i data-lucide="check-circle-2" class="h-4 w-4"></i>
            {{ $spj->checklist_completed_count }} / 6 Dokumen Lengkap
        </span>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        <div class="sim-card p-6 space-y-4 lg:col-span-8">
            <h2 class="text-sm font-bold text-slate-900">Daftar 6 Dokumen Wajib SPJ</h2>
            <div class="divide-y divide-slate-100 rounded-xl border border-slate-200">
                @foreach(\App\Models\KartuKendaliSpj::CHECKLIST_FIELDS as $field => $meta)
                    <div class="flex items-center justify-between gap-3 px-4 py-3 text-xs">
                        <span class="font-semibold text-slate-800">{{ $loop->iteration }}. {{ $meta['title'] }}</span>
                        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10.5px] font-bold text-[#08A956]">
                            {{ $spj->{$field} === 'tidak_perlu' ? 'Tidak Perlu' : 'Lengkap' }}
                        </span>
                    </div>
                @endforeach
            </div>

            <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-emerald-900">Tautan Google Drive Terarsip</p>
                    <p class="text-[11px] text-emerald-800 break-all">{{ $spj->link_drive_laporan ?: '-' }}</p>
                </div>
                @if($spj->link_drive_laporan)
                    <a href="{{ $spj->link_drive_laporan }}" target="_blank" rel="noopener"
                       class="rounded-lg bg-[#08A956] px-4 py-2 text-xs font-semibold text-white hover:bg-[#068A45]">
                        Buka Folder Drive ↗
                    </a>
                @endif
            </div>
        </div>

        <div class="space-y-4 lg:col-span-4">
            <div class="sim-card p-5 space-y-2.5 text-xs">
                <h3 class="text-sm font-bold text-slate-900">Ringkasan Realisasi SPJ</h3>
                <div class="flex justify-between"><span class="text-slate-500">Estimasi Awal</span><strong>Rp{{ number_format((float)$spj->dana_diterima, 0, ',', '.') }}</strong></div>
                <div class="flex justify-between"><span class="text-slate-500">Pengeluaran Dicatat</span><strong>Rp{{ number_format((float)$spj->total_pengeluaran_riil, 0, ',', '.') }}</strong></div>
                <div class="flex justify-between border-t border-slate-100 pt-2"><span class="text-slate-500">Realisasi Final (Verifikasi)</span><strong class="text-[#08A956]">Rp{{ number_format((float)($spj->realisasi_final ?? $spj->total_pengeluaran_riil), 0, ',', '.') }}</strong></div>
                <div class="flex justify-between"><span class="text-slate-500">Diserahkan ke TU</span><strong>{{ $spj->diserahkan_tu_at?->format('d M Y') ?? '-' }}</strong></div>
            </div>

            <div class="sim-card p-5 space-y-2.5">
                <h3 class="text-sm font-bold text-slate-900">Personel yang Berangkat</h3>
                @foreach($spj->dinasLuar?->personel ?? [] as $p)
                    <div class="rounded-lg border border-slate-200 px-3 py-2 text-xs">
                        <p class="font-bold text-slate-900">{{ $p->name }} ({{ strtoupper($p->pivot->peran) }})</p>
                        <p class="text-[11px] text-slate-500">{{ $p->nip }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
