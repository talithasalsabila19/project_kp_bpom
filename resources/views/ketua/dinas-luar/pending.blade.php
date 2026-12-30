@extends('layouts.ketua')

@section('title', 'Daftar Pengajuan Jadwal Menunggu ACC')

@section('breadcrumb')
    <a href="{{ route('ketua.dashboard') }}" class="hover:underline">Dashboard</a>
    <span>/</span>
    <span class="text-white">Perlu Perhatian: Menunggu Validasi Jadwal</span>
@endsection

@section('topbar_right')
    <a href="{{ route('ketua.dashboard') }}"
       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded bg-white/15 text-white text-[12px] font-semibold hover:bg-white/25 transition-colors">
        <span class="material-symbols-outlined text-[15px]">arrow_back</span>
        <span>Kembali ke Dashboard</span>
    </a>
@endsection

@section('content')
    <section class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-col">
            <span class="text-[12px] font-semibold tracking-wide text-[#904D00] uppercase">PERLU PERHATIAN VALIDASI JADWAL STAF</span>
            <h1 class="font-headline text-[24px] font-bold text-[#1A1C20]">Daftar Pengajuan Jadwal Menunggu ACC</h1>
            <p class="text-[14px] text-[#424750]">Daftar pengajuan jadwal dinas luar dari staf yang siap diperiksa dan disetujui Ketua Tim.</p>
        </div>
        <span class="px-3.5 py-1.5 rounded-full bg-[#FFDCC3] text-[#2F1500] text-[13px] font-semibold tabular-nums">
            {{ $pengajuanMenunggu->count() }} Menunggu Validasi
        </span>
    </section>

    <div class="flex flex-col gap-4">
        @forelse($pengajuanMenunggu as $dl)
            @php
                $personelStr = collect([$dl->pic?->name . ' (' . ($dl->pic?->kode_pegawai ?? 'PIC') . ')'])
                    ->merge($dl->personel->where('id', '!=', $dl->pic_user_id)->map(fn ($p) => $p->name . ' (' . ($p->kode_pegawai ?? 'STF') . ')'))
                    ->implode(', ');
            @endphp
            <article class="bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-wrap items-center justify-between gap-4">
                <div class="flex flex-col gap-1.5">
                    <div class="flex items-center gap-2">
                        <span class="font-mono text-[12px] font-semibold text-[#424750]">#DL-{{ str_pad($dl->id, 3, '0', STR_PAD_LEFT) }}</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#FFDCC3] text-[#2F1500] text-[11px] font-semibold">Menunggu Validasi</span>
                    </div>
                    <a href="{{ route('ketua.dinas-luar.show', $dl) }}" class="font-headline text-[18px] font-bold text-[#1A1C20] hover:text-[#004282] hover:underline">
                        {{ $dl->nama_kegiatan }}
                    </a>
                    <p class="text-[13px] text-[#424750] tabular-nums">
                        {{ $dl->tanggal_berangkat->format('d') }}–{{ $dl->tanggal_pulang->translatedFormat('d M Y') }} PIC: {{ $personelStr }} Estimasi Rp{{ number_format((float) $dl->estimasi_biaya, 0, ',', '.') }}
                    </p>
                    <p class="text-[12px] font-semibold text-[#006D35]">
                        Sub-Kegiatan: {{ $dl->subKegiatan?->nama ?? '-' }}
                    </p>
                </div>

                <div class="flex items-center gap-2.5">
                    <form method="POST" action="{{ route('ketua.dinas-luar.approve', $dl) }}">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#08A956] text-white text-xs font-semibold shadow-sm hover:bg-[#068A45] transition-colors">
                            <span class="material-symbols-outlined text-[16px]">check_circle</span>
                            <span>ACC / Validasi</span>
                        </button>
                    </form>
                    <form method="POST" action="{{ route('ketua.dinas-luar.reject', $dl) }}">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg border border-red-200 bg-white text-xs font-semibold text-red-700 hover:bg-red-50 transition-colors">
                            <span class="material-symbols-outlined text-[16px]">cancel</span>
                            <span>Tolak</span>
                        </button>
                    </form>
                </div>
            </article>
        @empty
            <div class="bg-white border border-[#C3C6D2] rounded-xl p-8 text-center text-[14px] text-[#424750]">
                Semua pengajuan jadwal dinas luar telah divalidasi.
            </div>
        @endforelse
    </div>
@endsection
