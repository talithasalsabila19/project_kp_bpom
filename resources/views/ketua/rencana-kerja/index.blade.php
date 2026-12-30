@extends('layouts.ketua')

@section('title', 'Rencana Kerja & Indikator PK')

@section('breadcrumb')
    <span>Ruang Kerja Ketua Tim</span>
    <span>/</span>
    <span class="text-white">Rencana Kerja &amp; Indikator PK</span>
@endsection

@section('content')
    <section class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-col">
            <span class="text-[12px] font-semibold tracking-wide text-[#006D35] uppercase">TARGET KINERJA TIM INFOKOM</span>
            <h1 class="font-headline text-[24px] font-bold text-[#1A1C20]">Rencana Kerja &amp; Indikator PK</h1>
            <p class="text-[14px] text-[#424750]">Pemantauan target harian, mingguan, bulanan, triwulanan, kode arsip BPOM, dan bukti dukung Drive</p>
        </div>
        <a href="{{ route('ketua.rencana-kerja.create') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-[#004282] text-white text-xs font-semibold shadow-sm hover:bg-[#003163] transition-colors">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
            <span>Tambah Rencana Kerja</span>
        </a>
    </section>

    {{-- 3 Summary Cards --}}
    <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <article class="bg-white border border-[#C3C6D2] rounded-xl p-5 flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between">
                <span class="text-[14px] font-semibold text-[#424750]">Capaian Rencana TA {{ $activeYear }}</span>
                <span class="w-7 h-7 rounded-lg bg-[#C4FFCC] text-[#006D35] flex items-center justify-center">
                    <span class="material-symbols-outlined text-[16px]">task_alt</span>
                </span>
            </div>
            <p class="font-display text-[28px] font-extrabold text-[#006D35] tabular-nums">{{ $capaianPersen }}%</p>
            <p class="text-[13px] text-[#424750]">{{ $rkBerbukti }} dari {{ $totalRk }} kegiatan berbukti dukung</p>
        </article>

        <article class="bg-white border border-[#C3C6D2] rounded-xl p-5 flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between">
                <span class="text-[14px] font-semibold text-[#424750]">Indikator PK Aktif</span>
                <span class="w-7 h-7 rounded-lg bg-[#D5E3FF] text-[#004282] flex items-center justify-center">
                    <span class="material-symbols-outlined text-[16px]">flag</span>
                </span>
            </div>
            <p class="font-display text-[28px] font-extrabold text-[#004282] tabular-nums">{{ $indikatorAktifCount }} Sasaran</p>
            <p class="text-[13px] text-[#424750]">KIE, Medsos/Humas, PPID, &amp; Pelaporan</p>
        </article>

        <article class="bg-white border border-[#C3C6D2] rounded-xl p-5 flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between">
                <span class="text-[14px] font-semibold text-[#424750]">Kegiatan Tertunda</span>
                <span class="w-7 h-7 rounded-lg bg-[#FFDCC3] text-[#904D00] flex items-center justify-center">
                    <span class="material-symbols-outlined text-[16px]">hourglass_bottom</span>
                </span>
            </div>
            <p class="font-display text-[28px] font-extrabold text-[#904D00] tabular-nums">{{ $kegiatanTertundaCount }} Item</p>
            <p class="text-[13px] text-[#424750]">Menunggu tautan bukti dukung Drive</p>
        </article>
    </section>

    {{-- Usulan Rencana Kerja Staf (Menunggu ACC Ketua) --}}
    <section class="bg-white border-2 border-[#004282]/30 rounded-xl p-6 flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <span class="material-symbols-outlined text-[#004282] text-[22px]">fact_check</span>
                <div>
                    <h2 class="font-headline text-[18px] font-bold text-[#1A1C20]">Usulan Rencana Kerja Staf (Menunggu ACC Ketua)</h2>
                    <p class="text-[13px] text-[#424750]">Setujui (ACC) atau kembalikan usulan rencana kerja yang diajukan oleh staf sebelum masuk daftar aktif.</p>
                </div>
            </div>
            <span class="px-3 py-1 rounded-full bg-[#FFDCC3] text-[#2F1500] text-[12px] font-semibold tabular-nums">
                {{ $usulanMenunggu->count() }} Menunggu ACC
            </span>
        </div>

        @if($usulanMenunggu->isNotEmpty())
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($usulanMenunggu as $usulan)
                    <div class="p-4 rounded-xl border border-[#C3C6D2] bg-[#FDFBFF] flex flex-col justify-between gap-3">
                        <div class="flex items-start justify-between gap-2">
                            <span class="font-mono text-[12px] font-semibold text-[#004282]">
                                {{ $usulan->indikatorPk?->kode ?? 'IK' }} {{ $usulan->label_periode }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full bg-[#FFDCC3] text-[#2F1500] text-[11px] font-semibold">Menunggu ACC</span>
                        </div>
                        <div>
                            <a href="{{ route('ketua.rencana-kerja.show', $usulan) }}"
                               class="text-[15px] font-bold text-[#004282] hover:underline inline-flex items-center gap-1">
                                <span>{{ $usulan->nama_kegiatan }}</span>
                                <span class="material-symbols-outlined text-[15px]">arrow_forward</span>
                            </a>
                            <p class="text-[13px] text-[#424750] mt-0.5">
                                Diajukan oleh: <strong class="text-[#1A1C20]">{{ $usulan->user?->name }}</strong>
                                @if($usulan->klasifikasiArsip) Kode Arsip: {{ $usulan->klasifikasiArsip->kode }}
                                @endif
                            </p>
                        </div>
                        <div class="grid grid-cols-2 gap-2 pt-1">
                            <form method="POST" action="{{ route('ketua.rencana-kerja.approve', $usulan) }}">
                                @csrf
                                <button type="submit"
                                        class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg bg-[#08A956] text-white text-xs font-semibold shadow-sm hover:bg-[#068A45] transition-colors">
                                    <span class="material-symbols-outlined text-[15px]">check_circle</span>
                                    <span>ACC / Setujui</span>
                                </button>
                            </form>
                            <a href="{{ route('ketua.rencana-kerja.show', $usulan) }}"
                               class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg border border-red-200 bg-white text-xs font-semibold text-red-700 hover:bg-red-50 transition-colors">
                                <span class="material-symbols-outlined text-[15px]">cancel</span>
                                <span>Revisi / Tolak</span>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="p-4 rounded-lg bg-[#F5F7FA] text-[13px] text-[#424750]">
                Tidak ada usulan rencana kerja staf yang menunggu persetujuan saat ini.
            </div>
        @endif
    </section>

    {{-- Filter & Tabel Rencana Kerja --}}
    <section class="bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-4">
        <form method="GET" action="{{ route('ketua.rencana-kerja.index') }}" class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5">
                @php $currPeriode = request('periode', 'semua'); @endphp
                @foreach(['semua' => 'Semua Periode', 'harian' => 'Harian', 'mingguan' => 'Mingguan', 'bulanan' => 'Bulanan', 'triwulanan' => 'Triwulanan'] as $key => $label)
                    <a href="{{ route('ketua.rencana-kerja.index', array_merge(request()->except('page'), ['periode' => $key])) }}"
                       class="px-3.5 py-1.5 rounded-lg text-[13px] font-semibold transition-colors {{ $currPeriode === $key ? 'bg-[#004282] text-white' : 'bg-[#F5F7FA] text-[#424750] hover:bg-[#E2E2E8]' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <select name="indikator_pk_id" onchange="this.form.submit()"
                        class="rounded-lg border border-[#C3C6D2] bg-white px-3 py-1.5 text-[13px] text-[#1A1C20]">
                    <option value="">Semua Indikator PK ({{ $activeYear }})</option>
                    @foreach($indikatorList as $ind)
                        <option value="{{ $ind->id }}" @selected((int) request('indikator_pk_id') === $ind->id)>
                            {{ $ind->kode }} — {{ \Illuminate\Support\Str::limit($ind->nama, 45) }}
                        </option>
                    @endforeach
                </select>
            </div>
        </form>

        <div class="overflow-x-auto border border-[#C3C6D2] rounded-lg">
            <table class="w-full text-left border-collapse">
                <thead class="bg-[#F5F7FA] border-b border-[#C3C6D2]">
                    <tr>
                        <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Kegiatan &amp; Indikator PK</th>
                        <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Periode</th>
                        <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Kode Arsip BPOM</th>
                        <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">PIC</th>
                        <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Status</th>
                        <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Bukti Dukung Drive</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#C3C6D2]">
                    @forelse($items as $rk)
                        @php
                            $statusBadge = match ($rk->status_progres) {
                                'selesai' => 'bg-[#C4FFCC] text-[#00210C]',
                                'berjalan' => 'bg-[#D5E3FF] text-[#001B3C]',
                                'tertunda' => 'bg-[#FFDCC3] text-[#2F1500]',
                                default => 'bg-[#F5F7FA] text-[#424750]',
                            };
                        @endphp
                        <tr class="hover:bg-[#F5F7FA]/50 transition-colors">
                            <td class="px-4 py-3.5">
                                <a href="{{ route('ketua.rencana-kerja.show', $rk) }}" class="text-[14px] font-semibold text-[#1A1C20] hover:text-[#004282] hover:underline">
                                    {{ $rk->nama_kegiatan }}
                                </a>
                                <div class="text-[12px] text-[#424750] mt-0.5">
                                    {{ $rk->indikatorPk?->kode ?? '-' }} {{ $rk->subKegiatan?->nama ?? '-' }}
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-[13px] text-[#1A1C20] whitespace-nowrap">{{ $rk->label_periode }}</td>
                            <td class="px-4 py-3.5 font-mono text-[12px] text-[#1A1C20]">{{ $rk->klasifikasiArsip?->kode ?? '-' }}</td>
                            <td class="px-4 py-3.5 text-[13px]">
                                @if($rk->user?->role?->name === 'ketua_tim')
                                    <span class="px-2.5 py-0.5 rounded-full bg-[#D5E3FF] text-[#001B3C] text-[11px] font-semibold">Ketua Tim</span>
                                @else
                                    {{ $rk->user?->name ?? '-' }}
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[12px] font-semibold {{ $statusBadge }}">
                                    {{ $rk->label_status }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-[13px]">
                                @if($rk->link_bukti_dukung)
                                    <a href="{{ $rk->link_bukti_dukung }}" target="_blank" rel="noopener"
                                       class="inline-flex items-center gap-1 text-[#004282] font-semibold hover:underline">
                                        <span class="material-symbols-outlined text-[15px]">folder_open</span>
                                        <span>Buka Folder Drive</span>
                                    </a>
                                @else
                                    <span class="text-[#737781]">Belum ada tautan</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-[13px] text-[#424750]">
                                Belum ada rencana kerja pada filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $items->links() }}</div>
    </section>
@endsection
