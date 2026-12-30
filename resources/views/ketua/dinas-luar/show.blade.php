@extends('layouts.ketua')

@section('title', 'Detail Dinas Luar — ' . $dinasLuar->nama_kegiatan)

@section('breadcrumb')
    <a href="{{ route('ketua.dinas-luar.index') }}" class="hover:underline">Dinas Luar</a>
    <span>/</span>
    <span class="text-white">Detail Dinas Luar — {{ $dinasLuar->nama_kegiatan }}</span>
@endsection

@section('topbar_right')
    <a href="{{ route('ketua.dinas-luar.index') }}"
       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded bg-white/15 text-white text-[12px] font-semibold hover:bg-white/25 transition-colors">
        <span class="material-symbols-outlined text-[15px]">arrow_back</span>
        <span>Kembali ke Dinas Luar</span>
    </a>
@endsection

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <section class="lg:col-span-2 bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <span class="text-[12px] font-bold tracking-wide text-[#006D35] uppercase">
                        INFORMASI KEGIATAN DINAS LUAR #DL-{{ str_pad($dinasLuar->id, 3, '0', STR_PAD_LEFT) }}
                    </span>
                    <h1 class="font-headline text-[24px] font-bold text-[#1A1C20] mt-0.5">{{ $dinasLuar->nama_kegiatan }}</h1>
                    <p class="text-[13px] text-[#424750] mt-0.5">
                        @if($dinasLuar->rencanaKerja)
                            Rencana Kerja #RK-{{ str_pad($dinasLuar->rencana_kerja_id, 2, '0', STR_PAD_LEFT) }} @endif
                        Sub-Kegiatan: {{ $dinasLuar->subKegiatan?->nama ?? '-' }}
                    </p>
                </div>
                <div class="text-right">
                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-[#C4FFCC] text-[#00210C] text-[12px] font-semibold">
                        <span class="material-symbols-outlined text-[14px]">check_circle</span>
                        <span>{{ $dinasLuar->label_status }}</span>
                    </span>
                    <p class="text-[12px] text-[#424750] mt-1">Tidak dalam antrean menunggu validasi</p>
                </div>
            </div>

            <div class="border-t border-[#C3C6D2] pt-4 flex flex-col gap-4">
                <h2 class="font-headline text-[18px] font-bold text-[#1A1C20]">Rincian Penugasan &amp; Jadwal</h2>

                @php
                    $hariCount = $dinasLuar->tanggal_berangkat && $dinasLuar->tanggal_pulang
                        ? $dinasLuar->tanggal_berangkat->diffInDays($dinasLuar->tanggal_pulang) + 1
                        : 1;
                    $personelCount = max(1, $dinasLuar->personel->count());
                @endphp

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="p-3.5 rounded-lg bg-[#F5F7FA] border border-[#C3C6D2]/60">
                        <span class="text-[12px] text-[#424750]">Tanggal Pelaksanaan</span>
                        <p class="text-[15px] font-semibold text-[#1A1C20] mt-0.5 tabular-nums">
                            {{ $dinasLuar->tanggal_berangkat->format('d') }}–{{ $dinasLuar->tanggal_pulang->translatedFormat('d F Y') }} ({{ $hariCount }} Hari)
                        </p>
                    </div>
                    <div class="p-3.5 rounded-lg bg-[#F5F7FA] border border-[#C3C6D2]/60">
                        <span class="text-[12px] text-[#424750]">Kabupaten / Kota Tujuan</span>
                        <p class="text-[15px] font-semibold text-[#1A1C20] mt-0.5">{{ $dinasLuar->tujuan }}</p>
                    </div>
                    <div class="p-3.5 rounded-lg bg-[#F5F7FA] border border-[#C3C6D2]/60">
                        <span class="text-[12px] text-[#424750]">Surat Tugas &amp; SPPD</span>
                        <p class="font-mono text-[14px] font-semibold text-[#006D35] mt-0.5">
                            {{ $dinasLuar->nomor_surat_tugas ?: 'Menunggu Nomor ST' }}
                        </p>
                    </div>
                    <div class="p-3.5 rounded-lg bg-[#D5E3FF]/45 border border-[#004282]/20">
                        <span class="text-[12px] text-[#424750]">Estimasi Anggaran Terikat</span>
                        <p class="font-mono text-[14px] font-semibold text-[#004282] mt-0.5 tabular-nums">
                            Rp{{ number_format((float) $dinasLuar->estimasi_biaya, 0, ',', '.') }} ({{ $personelCount }} Orang)
                        </p>
                    </div>
                </div>

                <div>
                    <span class="text-[13px] font-semibold text-[#1A1C20]">Personel yang Berangkat</span>
                    <div class="mt-2 grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        @foreach($dinasLuar->personel as $p)
                            @php $isPic = $p->id === $dinasLuar->pic_user_id || $p->pivot?->peran === 'pic'; @endphp
                            <div class="p-3 rounded-lg bg-[#C4FFCC]/45 border border-[#006D35]/30 flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[#006D35] text-[18px]">person</span>
                                <div class="min-w-0">
                                    <p class="text-[13px] font-bold text-[#1A1C20] truncate">{{ $p->name }}</p>
                                    <p class="text-[11px] font-semibold text-[#006D35]">{{ $isPic ? 'PIC Kegiatan' : 'Anggota Tim' }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div>
                    <span class="text-[13px] font-semibold text-[#1A1C20]">Catatan &amp; Dasar Penugasan</span>
                    <div class="mt-2 p-4 rounded-lg bg-[#F5F7FA] border border-[#C3C6D2]/60 text-[14px] text-[#1A1C20] leading-relaxed">
                        {{ $dinasLuar->dasar_penugasan ?: 'Tidak ada catatan penugasan tambahan.' }}
                    </div>
                </div>
            </div>
        </section>

        {{-- Right 1/3: Status & Tindak Lanjut --}}
        <aside class="bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-4">
            <h2 class="font-headline text-[18px] font-bold text-[#1A1C20]">Status &amp; Tindak Lanjut</h2>

            <div class="p-4 rounded-lg bg-[#C4FFCC]/45 border border-[#006D35]/30">
                <span class="text-[12px] font-semibold text-[#006D35]">Status Validasi Pimpinan</span>
                <p class="text-[16px] font-bold text-[#00210C] mt-0.5">Disetujui Ketua Tim</p>
                <p class="text-[12px] text-[#424750] mt-1">Jadwal sudah tervalidasi dan siap dilaksanakan.</p>
            </div>

            @if($dinasLuar->kartuKendaliSpj)
                @php
                    $spj = $dinasLuar->kartuKendaliSpj;
                    $doneCount = $spj->checklist_completed_count;
                    $pct = (int) round(($doneCount / 6) * 100);
                @endphp
                <div class="p-4 rounded-lg bg-[#F5F7FA] border border-[#C3C6D2]/60 flex flex-col gap-2">
                    <div class="flex items-center justify-between text-[13px]">
                        <span class="text-[#424750]">Kelengkapan SPJ</span>
                        <span class="font-mono font-bold text-[#004282]">{{ $doneCount }}/6 ({{ $pct }}%)</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-white overflow-hidden">
                        <div class="bg-[#08A956] h-2 rounded-full" style="width: {{ $pct }}%;"></div>
                    </div>
                </div>

                <a href="{{ route('ketua.spj.show', $spj) }}"
                   class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-[#004282] text-white text-xs font-semibold shadow-sm hover:bg-[#003163]">
                    <span class="material-symbols-outlined text-[17px]">fact_check</span>
                    <span>Buka Kartu Kendali SPJ</span>
                </a>

                @if($spj->link_drive_laporan)
                    <a href="{{ $spj->link_drive_laporan }}" target="_blank" rel="noopener"
                       class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        <span class="material-symbols-outlined text-[17px]">folder_open</span>
                        <span>Lihat Folder Google Drive</span>
                    </a>
                @endif
            @endif
        </aside>
    </div>
@endsection
