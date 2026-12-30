@extends('layouts.ketua')

@section('title', 'Kartu Kendali SPJ & Kelengkapan Dokumen')

@section('breadcrumb')
    <span>Ruang Kerja Ketua Tim</span>
    <span>/</span>
    <span class="text-white">Kartu Kendali SPJ</span>
@endsection

@section('content')
    <section class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-col">
            <span class="text-[12px] font-semibold tracking-wide text-[#006D35] uppercase">KELENGKAPAN BERKAS PASCA-DINAS</span>
            <h1 class="font-headline text-[24px] font-bold text-[#1A1C20]">Kartu Kendali SPJ &amp; Kelengkapan Dokumen</h1>
            <p class="text-[14px] text-[#424750]">Periksa kelengkapan 6 dokumen SPJ staf melalui Google Drive, atau kirim SPJ untuk sub-kegiatan yang Anda ikuti.</p>
        </div>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('ketua.rekap.export.excel') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">
                <span class="material-symbols-outlined text-[16px]">download</span>
                <span>Unduh Rekap SPJ</span>
            </a>
        </div>
    </section>

    {{-- Daftar SPJ Diajukan (Staf & Ketua Tim) --}}
    <section class="bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <span class="text-[11px] font-bold tracking-wide text-[#004282] uppercase">MONITORING KELENGKAPAN DOKUMEN TIM INFOKOM</span>
                <h2 class="font-headline text-[18px] font-bold text-[#1A1C20]">Daftar SPJ Diajukan (Staf &amp; Ketua Tim)</h2>
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach([
                    'semua' => "Semua ({$counts['semua']})",
                    'lengkap' => "Dokumen Lengkap 6/6 ({$counts['lengkap']})",
                    'menunggu' => "Menunggu Kelengkapan ({$counts['menunggu']})",
                    'overdue' => "Overdue >5 Hari ({$counts['overdue']})",
                ] as $key => $label)
                    <a href="{{ route('ketua.spj.index', ['filter' => $key]) }}"
                       class="px-3 py-1.5 rounded-full text-[12px] font-semibold transition-colors {{ $filter === $key ? 'bg-[#004282] text-white' : 'bg-[#F5F7FA] text-[#424750] hover:bg-[#E2E2E8]' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="overflow-x-auto border border-[#C3C6D2] rounded-lg">
            <table class="w-full text-left border-collapse">
                <thead class="bg-[#F5F7FA] border-b border-[#C3C6D2]">
                    <tr>
                        <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Kegiatan &amp; PIC</th>
                        <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Sub-Kegiatan</th>
                        <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Tgl Pulang</th>
                        <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Kelengkapan Dokumen</th>
                        <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Status Dokumen</th>
                        <th class="px-4 py-3 text-[12px] font-semibold text-[#424750] text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#C3C6D2]">
                    @forelse($list as $item)
                        @php
                            $done = $item->checklist_completed_count;
                            $pct = (int) round(($done / 6) * 100);
                            $isOverdue = $item->status !== 'selesai_tu' && $item->tenggat_spj && $item->tenggat_spj->lt($today);
                            $isSelected = $activeSpj && $activeSpj->id === $item->id;
                            $barColor = $done >= 6 ? 'bg-[#08A956]' : ($isOverdue ? 'bg-[#BA1A1A]' : 'bg-[#904D00]');
                            $statusPill = match (true) {
                                $item->status === 'selesai_tu' => ['bg-[#C4FFCC] text-[#00210C]', 'Selesai Serah TU'],
                                $item->status === 'menunggu_verifikasi' => ['bg-[#C4FFCC] text-[#00210C]', 'Lengkap Diteruskan ke Admin'],
                                $isOverdue => ['bg-[#FFDAD6] text-[#410002]', 'Overdue (>5 Hari)'],
                                default => ['bg-[#FFDCC3] text-[#2F1500]', 'Menunggu Kelengkapan'],
                            };
                        @endphp
                        <tr class="hover:bg-[#F5F7FA]/50 {{ $isSelected ? 'bg-[#D5E3FF]/25' : '' }}">
                            <td class="px-4 py-3.5">
                                <a href="{{ route('ketua.spj.index', ['filter' => $filter, 'selected' => $item->id]) }}"
                                   class="text-[14px] font-bold text-[#1A1C20] hover:text-[#004282]">
                                    {{ $item->dinasLuar?->nama_kegiatan ?? $item->kode_spj }}
                                </a>
                                <div class="text-[12px] mt-0.5 {{ $item->link_drive_laporan ? 'text-[#006D35]' : 'text-[#424750]' }}">
                                    PIC: {{ $item->pic?->name ?? '-' }} {{ $item->link_drive_laporan ? 'Drive: Sudah Ditautkan' : 'Drive: Belum Lengkap' }}
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-[13px] text-[#424750]">{{ $item->dinasLuar?->subKegiatan?->nama ?? '-' }}</td>
                            <td class="px-4 py-3.5 font-mono text-[13px] tabular-nums {{ $isOverdue ? 'text-[#BA1A1A] font-semibold' : 'text-[#1A1C20]' }}">
                                {{ $item->dinasLuar?->tanggal_pulang?->translatedFormat('d M Y') ?? '-' }}
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-2">
                                    <div class="w-16 h-2 rounded-full bg-[#E2E2E8] overflow-hidden">
                                        <div class="{{ $barColor }} h-2 rounded-full" style="width: {{ $pct }}%;"></div>
                                    </div>
                                    <span class="font-mono text-[12px] font-semibold {{ $isOverdue ? 'text-[#BA1A1A]' : 'text-[#1A1C20]' }}">{{ $done }}/6 ({{ $pct }}%)</span>
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $statusPill[0] }}">
                                    {{ $statusPill[1] }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <a href="{{ route('ketua.spj.show', $item) }}"
                                   class="inline-flex items-center px-3 py-1.5 rounded-lg text-[12px] font-semibold {{ $isSelected ? 'bg-[#004282] text-white' : 'border border-[#C3C6D2] bg-white text-[#1A1C20] hover:bg-[#F5F7FA]' }}">
                                    {{ $isSelected ? 'Periksa Berkas' : "Lihat Berkas {$done}/6" }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-[13px] text-[#424750]">
                                Tidak ada data SPJ pada filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Panel Pemeriksaan Berkas Aktif --}}
    @if($activeSpj)
        @php
            $doneActive = $activeSpj->checklist_completed_count;
            $pctActive = (int) round(($doneActive / 6) * 100);
        @endphp
        <section class="bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <span class="text-[11px] font-bold tracking-wide text-[#004282] uppercase">PEMERIKSAAN BERKAS STAF KELENGKAPAN DOKUMEN</span>
                    <h2 class="font-headline text-[20px] font-bold text-[#1A1C20] mt-0.5">{{ $activeSpj->dinasLuar?->nama_kegiatan }}</h2>
                    <p class="text-[13px] text-[#424750]">
                        Tanggal Pulang: {{ $activeSpj->dinasLuar?->tanggal_pulang?->translatedFormat('d F Y') }} PIC: {{ $activeSpj->pic?->name }} {{ $activeSpj->dinasLuar?->subKegiatan?->nama }}
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="px-3 py-1 rounded-full bg-[#FFDCC3] text-[#2F1500] text-[12px] font-semibold">{{ $activeSpj->label_status }}</span>
                    @if($activeSpj->link_drive_laporan)
                        <a href="{{ $activeSpj->link_drive_laporan }}" target="_blank" rel="noopener"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#C3C6D2] text-[12px] font-semibold text-[#1A1C20] hover:bg-[#F5F7FA]">
                            <span class="material-symbols-outlined text-[15px]">folder_open</span>
                            <span>Buka Folder Drive</span>
                        </a>
                    @endif
                </div>
            </div>

            <div class="p-4 rounded-xl bg-[#F5F7FA] flex flex-col gap-2">
                <div class="flex items-center justify-between text-[13px]">
                    <span class="font-semibold text-[#1A1C20]">Progres Kelengkapan 6 Dokumen Standar</span>
                    <span class="font-mono font-bold text-[#004282]">{{ $doneActive }} dari 6 dokumen ({{ $pctActive }}%)</span>
                </div>
                <div class="w-full h-2.5 rounded-full bg-white overflow-hidden">
                    <div class="bg-[#004282] h-2.5 rounded-full" style="width: {{ $pctActive }}%;"></div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach(\App\Models\KartuKendaliSpj::CHECKLIST_FIELDS as $field => $meta)
                    @php
                        $val = $activeSpj->$field;
                        $isDone = in_array($val, ['lengkap', 'tidak_perlu'], true);
                    @endphp
                    <div class="p-3.5 rounded-lg border flex items-center justify-between gap-2 {{ $isDone ? 'border-[#006D35]/40 bg-[#C4FFCC]/25' : 'border-[#C3C6D2] bg-white' }}">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="material-symbols-outlined text-[18px] {{ $isDone ? 'text-[#006D35]' : 'text-[#737781]' }}">
                                {{ $isDone ? 'check_circle' : 'radio_button_unchecked' }}
                            </span>
                            <span class="text-[13px] font-semibold text-[#1A1C20] truncate">{{ $meta['title'] }}</span>
                        </div>
                        <span class="text-[12px] font-semibold shrink-0 {{ $isDone ? 'text-[#006D35]' : 'text-[#424750]' }}">
                            {{ $val === 'lengkap' ? 'Lengkap' : ($val === 'tidak_perlu' ? 'Opsional' : 'Belum Lengkap') }}
                        </span>
                    </div>
                @endforeach
            </div>

            <form method="POST" action="{{ route('ketua.spj.drive', $activeSpj) }}" class="p-4 rounded-xl bg-[#F5F7FA] flex flex-wrap items-center gap-3">
                @csrf
                @method('PUT')
                <input type="url" name="link_drive_laporan" value="{{ old('link_drive_laporan', $activeSpj->link_drive_laporan) }}"
                       placeholder="https://drive.google.com/drive/folders/..."
                       class="flex-1 min-w-[240px] rounded-lg border border-[#C3C6D2] bg-white px-3.5 py-2 text-[13px] font-mono">
                <button type="submit" class="px-4 py-2 rounded-lg border border-[#C3C6D2] bg-white text-[13px] font-semibold text-[#1A1C20] hover:bg-[#E2E2E8]">
                    Simpan Tautan
                </button>
                <a href="{{ route('ketua.spj.show', $activeSpj) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#08A956] text-white text-xs font-semibold shadow-sm hover:bg-[#068A45]">
                    <span class="material-symbols-outlined text-[16px]">fact_check</span>
                    <span>Periksa &amp; Verifikasi Lengkap</span>
                </a>
            </form>
        </section>
    @endif
@endsection
