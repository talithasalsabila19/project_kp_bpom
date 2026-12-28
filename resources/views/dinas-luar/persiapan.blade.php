@extends('layouts.app')

@section('title', 'Pengingat Persiapan Dinas')
@section('breadcrumb', 'Dinas Luar / Persiapan Dinas')

@section('content')
@php $chk = $dinasLuar->persiapan_checklist ?? []; @endphp
<div class="space-y-5">
    <div class="sim-card border-emerald-200 bg-emerald-50/70 p-5 sm:p-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex items-start gap-3">
                <a href="{{ route('dashboard') }}" title="Kembali" aria-label="Kembali"
                   class="mt-0.5 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-[#004282] shadow-sm transition hover:border-[#004282] hover:bg-blue-50">
                    <i data-lucide="arrow-left" class="h-4.5 w-4.5"></i>
                </a>
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#08A956]">Pengingat Persiapan Dinas</p>
                    <h1 class="mt-0.5 text-xl font-extrabold text-slate-900">{{ $dinasLuar->nama_kegiatan }} — {{ $dinasLuar->tujuan }}</h1>
                    <p class="mt-1 text-xs text-slate-700">
                        Anda dijadwalkan mengikuti kegiatan pada tanggal <strong>{{ $dinasLuar->tanggal_berangkat->translatedFormat('d F Y') }}</strong> s.d. <strong>{{ $dinasLuar->tanggal_pulang->translatedFormat('d F Y') }}</strong>.
                    </p>
                </div>
            </div>
            <span class="rounded-full border px-3 py-1 text-xs font-semibold {{ $dinasLuar->badge_status_classes }}">{{ $dinasLuar->label_status }}</span>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-3 rounded-xl bg-white p-4 sm:grid-cols-4 text-xs border border-emerald-100">
            <div>
                <p class="text-[10.5px] font-semibold uppercase text-slate-400">Tujuan</p>
                <p class="mt-0.5 font-bold text-slate-900">{{ $dinasLuar->tujuan }}</p>
            </div>
            <div>
                <p class="text-[10.5px] font-semibold uppercase text-slate-400">Tanggal</p>
                <p class="mt-0.5 font-bold text-slate-900">{{ $dinasLuar->tanggal_berangkat->format('d M') }} – {{ $dinasLuar->tanggal_pulang->format('d M Y') }}</p>
            </div>
            <div>
                <p class="text-[10.5px] font-semibold uppercase text-slate-400">Estimasi Biaya</p>
                <p class="mt-0.5 font-bold text-[#004282]">Rp{{ number_format((float)$dinasLuar->estimasi_biaya, 0, ',', '.') }}</p>
            </div>
            <div>
                <p class="text-[10.5px] font-semibold uppercase text-slate-400">Nomor Surat Tugas</p>
                <p class="mt-0.5 font-bold {{ $dinasLuar->nomor_surat_tugas ? 'text-slate-900' : 'text-amber-600' }}">{{ $dinasLuar->nomor_surat_tugas ?? 'Menunggu Nomor Surat' }}</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        {{-- Koordinasi Tim Pelaksana --}}
        <div class="sim-card p-5 sm:p-6">
            <h2 class="text-sm font-bold text-slate-900">Koordinasi Tim Pelaksana</h2>
            <p class="text-xs text-slate-500">Pastikan seluruh anggota tim mengetahui jadwal keberangkatan dan pembagian tugas.</p>
            <div class="mt-4 space-y-3">
                @foreach($dinasLuar->personel as $p)
                    <div class="flex items-center justify-between rounded-xl border border-slate-200 p-3.5">
                        <div class="flex items-center gap-3">
                            <div class="flex h-9 w-9 items-center justify-center rounded-full bg-[#004282]/10 text-xs font-bold text-[#004282]">{{ $p->initials }}</div>
                            <div>
                                <p class="text-xs font-bold text-slate-900">{{ $p->name }} {{ $p->pivot->peran === 'pic' ? '(PIC Utama)' : '' }}</p>
                                <p class="text-[11px] text-slate-500">{{ $p->nip }} — {{ $p->jabatan }}</p>
                            </div>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-[10.5px] font-bold {{ $p->pivot->status_konfirmasi === 'dikonfirmasi' ? 'bg-emerald-100 text-[#08A956]' : 'bg-amber-100 text-amber-700' }}">
                            {{ ucfirst($p->pivot->status_konfirmasi) }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Interactive Checklist Sebelum Berangkat --}}
        <form method="POST" action="{{ route('dinas-luar.persiapan.update', $dinasLuar) }}" class="sim-card p-5 sm:p-6 flex flex-col justify-between">
            @csrf
            @method('PUT')
            <div>
                <h2 class="text-sm font-bold text-slate-900">Checklist Sebelum Berangkat</h2>
                <p class="text-xs text-slate-500">Centang kelengkapan yang sudah dipastikan sebelum keberangkatan.</p>

                <div class="mt-4 space-y-3">
                    @foreach([
                        'surat_tugas' => ['Periksa Surat Tugas', 'Pastikan nomor & tanda tangan ST resmi sudah tersedia.'],
                        'sppd' => ['Periksa SPPD', 'Siapkan lembar SPPD untuk ditandatangani & distempel di lokasi tujuan.'],
                        'konfirmasi_personel' => ['Konfirmasi personel', 'Seluruh anggota tim telah mengonfirmasi kehadiran.'],
                        'jadwal_keberangkatan' => ['Periksa jadwal keberangkatan', 'Pastikan kendaraan, titik kumpul, dan waktu keberangkatan.'],
                    ] as $key => [$title, $desc])
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3.5 transition hover:border-[#004282]/40">
                            <input type="checkbox" name="{{ $key }}" value="1" @checked(!empty($chk[$key]))
                                   class="mt-0.5 h-4 w-4 rounded border-slate-300 text-[#08A956] focus:ring-[#08A956]">
                            <div>
                                <p class="text-xs font-bold text-slate-900">{{ $title }}</p>
                                <p class="text-[11px] text-slate-500">{{ $desc }}</p>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="mt-5 flex flex-wrap items-center justify-between gap-2 pt-4 border-t border-slate-100">
                <button type="submit" class="rounded-xl bg-[#004282] px-4 py-2 text-xs font-semibold text-white hover:bg-[#003163]">
                    Simpan Checklist
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
