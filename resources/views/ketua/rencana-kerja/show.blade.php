@extends('layouts.ketua')

@section('title', 'Detail Usulan Rencana Kerja')

@section('breadcrumb')
    <a href="{{ route('ketua.rencana-kerja.index') }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-white/15 text-white text-[12px] font-semibold hover:bg-white/25 transition-colors">
        <span class="material-symbols-outlined text-[15px]">arrow_back</span>
        <span>Kembali ke Rencana Kerja</span>
    </a>
    <span class="ml-2">Rencana Kerja</span>
    <span>/</span>
    <span class="text-white">Detail Usulan Staf</span>
@endsection

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        {{-- Left 2/3: Detail Card --}}
        <section class="lg:col-span-2 bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <span class="text-[12px] font-bold tracking-wide text-[#006D35] uppercase">DETAIL USULAN RENCANA KERJA STAF</span>
                    <h1 class="font-headline text-[24px] font-bold text-[#1A1C20] mt-0.5">{{ $rencanaKerja->nama_kegiatan }}</h1>
                    <p class="text-[13px] text-[#424750] mt-0.5">
                        Indikator PK {{ $rencanaKerja->indikatorPk?->kode ?? '-' }} Sub-Kegiatan: {{ $rencanaKerja->subKegiatan?->nama ?? '-' }}
                    </p>
                </div>
                <div class="text-right">
                    @php
                        $docBadge = match ($rencanaKerja->status_dokumen) {
                            'disetujui' => ['bg-[#C4FFCC] text-[#00210C]', 'Disetujui Ketua Tim'],
                            'revisi' => ['bg-[#FFDCC3] text-[#2F1500]', 'Perlu Revisi'],
                            'ditolak' => ['bg-[#FFDAD6] text-[#410002]', 'Ditolak'],
                            default => ['bg-[#FFDCC3] text-[#2F1500]', 'Menunggu ACC Ketua Tim'],
                        };
                    @endphp
                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-[12px] font-semibold {{ $docBadge[0] }}">
                        {{ $docBadge[1] }}
                    </span>
                    <p class="text-[12px] text-[#424750] mt-1">
                        Diajukan oleh {{ $rencanaKerja->user?->name ?? '-' }} {{ $rencanaKerja->created_at?->translatedFormat('d M Y') }}
                    </p>
                </div>
            </div>

            <div class="border-t border-[#C3C6D2] pt-4 flex flex-col gap-4">
                <h2 class="font-headline text-[18px] font-bold text-[#1A1C20]">Rincian Usulan &amp; Target Kinerja</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="p-3.5 rounded-lg bg-[#F5F7FA] border border-[#C3C6D2]/60">
                        <span class="text-[12px] text-[#424750]">Periode &amp; Jadwal Target</span>
                        <p class="text-[15px] font-semibold text-[#1A1C20] mt-0.5">{{ $rencanaKerja->label_periode }}</p>
                    </div>
                    <div class="p-3.5 rounded-lg bg-[#D5E3FF]/45 border border-[#004282]/20">
                        <span class="text-[12px] text-[#424750]">Kode Arsip BPOM</span>
                        <p class="font-mono text-[14px] font-semibold text-[#004282] mt-0.5">
                            {{ $rencanaKerja->klasifikasiArsip ? $rencanaKerja->klasifikasiArsip->kode . ' (' . $rencanaKerja->klasifikasiArsip->nama . ')' : '-' }}
                        </p>
                    </div>
                    <div class="p-3.5 rounded-lg bg-[#F5F7FA] border border-[#C3C6D2]/60">
                        <span class="text-[12px] text-[#424750]">Sub-Kegiatan Anggaran</span>
                        <p class="text-[15px] font-semibold text-[#1A1C20] mt-0.5">{{ $rencanaKerja->subKegiatan?->nama ?? '-' }}</p>
                    </div>
                    <div class="p-3.5 rounded-lg bg-[#D5E3FF]/45 border border-[#004282]/20">
                        <span class="text-[12px] text-[#424750]">Kebutuhan Dinas Luar</span>
                        <p class="font-mono text-[14px] font-semibold text-[#004282] mt-0.5">
                            {{ $rencanaKerja->butuh_dinas_luar ? 'Ya' : 'Tidak' }} Est. Rp{{ number_format((float) $rencanaKerja->estimasi_anggaran, 0, ',', '.') }}
                        </p>
                    </div>
                </div>

                <div>
                    <span class="text-[13px] font-semibold text-[#1A1C20]">Tim Pelaksana yang Diusulkan</span>
                    <div class="mt-2 p-3.5 rounded-lg bg-[#C4FFCC]/45 border border-[#006D35]/30 flex items-center gap-3">
                        <span class="material-symbols-outlined text-[#006D35] text-[20px]">person</span>
                        <div>
                            <p class="text-[14px] font-bold text-[#1A1C20]">{{ $rencanaKerja->user?->name }} ({{ $rencanaKerja->user?->kode_pegawai ?? 'STF' }})</p>
                            <p class="text-[12px] text-[#006D35] font-semibold">PIC Kegiatan</p>
                        </div>
                    </div>
                </div>

                <div>
                    <span class="text-[13px] font-semibold text-[#1A1C20]">Deskripsi &amp; Sasaran Kegiatan</span>
                    <div class="mt-2 p-4 rounded-lg bg-[#F5F7FA] border border-[#C3C6D2]/60 text-[14px] text-[#1A1C20] leading-relaxed">
                        {{ $rencanaKerja->deskripsi ?: 'Tidak ada deskripsi tambahan.' }}
                    </div>
                </div>

                <div>
                    <span class="text-[13px] font-semibold text-[#1A1C20]">Kesiapan Bukti Dukung Drive</span>
                    <div class="mt-2 p-3.5 rounded-lg bg-[#F5F7FA] border border-[#C3C6D2]/60 flex items-center justify-between gap-2">
                        <span class="text-[13px] text-[#424750]">
                            @if($rencanaKerja->link_bukti_dukung)
                                <a href="{{ $rencanaKerja->link_bukti_dukung }}" target="_blank" rel="noopener" class="text-[#004282] font-semibold hover:underline">
                                    {{ $rencanaKerja->link_bukti_dukung }}
                                </a>
                            @else
                                Folder Drive bukti dukung akan aktif setelah usulan di-ACC Ketua Tim.
                            @endif
                        </span>
                        <span class="font-mono text-[12px] font-semibold text-[#1A1C20]">{{ $rencanaKerja->klasifikasiArsip?->kode ?? '-' }}</span>
                    </div>
                </div>
            </div>
        </section>

        {{-- Right 1/3: Persetujuan Ketua Tim --}}
        <aside class="bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-4">
            <h2 class="font-headline text-[18px] font-bold text-[#1A1C20]">Persetujuan Ketua Tim</h2>

            <div class="p-4 rounded-lg bg-[#F5F7FA] border border-[#C3C6D2]/70 flex flex-col gap-2">
                <span class="text-[12px] font-semibold text-[#424750]">Dampak ke Pagu {{ $rencanaKerja->subKegiatan?->nama }}</span>
                <div class="flex items-center justify-between text-[13px]">
                    <span class="text-[#424750]">Sisa Pagu Saat Ini</span>
                    <span class="font-mono font-semibold text-[#1A1C20] tabular-nums">Rp{{ number_format($sisaSaatIni, 0, ',', '.') }}</span>
                </div>
                <div class="flex items-center justify-between text-[13px]">
                    <span class="text-[#424750]">Estimasi Kebutuhan</span>
                    <span class="font-mono font-semibold text-[#904D00] tabular-nums">Rp{{ number_format($estimasiKebutuhan, 0, ',', '.') }}</span>
                </div>
                <div class="border-t border-[#C3C6D2] pt-2 flex items-center justify-between text-[13px]">
                    <span class="font-bold text-[#1A1C20]">Estimasi Sisa Setelah ACC</span>
                    <span class="font-mono font-bold text-[#006D35] tabular-nums">Rp{{ number_format(max(0, $estimasiSetelahAcc), 0, ',', '.') }}</span>
                </div>
            </div>

            <form method="POST" action="{{ route('ketua.rencana-kerja.approve', $rencanaKerja) }}" class="flex flex-col gap-3" id="form-rk-action">
                @csrf
                <div>
                    <label for="catatan_pimpinan" class="block text-[13px] font-semibold text-[#1A1C20] mb-1.5">
                        Catatan Persetujuan / Revisi (Opsional)
                    </label>
                    <textarea id="catatan_pimpinan" name="catatan_pimpinan" rows="3"
                              placeholder="Tuliskan arahan untuk staf jika ada penyesuaian target atau jadwal..."
                              class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">{{ old('catatan_pimpinan', $rencanaKerja->catatan_pimpinan) }}</textarea>
                </div>

                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-[#08A956] text-white text-xs font-semibold shadow-sm hover:bg-[#068A45] transition-colors">
                    <span class="material-symbols-outlined text-[18px]">check_circle</span>
                    <span>ACC / Setujui Usulan</span>
                </button>
            </form>

            <form method="POST" action="{{ route('ketua.rencana-kerja.reject', $rencanaKerja) }}"
                  onsubmit="this.querySelector('input[name=catatan_pimpinan]').value = document.getElementById('catatan_pimpinan').value;">
                @csrf
                <input type="hidden" name="catatan_pimpinan" value="">
                <input type="hidden" name="mode" value="revisi">
                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg border border-red-200 bg-white text-xs font-semibold text-red-700 hover:bg-red-50 transition-colors">
                    <span class="material-symbols-outlined text-[18px]">cancel</span>
                    <span>Revisi / Tolak Usulan</span>
                </button>
            </form>
        </aside>
    </div>
@endsection
