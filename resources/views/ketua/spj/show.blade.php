@extends('layouts.ketua')

@section('title', 'Periksa Berkas SPJ — ' . ($spj->dinasLuar?->nama_kegiatan ?? $spj->kode_spj))

@section('breadcrumb')
    <a href="{{ route('ketua.dashboard') }}" class="hover:underline">Dashboard</a>
    <span>/</span>
    <a href="{{ route('ketua.spj.overdue') }}" class="hover:underline">SPJ Belum Lengkap</a>
    <span>/</span>
    <span class="text-white">Periksa Berkas SPJ</span>
@endsection

@section('topbar_right')
    <a href="{{ route('ketua.spj.index') }}"
       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded bg-white/15 text-white text-[12px] font-semibold hover:bg-white/25 transition-colors">
        <span class="material-symbols-outlined text-[15px]">arrow_back</span>
        <span>Kembali ke Daftar SPJ</span>
    </a>
@endsection

@section('content')
    @php
        $doneCount = $spj->checklist_completed_count;
        $pct = (int) round(($doneCount / 6) * 100);
    @endphp

    <section class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <span class="text-[12px] font-bold tracking-wide {{ $isOverdue ? 'text-[#BA1A1A]' : 'text-[#004282]' }} uppercase">
                PEMERIKSAAN BERKAS SPJ {{ $spj->kode_spj }} {{ $isOverdue ? ' TERLAMBAT (>5 HARI)' : '' }}
            </span>
            <h1 class="font-headline text-[24px] font-bold text-[#1A1C20] mt-0.5">{{ $spj->dinasLuar?->nama_kegiatan ?? $spj->kode_spj }}</h1>
            <p class="text-[14px] text-[#424750]">
                PIC: {{ $spj->pic?->name }} ({{ $spj->pic?->kode_pegawai ?? 'STF' }}) Tanggal Pulang: {{ $spj->dinasLuar?->tanggal_pulang?->translatedFormat('d M Y') ?? '-' }} Batas Kelengkapan: {{ $spj->tenggat_spj?->translatedFormat('d M Y') ?? '-' }}
            </p>
        </div>
        <div class="text-right">
            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-[12px] font-semibold {{ $isOverdue ? 'bg-[#FFDAD6] text-[#410002]' : 'bg-[#FFDCC3] text-[#2F1500]' }}">
                {{ $isOverdue ? 'Overdue (>5 Hari Kerja)' : $spj->label_status }}
            </span>
            <p class="font-mono text-[13px] font-bold {{ $isOverdue ? 'text-[#BA1A1A]' : 'text-[#004282]' }} mt-1">
                Progres Berkas: {{ $doneCount }}/6 Dokumen ({{ $pct }}%)
            </p>
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        {{-- Left 2/3: 6 Dokumen Wajib & Folder Drive --}}
        <div class="lg:col-span-2 flex flex-col gap-6">
            <section class="bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-4">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="font-headline text-[18px] font-bold text-[#1A1C20]">Kelengkapan 6 Dokumen Wajib SPJ</h2>
                        <p class="text-[13px] text-[#424750]">Periksa kesesuaian berkas yang diunggah PIC sebelum diteruskan ke Admin Keuangan.</p>
                    </div>
                    <span class="px-3 py-1 rounded bg-[#F5F7FA] font-mono text-[12px] font-semibold text-[#1A1C20]">
                        {{ $doneCount }} / 6 Lengkap
                    </span>
                </div>

                <div class="flex flex-col gap-3">
                    @foreach(\App\Models\KartuKendaliSpj::CHECKLIST_FIELDS as $field => $meta)
                        @php
                            $val = $spj->$field;
                            $isDone = in_array($val, ['lengkap', 'tidak_perlu'], true);
                        @endphp
                        <div class="p-4 rounded-xl border border-[#C3C6D2] flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="text-[14px] font-bold text-[#1A1C20]">{{ $loop->iteration }}. {{ $meta['title'] }}</p>
                                <p class="text-[12px] text-[#424750] mt-0.5">{{ $meta['desc'] }}</p>
                            </div>
                            <span class="px-3 py-1 rounded-full text-[12px] font-semibold {{ $isDone ? 'bg-[#C4FFCC] text-[#00210C]' : 'bg-[#FFDAD6] text-[#410002]' }}">
                                {{ $val === 'lengkap' ? 'Lengkap' : ($val === 'tidak_perlu' ? 'Tidak Perlu' : 'Belum Lengkap') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="bg-white border border-[#C3C6D2] rounded-xl p-5 flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-lg bg-[#D5E3FF] text-[#004282] flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[20px]">folder_shared</span>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[14px] font-bold text-[#1A1C20]">Folder Google Drive Kegiatan</p>
                        <p class="font-mono text-[12px] text-[#424750] truncate">{{ $spj->link_drive_laporan ?: 'Belum ada tautan Drive' }}</p>
                    </div>
                </div>
                @if($spj->link_drive_laporan)
                    <a href="{{ $spj->link_drive_laporan }}" target="_blank" rel="noopener"
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        <span class="material-symbols-outlined text-[16px]">open_in_new</span>
                        <span>Buka Folder Drive</span>
                    </a>
                @endif
            </section>
        </div>

        {{-- Right 1/3: Ringkasan Anggaran & Tindakan Ketua Tim --}}
        <aside class="flex flex-col gap-5">
            <section class="bg-white border border-[#C3C6D2] rounded-xl p-5 flex flex-col gap-3">
                <h2 class="font-headline text-[18px] font-bold text-[#1A1C20]">Ringkasan Anggaran SPJ</h2>
                <div class="p-3 rounded-lg bg-[#F5F7FA] flex items-center justify-between text-[13px]">
                    <span class="text-[#424750]">Dana Terikat (Pagu)</span>
                    <span class="font-mono font-bold text-[#1A1C20] tabular-nums">Rp{{ number_format((float) $spj->dana_diterima, 0, ',', '.') }}</span>
                </div>
                <div class="p-3 rounded-lg bg-[#D5E3FF]/50 flex items-center justify-between text-[13px]">
                    <span class="text-[#001B3C]">Diajukan Sementara</span>
                    <span class="font-mono font-bold text-[#004282] tabular-nums">Rp{{ number_format((float) $spj->total_pengeluaran_riil, 0, ',', '.') }}</span>
                </div>
                <div class="p-3 rounded-lg bg-[#FFDCC3]/60 flex items-center justify-between text-[13px]">
                    <span class="text-[#2F1500]">Selisih / Sisa</span>
                    <span class="font-mono font-bold text-[#904D00] tabular-nums">Rp{{ number_format(abs($selisih), 0, ',', '.') }}</span>
                </div>
            </section>

            <section class="bg-white border border-[#C3C6D2] rounded-xl p-5 flex flex-col gap-3" x-data="{ note: '' }">
                <h2 class="font-headline text-[18px] font-bold text-[#1A1C20]">Tindakan Ketua Tim</h2>
                <div>
                    <label class="block text-[12px] font-semibold text-[#424750] mb-1">Catatan untuk PIC ({{ $spj->pic?->name }})</label>
                    <textarea x-model="note" rows="3"
                              placeholder="Mohon segera unggah kuitansi BBM, bill hotel, serta perbaiki rekapitulasi pengeluaran..."
                              class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]"></textarea>
                </div>

                <form method="POST" action="{{ route('ketua.spj.remind', $spj) }}">
                    @csrf
                    <input type="hidden" name="catatan" :value="note">
                    <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-[#08A956] text-white text-xs font-semibold shadow-sm hover:bg-[#068A45] transition-colors">
                        <span class="material-symbols-outlined text-[17px]">notifications_active</span>
                        <span>Kirim Pengingat ke {{ $spj->pic?->name }}</span>
                    </button>
                </form>

                <form method="POST" action="{{ route('ketua.spj.revisi', $spj) }}">
                    @csrf
                    <input type="hidden" name="catatan_revisi" :value="note || 'Mohon lengkapi atau perbaiki berkas SPJ.'">
                    <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg border border-[#C3C6D2] bg-white text-[#1A1C20] text-[13px] font-semibold hover:bg-[#F5F7FA] transition-colors">
                        <span class="material-symbols-outlined text-[17px]">edit_document</span>
                        <span>Minta Revisi Berkas</span>
                    </button>
                </form>

                <form method="POST" action="{{ route('ketua.spj.forward', $spj) }}">
                    @csrf
                    <button type="submit"
                            @disabled($doneCount < 6)
                            class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg text-[13px] font-semibold transition-colors {{ $doneCount >= 6 ? 'bg-[#004282] text-white hover:bg-[#003062]' : 'bg-[#E2E2E8] text-[#737781] cursor-not-allowed' }}">
                        <span class="material-symbols-outlined text-[17px]">send</span>
                        <span>Teruskan ke Admin Keuangan</span>
                    </button>
                </form>
                @if($doneCount < 6)
                    <p class="text-[11px] text-[#424750]">Tombol teruskan aktif setelah seluruh 6 dokumen wajib berstatus Lengkap.</p>
                @endif
            </section>
        </aside>
    </div>
@endsection
