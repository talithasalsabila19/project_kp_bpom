@extends('layouts.app')

@section('title', 'Detail Dinas Luar')
@section('breadcrumb', 'Dinas Luar / Detail')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-start gap-3">
            <a href="{{ route('dinas-luar.jadwal-saya') }}" title="Kembali" aria-label="Kembali"
               class="mt-0.5 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-[#004282] shadow-sm transition hover:border-[#004282] hover:bg-blue-50">
                <i data-lucide="arrow-left" class="h-4.5 w-4.5"></i>
            </a>
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">{{ $dinasLuar->nama_kegiatan }} — {{ $dinasLuar->tujuan }}</h1>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('dinas-luar.persiapan', $dinasLuar) }}" class="rounded-xl bg-[#08A956] px-4 py-2 text-xs font-semibold text-white hover:bg-[#068A45]">
                Checklist Persiapan
            </a>
            @if($dinasLuar->kartuKendaliSpj)
                <a href="{{ route('spj.show', $dinasLuar->kartuKendaliSpj) }}" class="rounded-xl bg-[#004282] px-4 py-2 text-xs font-semibold text-white hover:bg-[#003163]">
                    Buka Kartu Kendali SPJ
                </a>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        <div class="space-y-5 lg:col-span-8">
            <div class="sim-card p-6 space-y-4">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full border px-3 py-1 text-xs font-semibold {{ $dinasLuar->badge_status_classes }}">{{ $dinasLuar->label_status }}</span>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
                        ST: {{ $dinasLuar->nomor_surat_tugas ?? 'Menunggu Nomor Surat' }}
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-4 rounded-xl bg-[#F5F7FA] p-4 sm:grid-cols-3 text-xs">
                    <div>
                        <p class="font-semibold uppercase text-slate-400">Tujuan</p>
                        <p class="mt-0.5 font-bold text-slate-900">{{ $dinasLuar->tujuan }}</p>
                    </div>
                    <div>
                        <p class="font-semibold uppercase text-slate-400">Tanggal Perjalanan</p>
                        <p class="mt-0.5 font-bold text-slate-900">{{ $dinasLuar->tanggal_berangkat->format('d M Y') }} – {{ $dinasLuar->tanggal_pulang->format('d M Y') }}</p>
                    </div>
                    <div>
                        <p class="font-semibold uppercase text-slate-400">Sub-Kegiatan</p>
                        <p class="mt-0.5 font-bold text-slate-900">{{ $dinasLuar->subKegiatan?->nama }}</p>
                    </div>
                </div>

                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Dasar Penugasan</h3>
                    <p class="mt-1 text-sm text-slate-700">{{ $dinasLuar->dasar_penugasan ?: '-' }}</p>
                </div>

                <div class="border-t border-slate-100 pt-4">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Rincian Estimasi Biaya</h3>
                    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4 text-xs">
                        <div class="rounded-lg border border-slate-200 p-3">
                            <p class="text-slate-500">Transportasi</p>
                            <p class="mt-1 font-bold text-slate-900">Rp{{ number_format((float)$dinasLuar->biaya_transportasi, 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-lg border border-slate-200 p-3">
                            <p class="text-slate-500">Uang Harian</p>
                            <p class="mt-1 font-bold text-slate-900">Rp{{ number_format((float)$dinasLuar->biaya_uang_harian, 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-lg border border-slate-200 p-3">
                            <p class="text-slate-500">Penginapan</p>
                            <p class="mt-1 font-bold text-slate-900">Rp{{ number_format((float)$dinasLuar->biaya_penginapan, 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-lg border border-slate-200 p-3">
                            <p class="text-slate-500">Biaya Lainnya</p>
                            <p class="mt-1 font-bold text-slate-900">Rp{{ number_format((float)$dinasLuar->biaya_lainnya, 0, ',', '.') }}</p>
                        </div>
                    </div>
                    <p class="mt-3 text-right text-sm font-extrabold text-[#004282]">
                        Total Estimasi: Rp{{ number_format((float)$dinasLuar->estimasi_biaya, 0, ',', '.') }}
                    </p>
                </div>
            </div>

            {{-- Update Nomor ST & Link Dokumen Resmi --}}
            @if(auth()->user()->can('update', $dinasLuar))
                <form method="POST" action="{{ route('dinas-luar.nomor-st.update', $dinasLuar) }}" class="sim-card p-6 space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Input Nomor Surat Tugas &amp; Tautan Resmi</h3>
                        <p class="text-xs text-slate-500">Input nomor setelah resmi diterbitkan oleh bagian persuratan/kearsipan.</p>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Nomor Surat Tugas <span class="text-red-500">*</span></label>
                            <input type="text" name="nomor_surat_tugas" value="{{ old('nomor_surat_tugas', $dinasLuar->nomor_surat_tugas) }}" required
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Link Surat Tugas</label>
                            <input type="url" name="link_surat_tugas" value="{{ old('link_surat_tugas', $dinasLuar->link_surat_tugas) }}" placeholder="https://drive.google.com/..."
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Link SPPD</label>
                            <input type="url" name="link_sppd" value="{{ old('link_sppd', $dinasLuar->link_sppd) }}" placeholder="https://drive.google.com/..."
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                        </div>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="rounded-lg bg-[#004282] px-4 py-2 text-xs font-semibold text-white hover:bg-[#003163]">
                            Simpan Nomor ST
                        </button>
                    </div>
                </form>
            @endif
        </div>

        <div class="space-y-4 lg:col-span-4">
            <div class="sim-card p-5">
                <h3 class="text-sm font-bold text-slate-900">Personel yang Berangkat</h3>
                <div class="mt-3 space-y-2.5">
                    @foreach($dinasLuar->personel as $p)
                        <div class="flex items-center justify-between rounded-xl border border-slate-200 p-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#004282]/10 text-[11px] font-bold text-[#004282]">
                                    {{ $p->initials }}
                                </div>
                                <div class="min-w-0">
                                    <p class="truncate text-xs font-bold text-slate-900">{{ $p->name }}</p>
                                    <p class="truncate text-[10.5px] text-slate-500">{{ $p->nip }}</p>
                                </div>
                            </div>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $p->pivot->peran === 'pic' ? 'bg-[#004282] text-white' : 'bg-slate-100 text-slate-700' }}">
                                {{ strtoupper($p->pivot->peran) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="sim-card p-5 space-y-2.5">
                <h3 class="text-sm font-bold text-slate-900">Status Dokumen Resmi</h3>
                <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2 text-xs">
                    <span class="font-medium text-slate-700">Surat Tugas</span>
                    @if($dinasLuar->link_surat_tugas)
                        <a href="{{ $dinasLuar->link_surat_tugas }}" target="_blank" class="font-bold text-[#08A956] hover:underline">Buka Tautan ↗</a>
                    @else
                        <span class="font-semibold {{ $dinasLuar->status_surat_tugas === 'terbit' ? 'text-[#08A956]' : 'text-amber-600' }}">{{ ucfirst(str_replace('_', ' ', $dinasLuar->status_surat_tugas)) }}</span>
                    @endif
                </div>
                <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2 text-xs">
                    <span class="font-medium text-slate-700">SPPD</span>
                    @if($dinasLuar->link_sppd)
                        <a href="{{ $dinasLuar->link_sppd }}" target="_blank" class="font-bold text-[#08A956] hover:underline">Buka Tautan ↗</a>
                    @else
                        <span class="font-semibold {{ $dinasLuar->status_sppd === 'terbit' ? 'text-[#08A956]' : 'text-amber-600' }}">{{ ucfirst(str_replace('_', ' ', $dinasLuar->status_sppd)) }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
