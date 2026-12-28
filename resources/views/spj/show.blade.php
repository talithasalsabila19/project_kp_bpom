@extends('layouts.app')

@section('title', 'Kelengkapan SPJ — ' . ($spj->dinasLuar?->tujuan ?? ''))
@section('breadcrumb', 'Kartu Kendali SPJ / Kelengkapan')

@section('content')
@php
    $selisih = (float) $spj->dana_diterima - (float) $spj->total_pengeluaran_riil;
    $editable = auth()->user()->can('update', $spj);
@endphp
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
                    <h1 class="text-xl font-extrabold text-slate-900">Kelengkapan SPJ &amp; Bukti Pengeluaran</h1>
                    <p class="mt-1 text-xs text-slate-500">{{ $spj->dinasLuar?->nama_kegiatan }} — {{ $spj->dinasLuar?->tujuan }} (<span class="font-mono">{{ $spj->kode_spj }}</span>)</p>
                </div>
            </div>
        </div>
        @if($spj->link_drive_laporan)
            <a href="{{ $spj->link_drive_laporan }}" target="_blank" rel="noopener"
               class="inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-[#004282] px-4 py-2 text-xs font-semibold text-white hover:bg-[#003163]">
                <i data-lucide="external-link" class="h-3.5 w-3.5"></i>
                <span>Buka Drive Arsip Kantor</span>
            </a>
        @endif
    </div>

    {{-- Overdue / Warning Banner (Matching Prototype) --}}
    @if($spj->level_keterlambatan === 'overdue')
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-xs text-red-800 flex items-start gap-3">
            <i data-lucide="alert-octagon" class="mt-0.5 h-5 w-5 shrink-0 text-red-600"></i>
            <div>
                <p class="font-bold text-red-900">Peringatan Overdue: Melewati 5 Hari Kerja Sebelum Diserahkan ke TU</p>
                <p class="mt-0.5">Telah berjalan <strong>{{ $spj->hari_kerja_sejak_pulang }} hari kerja</strong> sejak kepulangan ({{ $spj->dinasLuar?->tanggal_pulang?->format('d M Y') }}). Tenggat SPJ: <strong>{{ $spj->tenggat_spj->format('d M Y') }}</strong>. Segera lengkapi berkas!</p>
            </div>
        </div>
    @elseif($spj->level_keterlambatan === 'peringatan')
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900 flex items-start gap-3">
            <i data-lucide="clock" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600"></i>
            <div>
                <p class="font-bold">Status H+{{ $spj->hari_kerja_sejak_pulang }} Hari Kerja — Segera Lengkapi Sebelum Overdue</p>
                <p class="mt-0.5">Tenggat penyerahan ke TU adalah <strong>{{ $spj->tenggat_spj->format('d M Y') }}</strong> (maksimal 5 hari kerja setelah kepulangan).</p>
            </div>
        </div>
    @endif

    {{-- Catatan Revisi dari Admin Keuangan --}}
    @if($spj->status === 'revisi_berkas' && $spj->catatan_revisi)
        <div class="rounded-xl border border-red-300 bg-white p-4 shadow-sm">
            <div class="flex items-start gap-3">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-red-100 text-red-600">
                    <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                </span>
                <div class="text-xs">
                    <p class="font-bold text-red-700">Catatan Revisi Berkas dari Pemeriksa (Admin Keuangan)</p>
                    <p class="mt-1 text-slate-800">{{ $spj->catatan_revisi }}</p>
                    @if($spj->tanggal_revisi)
                        <p class="mt-1 text-[11px] text-slate-400">Tanggal revisi: {{ $spj->tanggal_revisi->translatedFormat('d F Y, H:i') }}</p>
                    @endif
                    @if(!empty($spj->dokumen_revisi))
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach($spj->dokumen_revisi as $dk)
                                <span class="rounded-full bg-red-50 border border-red-200 px-2 py-0.5 text-[10.5px] font-semibold text-red-700">
                                    {{ \App\Models\KartuKendaliSpj::CHECKLIST_FIELDS[$dk]['title'] ?? $dk }}
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        {{-- Main SPJ Card --}}
        <div class="space-y-5 lg:col-span-8">
            <form method="POST" action="{{ route('spj.update', $spj) }}" class="sim-card divide-y divide-slate-100">
                @csrf
                @method('PUT')

                <div class="p-5 sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h2 class="text-base font-extrabold text-slate-900">{{ $spj->dinasLuar?->nama_kegiatan }} — {{ $spj->dinasLuar?->tujuan }}</h2>
                            <p class="mt-0.5 text-xs text-slate-500">
                                Pulang: {{ $spj->dinasLuar?->tanggal_pulang?->format('d M Y') }} — PIC: {{ $spj->pic?->name }}
                            </p>
                        </div>
                        <span class="rounded-full border px-3 py-1 text-xs font-semibold {{ $spj->badge_status_classes }}">{{ $spj->label_status }}</span>
                    </div>

                    <div class="mt-4">
                        <div class="mb-1 flex items-center justify-between text-xs">
                            <span class="font-semibold text-slate-600">Progress 6 Dokumen Wajib</span>
                            <span class="font-bold text-[#004282]">{{ $spj->checklist_completed_count }} / 6 ({{ $spj->checklist_percent }}%)</span>
                        </div>
                        <div class="h-2.5 overflow-hidden rounded-full bg-slate-200">
                            <div class="h-full rounded-full transition-all {{ $spj->checklist_completed_count === 6 ? 'bg-[#08A956]' : 'bg-[#004282]' }}"
                                 style="width: {{ $spj->checklist_percent }}%"></div>
                        </div>
                    </div>

                    <div class="mt-5 space-y-2.5">
                        @foreach(\App\Models\KartuKendaliSpj::CHECKLIST_FIELDS as $field => $meta)
                            @php
                                $val = old($field, $spj->{$field});
                                $isDone = $val === 'lengkap' || ($field === 'chk_penginapan' && $val === 'tidak_perlu');
                                $isRevisionTarget = in_array($field, $spj->dokumen_revisi ?? [], true);
                            @endphp
                            <div x-data="{ status: @js($val ?? 'belum_lengkap'), allowNa: @js(!empty($meta['allow_na'])) }"
                                 class="flex items-start gap-3 rounded-xl border p-3.5 {{ $isRevisionTarget ? 'border-red-300 bg-red-50/40' : ($isDone ? 'border-emerald-200 bg-emerald-50/40' : 'border-slate-200 bg-white') }}">
                                <input type="hidden" name="{{ $field }}" x-bind:value="status">
                                <button type="button"
                                        @disabled(!$editable)
                                        @click="status = allowNa ? (status === 'belum_lengkap' ? 'lengkap' : (status === 'lengkap' ? 'tidak_perlu' : 'belum_lengkap')) : (status === 'lengkap' ? 'belum_lengkap' : 'lengkap')"
                                        x-bind:class="{
                                            'border-[#08A956] bg-[#08A956] text-white': status === 'lengkap',
                                            'border-slate-300 bg-slate-100 text-slate-500': status === 'belum_lengkap',
                                            'border-[#004282] bg-blue-50 text-[#004282]': status === 'tidak_perlu'
                                        }"
                                        class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2 text-xs font-bold transition disabled:cursor-not-allowed disabled:opacity-60"
                                        x-bind:title="status === 'lengkap' ? 'Lengkap — klik untuk mengubah' : (status === 'tidak_perlu' ? 'Tidak Perlu — klik untuk mengubah' : 'Belum Lengkap — klik untuk melengkapi')"
                                        x-bind:aria-label="status">
                                    <span x-show="status === 'lengkap'">✓</span>
                                    <span x-show="status === 'tidak_perlu'">—</span>
                                </button>
                                <div>
                                    <p class="text-xs font-bold text-slate-900">
                                        {{ $loop->iteration }}. {{ $meta['title'] }}
                                        @if($isRevisionTarget)
                                            <span class="ml-1 rounded bg-red-100 px-1.5 py-0.5 text-[10px] font-bold text-red-700">Perlu Revisi</span>
                                        @endif
                                    </p>
                                    <p class="text-[11px] text-slate-500">{{ $meta['desc'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Link Google Drive Section --}}
                <div class="p-5 sm:p-6 space-y-3">
                    <label class="block text-xs font-bold text-slate-900">Link Google Drive Laporan dan Dokumentasi</label>
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <input type="url" name="link_drive_laporan" value="{{ old('link_drive_laporan', $spj->link_drive_laporan) }}"
                               @disabled(!$editable)
                               placeholder="https://drive.google.com/drive/folders/..."
                               class="flex-1 rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-[#004282]">
                        @if($spj->link_drive_laporan)
                            <a href="{{ $spj->link_drive_laporan }}" target="_blank" rel="noopener"
                               class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2 text-xs font-semibold text-[#08A956] hover:bg-emerald-100">
                                <i data-lucide="external-link" class="h-3.5 w-3.5"></i>
                                Buka Google Drive
                            </a>
                        @endif
                    </div>
                    <p class="text-[11px] text-slate-400">Masukkan URL folder Google Drive tim. Jangan mengunggah file foto, video, atau PDF besar ke server lokal.</p>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Catatan Tambahan Staf</label>
                        <textarea name="catatan_staff" rows="2" @disabled(!$editable) placeholder="Keterangan kelengkapan berkas atau kendala..."
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">{{ old('catatan_staff', $spj->catatan_staff) }}</textarea>
                    </div>
                </div>

                @if($editable)
                    <div class="flex flex-wrap items-center justify-end gap-2.5 bg-slate-50 px-5 py-4 sm:px-6 rounded-b-xl">
                        <button type="submit" name="action" value="save"
                                class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                            Simpan Link &amp; Checklist
                        </button>
                        <button type="submit" name="action" value="submit"
                                class="rounded-xl bg-[#004282] px-5 py-2 text-xs font-semibold text-white hover:bg-[#003163]">
                            Kirim untuk Verifikasi Admin Keuangan
                        </button>
                    </div>
                @endif
            </form>

            {{-- Input Realisasi Pengeluaran & Selisih --}}
            <div class="sim-card p-5 sm:p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Input Pengeluaran Riil (Pencatatan Staf)</h3>
                        <p class="text-xs text-slate-500">Nominal realisasi akhir yang terverifikasi tetap menjadi kewenangan Admin Keuangan.</p>
                    </div>
                    <span class="rounded-full bg-sky-50 border border-sky-200 px-2.5 py-0.5 text-[11px] font-semibold text-[#004282]">
                        Estimasi Awal: Rp{{ number_format((float)$spj->dana_diterima, 0, ',', '.') }}
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="rounded-xl border border-slate-200 bg-[#F5F7FA] p-3.5">
                        <p class="text-[10.5px] font-semibold uppercase text-slate-400">Dana Diterima / Estimasi</p>
                        <p class="mt-1 text-base font-extrabold text-slate-900">Rp{{ number_format((float)$spj->dana_diterima, 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-xl border border-sky-200 bg-sky-50/70 p-3.5">
                        <p class="text-[10.5px] font-semibold uppercase text-[#004282]">Total Pengeluaran Dicatat</p>
                        <p class="mt-1 text-base font-extrabold text-[#004282]">Rp{{ number_format((float)$spj->total_pengeluaran_riil, 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-xl border {{ $selisih >= 0 ? 'border-emerald-200 bg-emerald-50/70' : 'border-red-200 bg-red-50/70' }} p-3.5">
                        <p class="text-[10.5px] font-semibold uppercase text-slate-500">Selisih Sementara</p>
                        <p class="mt-1 text-base font-extrabold {{ $selisih >= 0 ? 'text-[#08A956]' : 'text-red-600' }}">
                            {{ $selisih >= 0 ? '+' : '-' }}Rp{{ number_format(abs($selisih), 0, ',', '.') }}
                        </p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[600px] text-left text-xs">
                        <thead class="border-b border-slate-200 bg-slate-50 text-[10.5px] font-bold uppercase text-slate-500">
                            <tr>
                                <th class="px-3 py-2">Jenis Pengeluaran</th>
                                <th class="px-3 py-2">Tanggal</th>
                                <th class="px-3 py-2 text-right">Nominal</th>
                                <th class="px-3 py-2">Nota Drive</th>
                                <th class="px-3 py-2 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($spj->pengeluaran as $pg)
                                <tr>
                                    <td class="px-3 py-2.5">
                                        <p class="font-semibold text-slate-900">{{ $pg->jenis_pengeluaran }}</p>
                                        @if($pg->keterangan)<p class="text-[11px] text-slate-500">{{ $pg->keterangan }}</p>@endif
                                    </td>
                                    <td class="px-3 py-2.5 text-slate-600 whitespace-nowrap">{{ $pg->tanggal->format('d M Y') }}</td>
                                    <td class="px-3 py-2.5 text-right font-bold text-slate-900 whitespace-nowrap">Rp{{ number_format((float)$pg->nominal, 0, ',', '.') }}</td>
                                    <td class="px-3 py-2.5">
                                        @if($pg->link_bukti)
                                            <a href="{{ $pg->link_bukti }}" target="_blank" class="font-semibold text-[#08A956] hover:underline">Buka Nota ↗</a>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5 text-right">
                                        @if($editable)
                                            <form method="POST" action="{{ route('spj.pengeluaran.destroy', [$spj, $pg]) }}">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:underline font-semibold">Hapus</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-3 py-6 text-center text-slate-400">Belum ada rincian pengeluaran riil tercatat.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($editable)
                    <form method="POST" action="{{ route('spj.pengeluaran.store', $spj) }}" class="grid grid-cols-1 gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:grid-cols-2 lg:grid-cols-5">
                        @csrf
                        <input type="text" name="jenis_pengeluaran" required placeholder="Jenis pengeluaran" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs lg:col-span-2">
                        <input type="number" name="nominal" required min="1" step="500" placeholder="Nominal (Rp)" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                        <input type="date" name="tanggal" required value="{{ $spj->dinasLuar?->tanggal_pulang?->toDateString() ?? now()->toDateString() }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                        <input type="url" name="link_bukti" placeholder="Tautan Drive nota" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                        <input type="text" name="keterangan" placeholder="Keterangan singkat (opsional)" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs sm:col-span-2 lg:col-span-4">
                        <button type="submit" class="rounded-lg bg-[#08A956] px-3 py-2 text-xs font-semibold text-white hover:bg-[#068A45]">+ Tambah</button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Right Sidebar: Daftar SPJ Saya (Matching Prototype) --}}
        <div class="space-y-4 lg:col-span-4">
            <div class="sim-card p-5">
                <h3 class="text-sm font-bold text-slate-900">Daftar SPJ Saya</h3>
                <div class="mt-3 space-y-2.5">
                    @foreach($list as $item)
                        <a href="{{ route('spj.show', $item) }}"
                           class="block rounded-xl border p-3 transition {{ $item->id === $spj->id ? 'border-[#004282] bg-blue-50/50' : 'border-slate-200 hover:bg-slate-50' }}">
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-xs font-bold text-slate-900 line-clamp-1">{{ $item->dinasLuar?->nama_kegiatan }} {{ $item->dinasLuar?->tujuan }}</p>
                                <span class="shrink-0 text-[10.5px] font-bold text-[#004282]">{{ $item->checklist_completed_count }}/6</span>
                            </div>
                            <p class="mt-0.5 text-[11px] text-slate-500">Tenggat: {{ $item->tenggat_spj->format('d M Y') }}</p>
                            <span class="mt-1.5 inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold {{ $item->badge_status_classes }}">{{ $item->label_status }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
