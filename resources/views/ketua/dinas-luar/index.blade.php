@extends('layouts.ketua')

@section('title', 'Pemantauan Jadwal Dinas Luar')

@section('breadcrumb')
    <span>Ruang Kerja Ketua Tim</span>
    <span>/</span>
    <span class="text-white">Dinas Luar</span>
@endsection

@section('content')
    <section class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-col">
            <span class="text-[12px] font-semibold tracking-wide text-[#006D35] uppercase">PENUGASAN &amp; JADWAL DINAS LUAR</span>
            <h1 class="font-headline text-[24px] font-bold text-[#1A1C20]">Pemantauan Jadwal Dinas Luar</h1>
            <p class="text-[14px] text-[#424750]">Pencatatan penugasan pimpinan, persetujuan dinas luar staf, serta status Surat Tugas &amp; SPPD</p>
        </div>
        <a href="{{ route('ketua.dinas-luar.create') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-[#004282] text-white text-xs font-semibold shadow-sm hover:bg-[#003163] transition-colors">
            <span class="material-symbols-outlined text-[18px]">add</span>
            <span>Tambah Dinas Luar</span>
        </a>
    </section>

    {{-- Daftar Perjalanan Dinas & Administrasi ST/SPPD --}}
    <section class="bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-headline text-[18px] font-bold text-[#1A1C20]">Daftar Perjalanan Dinas &amp; Administrasi ST/SPPD</h2>
            <span class="text-[12px] text-[#424750]">Nomor ST/SPPD diisi petugas persuratan</span>
        </div>

        <div class="overflow-x-auto border border-[#C3C6D2] rounded-lg">
            <table class="w-full text-left border-collapse">
                <thead class="bg-[#F5F7FA] border-b border-[#C3C6D2]">
                    <tr>
                        <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Kegiatan &amp; Tujuan</th>
                        <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Personel</th>
                        <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Surat Tugas &amp; SPPD</th>
                        <th class="px-4 py-3 text-[12px] font-semibold text-[#424750] text-right">Estimasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#C3C6D2]">
                    @forelse($daftarDinas as $dl)
                        @php
                            $isKetuaPic = $dl->pic?->role?->name === 'ketua_tim';
                            $anggota = $dl->personel->where('id', '!=', $dl->pic_user_id)->pluck('name');
                            $isPending = in_array($dl->status, ['menunggu_validasi', 'menunggu_nomor_surat'], true);
                        @endphp
                        <tr class="hover:bg-[#F5F7FA]/50 transition-colors">
                            <td class="px-4 py-3.5">
                                <a href="{{ route('ketua.dinas-luar.show', $dl) }}"
                                   class="text-[15px] font-semibold text-[#004282] hover:underline">
                                    {{ $dl->nama_kegiatan }}
                                </a>
                                <div class="text-[13px] text-[#424750] mt-0.5 tabular-nums">
                                    {{ $dl->tanggal_berangkat->format('d') }}–{{ $dl->tanggal_pulang->translatedFormat('d M Y') }} {{ $dl->tujuan }}
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-[13px] text-[#1A1C20]">
                                @if($isKetuaPic)
                                    <span class="px-2 py-0.5 rounded-full bg-[#D5E3FF] text-[#001B3C] text-[11px] font-semibold">{{ $dl->pic?->name }} (PIC)</span>
                                @else
                                    <span>{{ $dl->pic?->name }} (PIC)</span>
                                @endif
                                @if($anggota->isNotEmpty())
                                    <span>, {{ $anggota->implode(', ') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                @if($isPending)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#FFDCC3] text-[#2F1500] text-[12px] font-semibold">
                                        Menunggu ACC Ketua
                                    </span>
                                @else
                                    <div class="font-mono text-[12px] text-[#1A1C20]">{{ $dl->nomor_surat_tugas ?: 'ST Menyusul' }}</div>
                                    <div class="font-mono text-[11px] text-[#006D35]">
                                        {{ $dl->status_sppd === 'terbit' ? 'SPPD Tersedia' : 'SPPD Proses' }} {{ $dl->label_status }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 font-mono text-[13px] font-semibold text-[#1A1C20] text-right tabular-nums">
                                Rp{{ number_format((float) $dl->estimasi_biaya, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-[13px] text-[#424750]">
                                Belum ada jadwal dinas luar tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Pengajuan Dinas Luar Staf (Menunggu ACC Ketua) --}}
    <section class="bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-headline text-[18px] font-bold text-[#1A1C20]">Pengajuan Dinas Luar Staf (Menunggu ACC Ketua)</h2>
            <span class="px-3 py-1 rounded-full bg-[#FFDCC3] text-[#2F1500] text-[12px] font-semibold tabular-nums">
                {{ $pengajuanMenunggu->count() }} Menunggu ACC
            </span>
        </div>

        @forelse($pengajuanMenunggu as $pending)
            <div class="p-4 rounded-xl border border-[#C3C6D2] bg-[#FDFBFF] flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('ketua.dinas-luar.show', $pending) }}" class="text-[15px] font-bold text-[#004282] hover:underline">
                            {{ $pending->nama_kegiatan }}
                        </a>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#FFDCC3] text-[#2F1500] text-[11px] font-semibold">Menunggu ACC</span>
                    </div>
                    <p class="text-[13px] text-[#424750] mt-1 tabular-nums">
                        {{ $pending->tanggal_berangkat->format('d') }}–{{ $pending->tanggal_pulang->translatedFormat('d M Y') }} {{ $pending->pic?->name }} (PIC) Estimasi Rp{{ number_format((float) $pending->estimasi_biaya, 0, ',', '.') }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('ketua.dinas-luar.show', $pending) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        <span class="material-symbols-outlined text-[15px]">info</span>
                        <span>Info Detail</span>
                    </a>
                    <form method="POST" action="{{ route('ketua.dinas-luar.approve', $pending) }}">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#08A956] text-white text-xs font-semibold shadow-sm hover:bg-[#068A45] transition-colors">
                            <span class="material-symbols-outlined text-[15px]">check_circle</span>
                            <span>ACC Dinas Luar</span>
                        </button>
                    </form>
                    <form method="POST" action="{{ route('ketua.dinas-luar.reject', $pending) }}">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-red-200 bg-white text-xs font-semibold text-red-700 hover:bg-red-50 transition-colors">
                            <span class="material-symbols-outlined text-[15px]">cancel</span>
                            <span>Tolak</span>
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="p-4 rounded-lg bg-[#F5F7FA] text-[13px] text-[#424750]">
                Tidak ada pengajuan dinas luar staf yang menunggu ACC saat ini.
            </div>
        @endforelse
    </section>
@endsection
