@extends('layouts.admin')

@section('title', 'Dashboard Admin Sistem')
@section('breadcrumb')
    <span class="font-medium text-blue-100">SIKOM (Sistem Kendali Infokom)</span>
    <span class="mx-1.5 text-white/60">/</span>
    <span class="font-bold text-white">Dashboard</span>
@endsection
@section('header_badge')
    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[11px] font-semibold text-white">
        <i data-lucide="shield-check" class="h-3.5 w-3.5"></i>
        TA {{ $activeYear }} — Data Referensi Aktif
    </span>
@endsection

@section('content')
<div class="space-y-5">
    {{-- Page Heading --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-extrabold tracking-tight text-slate-900 sm:text-[23px]">Ringkasan Data Referensi SIKOM</h1>
            <p class="mt-0.5 text-xs text-slate-500 sm:text-[13px]">Pantau jumlah seluruh data master, status akun pengguna, dan pembaruan referensi operasional Infokom.</p>
        </div>
        <a href="{{ route('admin.sub-kegiatan.index') }}"
           class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-[#004282] px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-[#003163]">
            <i data-lucide="plus" class="h-4 w-4"></i>
            <span>Kelola Kegiatan &amp; Sub-Kegiatan</span>
        </a>
    </div>

    {{-- 4 KPI Master Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <a href="{{ route('admin.pegawai.index') }}" class="sim-card group flex flex-col justify-between p-5 transition hover:border-[#004282]/40">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Data Pegawai</p>
                    <p class="mt-2 text-3xl font-extrabold text-slate-900">{{ number_format($totalPegawaiAktif) }}</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#EBF3FB] text-[#004282]">
                    <i data-lucide="users" class="h-5 w-5"></i>
                </span>
            </div>
            <div class="mt-4 flex items-center justify-between text-xs font-medium text-slate-500">
                <span>{{ $totalPegawaiAktif }} aktif ({{ $totalAkunNonaktif }} nonaktif)</span>
                <span class="text-[#08A956] transition group-hover:translate-x-0.5">→</span>
            </div>
        </a>

        <a href="{{ route('admin.sub-kegiatan.index') }}" class="sim-card group flex flex-col justify-between p-5 transition hover:border-[#004282]/40">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Sub-Kegiatan</p>
                    <p class="mt-2 text-3xl font-extrabold text-slate-900">{{ number_format($totalSubKegiatan) }}</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-[#08A956]">
                    <i data-lucide="folder-kanban" class="h-5 w-5"></i>
                </span>
            </div>
            <div class="mt-4 flex items-center justify-between text-xs font-medium text-slate-500">
                <span>Pada {{ $totalKegiatanUtama }} kegiatan utama</span>
                <span class="text-[#08A956] transition group-hover:translate-x-0.5">→</span>
            </div>
        </a>

        <a href="{{ route('admin.mak.index') }}" class="sim-card group flex flex-col justify-between p-5 transition hover:border-[#004282]/40">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Data MAK</p>
                    <p class="mt-2 text-3xl font-extrabold text-slate-900">{{ number_format($totalMakAkun) }}</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#EBF3FB] text-[#004282]">
                    <i data-lucide="file-spreadsheet" class="h-5 w-5"></i>
                </span>
            </div>
            <div class="mt-4 flex items-center justify-between text-xs font-medium text-slate-500">
                <span>Akun unik ({{ number_format($totalMakBaris) }} baris struktur)</span>
                <span class="text-[#08A956] transition group-hover:translate-x-0.5">→</span>
            </div>
        </a>

        <a href="{{ route('admin.indikator-pk.index') }}" class="sim-card group flex flex-col justify-between p-5 transition hover:border-[#004282]/40">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Indikator PK</p>
                    <p class="mt-2 text-3xl font-extrabold text-slate-900">{{ number_format($totalIndikatorPk) }}</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-[#08A956]">
                    <i data-lucide="target" class="h-5 w-5"></i>
                </span>
            </div>
            <div class="mt-4 flex items-center justify-between text-xs font-medium text-slate-500">
                <span>Target TA {{ $indikatorTahun }}</span>
                <span class="text-[#08A956] transition group-hover:translate-x-0.5">→</span>
            </div>
        </a>
    </div>

    {{-- Panel Jadwal Petugas Layanan Publik --}}
    <section class="sim-card p-5">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-2">
                <i data-lucide="headset" class="h-4 w-4 text-[#08A956]"></i>
                <h2 class="text-sm font-bold text-slate-900">Jadwal Petugas Layanan Publik</h2>
            </div>
            <span class="inline-flex w-fit items-center gap-1.5 rounded-full border {{ $totalJadwalAktif > 0 && $totalSynced === $totalJadwalAktif ? 'border-emerald-200 bg-emerald-50 text-[#067A4D]' : 'border-slate-200 bg-slate-50 text-slate-600' }} px-3 py-1 text-[11px] font-semibold">
                @if($totalJadwalAktif === 0)
                    Belum ada jadwal aktif (Kalender Internal SIKOM siap)
                @else
                    {{ $totalSynced }}/{{ $totalJadwalAktif }} Tersinkron ke Kalender Internal SIKOM
                @endif
            </span>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-3">
            <a href="{{ route('admin.layanan.index', 'tatap-muka') }}"
               class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-[#F5F7FA] p-4 transition hover:border-[#004282]/40 hover:bg-white">
                <div class="min-w-0">
                    <p class="text-xs font-bold text-slate-900">Layanan Tatap Muka</p>
                    <p class="mt-0.5 text-[11px] text-slate-500">Loket BBPOM Bandar Lampung</p>
                </div>
                <div class="text-right shrink-0">
                    <p class="text-lg font-extrabold text-[#004282]">{{ $jadwalCounts['tatap_muka'] }}</p>
                    <p class="text-[10.5px] font-semibold text-[#08A956]">Jadwal + Cadangan</p>
                </div>
            </a>

            <a href="{{ route('admin.layanan.index', 'cmb') }}"
               class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-[#F5F7FA] p-4 transition hover:border-[#004282]/40 hover:bg-white">
                <div class="min-w-0">
                    <p class="text-xs font-bold text-slate-900">Layanan CMB</p>
                    <p class="mt-0.5 text-[11px] text-slate-500">Pengujian &amp; Informasi Publik</p>
                </div>
                <div class="text-right shrink-0">
                    <p class="text-lg font-extrabold text-[#004282]">{{ $jadwalCounts['cmb'] }}</p>
                    <p class="text-[10.5px] font-semibold text-[#08A956]">Jadwal + Cadangan</p>
                </div>
            </a>

            <a href="{{ route('admin.layanan.index', 'mpp') }}"
               class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-[#F5F7FA] p-4 transition hover:border-[#004282]/40 hover:bg-white">
                <div class="min-w-0">
                    <p class="text-xs font-bold text-slate-900">Layanan MPP</p>
                    <p class="mt-0.5 text-[11px] text-slate-500">4 Lokasi Mal Pelayanan Publik</p>
                </div>
                <div class="text-right shrink-0">
                    <p class="text-lg font-extrabold text-[#004282]">{{ $jadwalCounts['mpp'] }}</p>
                    <p class="text-[10.5px] font-semibold text-[#08A956]">Jadwal + Cadangan</p>
                </div>
            </a>
        </div>
    </section>

    {{-- Bottom Grid: Aktivitas Terbaru + Ringkasan Akun Pengguna --}}
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        <section class="sim-card overflow-hidden lg:col-span-8">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-900">Aktivitas Terbaru</h2>
                <p class="mt-0.5 text-xs text-slate-500">Perubahan data master, jadwal layanan, dan akun pengguna terkini.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[600px] text-left text-xs">
                    <thead class="border-b border-slate-200 bg-slate-50 text-[10.5px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Waktu</th>
                            <th class="px-4 py-3">Modul</th>
                            <th class="px-4 py-3">Keterangan Aktivitas</th>
                            <th class="px-5 py-3 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($activities as $act)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3 text-slate-500 whitespace-nowrap font-mono text-[11px]">
                                    {{ $act->created_at?->format('d M, H:i') ?? '-' }}
                                </td>
                                <td class="px-4 py-3">
                                    <span class="font-semibold text-[#004282]">
                                        {{ match ($act->tabel) {
                                            'users' => 'Akun Pengguna',
                                            'sub_kegiatan' => 'Master Kegiatan',
                                            'mak_struktur', 'mak_revisi_logs' => 'Master MAK',
                                            'indikator_pk' => 'Indikator PK',
                                            'jadwal_layanan_publik', 'jadwal_layanan_riwayat' => 'Layanan Publik',
                                            default => ucfirst(str_replace('_', ' ', $act->tabel)),
                                        } }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-slate-700">
                                    {{ $act->keterangan ?: str($act->aksi)->replace('_', ' ')->title() }}
                                    <span class="block text-[10.5px] text-slate-400">Oleh: {{ $act->user?->name ?? 'Sistem' }}</span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[10.5px] font-bold text-[#067A4D]">
                                        Berhasil
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-10 text-center text-xs text-slate-500">
                                    Belum ada aktivitas perubahan yang tercatat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="sim-card flex flex-col justify-between p-5 lg:col-span-4">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Ringkasan Akun Pengguna</h2>
                <p class="mt-0.5 text-xs text-slate-500">Distribusi peran aktif di SIKOM ({{ $totalPegawaiSemua }} total akun).</p>

                <div class="mt-4 space-y-2.5">
                    @foreach($roleDistribution as $role)
                        <div class="flex items-center justify-between rounded-xl border border-slate-200 bg-[#F5F7FA] px-3.5 py-2.5 text-xs">
                            <span class="font-semibold text-slate-800">{{ $role->display_name }}</span>
                            <span class="font-bold text-[#004282] whitespace-nowrap">{{ $role->users_count }} Akun</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <a href="{{ route('admin.pegawai.index') }}"
               class="mt-5 block w-full rounded-xl border border-[#004282] bg-white py-2.5 text-center text-xs font-bold text-[#004282] transition hover:bg-[#EBF3FB]">
                Kelola Pegawai &amp; Akun
            </a>
        </section>
    </div>
</div>
@endsection
