@extends('layouts.ketua')

@section('title', 'Info Pengajuan Dinas Luar — ' . $dinasLuar->nama_kegiatan)

@section('breadcrumb')
    <a href="{{ route('ketua.dinas-luar.index') }}" class="hover:underline">Dinas Luar</a>
    <span>/</span>
    <span class="text-white">Info Pengajuan — {{ $dinasLuar->nama_kegiatan }}</span>
@endsection

@section('topbar_right')
    <a href="{{ route('ketua.dinas-luar.index') }}"
       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded bg-white/15 text-white text-[12px] font-semibold hover:bg-white/25 transition-colors">
        <span class="material-symbols-outlined text-[15px]">arrow_back</span>
        <span>Kembali ke Dinas Luar</span>
    </a>
@endsection

@section('sidebar_card')
    <div class="p-3 rounded-xl bg-[#C4FFCC]/40 border border-[#006D35]/30 flex flex-col gap-2">
        <span class="text-[11px] font-bold tracking-wide text-[#006D35] uppercase">SINKRONISASI PERAN</span>
        <p class="text-[13px] leading-snug text-[#424750]">Persetujuan jadwal otomatis meneruskan permintaan Surat Tugas ke petugas persuratan.</p>
        <a href="{{ route('ketua.anggaran.index') }}"
           class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-[#08A956] text-white text-xs font-semibold shadow-sm hover:bg-[#068A45] transition-colors">
            <span class="material-symbols-outlined text-[15px]">monitoring</span>
            <span>Pemantauan Anggaran</span>
        </a>
    </div>
@endsection

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <section class="lg:col-span-2 bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <span class="text-[12px] font-bold tracking-wide text-[#004282] uppercase">
                        INFO PENGAJUAN DINAS LUAR STAF #DL-{{ str_pad($dinasLuar->id, 3, '0', STR_PAD_LEFT) }}
                    </span>
                    <h1 class="font-headline text-[24px] font-bold text-[#1A1C20] mt-0.5">{{ $dinasLuar->nama_kegiatan }}</h1>
                    <p class="text-[13px] text-[#424750] mt-0.5">
                        Sub-Kegiatan: {{ $dinasLuar->subKegiatan?->nama ?? '-' }}
                    </p>
                </div>
                <div class="text-right">
                    <span class="inline-flex items-center px-3 py-1 rounded-full bg-[#FFDCC3] text-[#2F1500] text-[12px] font-semibold">
                        Menunggu ACC Ketua Tim
                    </span>
                    <p class="text-[12px] text-[#424750] mt-1">
                        Diajukan oleh {{ $dinasLuar->pic?->name }} (PIC) {{ $dinasLuar->created_at?->translatedFormat('d M Y') }}
                    </p>
                </div>
            </div>

            <div class="border-t border-[#C3C6D2] pt-4 flex flex-col gap-4">
                <h2 class="font-headline text-[18px] font-bold text-[#1A1C20]">Rincian Pengajuan &amp; Jadwal</h2>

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
                        <span class="text-[12px] text-[#424750]">Status Surat Tugas &amp; SPPD</span>
                        <p class="text-[14px] font-semibold text-[#1A1C20] mt-0.5">Belum Terbit (Menunggu ACC)</p>
                    </div>
                    <div class="p-3.5 rounded-lg bg-[#D5E3FF]/45 border border-[#004282]/20">
                        <span class="text-[12px] text-[#424750]">Estimasi Anggaran Diajukan</span>
                        <p class="font-mono text-[14px] font-semibold text-[#004282] mt-0.5 tabular-nums">
                            Rp{{ number_format((float) $dinasLuar->estimasi_biaya, 0, ',', '.') }} ({{ $personelCount }} Orang)
                        </p>
                    </div>
                </div>

                <div>
                    <span class="text-[13px] font-semibold text-[#1A1C20]">Personel yang Diajukan</span>
                    <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach($dinasLuar->personel as $p)
                            @php $isPic = $p->id === $dinasLuar->pic_user_id || $p->pivot?->peran === 'pic'; @endphp
                            <div class="p-3 rounded-lg bg-[#C4FFCC]/45 border border-[#006D35]/30 flex items-center gap-2.5">
                                <span class="material-symbols-outlined text-[#006D35] text-[18px]">person</span>
                                <div>
                                    <p class="text-[13px] font-bold text-[#1A1C20]">{{ $p->name }} ({{ $p->kode_pegawai ?? 'STF' }})</p>
                                    <p class="text-[11px] font-semibold text-[#006D35]">{{ $isPic ? 'PIC Kegiatan' : 'Anggota Tim' }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div>
                    <span class="text-[13px] font-semibold text-[#1A1C20]">Catatan &amp; Dasar Penugasan dari {{ $dinasLuar->pic?->name }}</span>
                    <div class="mt-2 p-4 rounded-lg bg-[#F5F7FA] border border-[#C3C6D2]/60 text-[14px] text-[#1A1C20] leading-relaxed">
                        {{ $dinasLuar->dasar_penugasan ?: 'Tidak ada catatan tambahan.' }}
                    </div>
                </div>
            </div>
        </section>

        {{-- Right 1/3: Persetujuan Ketua Tim --}}
        <aside class="bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-4">
            <h2 class="font-headline text-[18px] font-bold text-[#1A1C20]">Persetujuan Ketua Tim</h2>

            <div class="p-4 rounded-lg bg-[#F5F7FA] border border-[#C3C6D2]/70 flex flex-col gap-2">
                <span class="text-[12px] font-semibold text-[#424750]">Dampak ke Sisa Pagu {{ $dinasLuar->subKegiatan?->nama }}</span>
                <div class="flex items-center justify-between text-[13px]">
                    <span class="text-[#424750]">Sisa Pagu Saat Ini</span>
                    <span class="font-mono font-semibold text-[#1A1C20] tabular-nums">Rp{{ number_format($sisaSaatIni, 0, ',', '.') }}</span>
                </div>
                <div class="flex items-center justify-between text-[13px]">
                    <span class="text-[#424750]">Sisa Setelah ACC</span>
                    <span class="font-mono font-bold text-[#006D35] tabular-nums">Rp{{ number_format(max(0, $estimasiSetelahAcc), 0, ',', '.') }}</span>
                </div>
            </div>

            <form method="POST" action="{{ route('ketua.dinas-luar.approve', $dinasLuar) }}" class="flex flex-col gap-3">
                @csrf
                <div>
                    <label for="catatan_persetujuan" class="block text-[13px] font-semibold text-[#1A1C20] mb-1.5">
                        Catatan Persetujuan / Revisi (Opsional)
                    </label>
                    <textarea id="catatan_persetujuan" name="catatan_persetujuan" rows="3"
                              placeholder="Tuliskan arahan untuk PIC jika ada catatan khusus..."
                              class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]"></textarea>
                </div>
                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-[#08A956] text-white text-xs font-semibold shadow-sm hover:bg-[#068A45] transition-colors">
                    <span class="material-symbols-outlined text-[18px]">check_circle</span>
                    <span>ACC Dinas Luar</span>
                </button>
            </form>

            <form method="POST" action="{{ route('ketua.dinas-luar.reject', $dinasLuar) }}"
                  onsubmit="this.querySelector('input[name=catatan_persetujuan]').value = document.getElementById('catatan_persetujuan').value;">
                @csrf
                <input type="hidden" name="catatan_persetujuan" value="">
                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg border border-red-200 bg-white text-xs font-semibold text-red-700 hover:bg-red-50 transition-colors">
                    <span class="material-symbols-outlined text-[18px]">cancel</span>
                    <span>Tolak / Minta Revisi</span>
                </button>
            </form>
        </aside>
    </div>
@endsection
