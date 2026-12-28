@extends('layouts.app')

@section('title', 'Dashboard Staf')
@section('breadcrumb', 'Dashboard & Tugas')

@section('content')
<div class="dashboard-page space-y-4">
    <div class="dashboard-welcome sim-card px-4 py-4 sm:px-5 sm:py-5">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="min-w-0">
                <h1 class="dashboard-title font-bold text-slate-900">
                    Selamat Datang, {{ $user->name }}
                </h1>
                <p class="mt-1 text-[13px] text-slate-500">
                    Berikut ringkasan aktivitas dan tanggung jawab Anda di Tim Infokom.
                </p>
                <div class="dashboard-meta mt-3 flex flex-wrap gap-2 text-xs text-slate-600">
                    <span class="dashboard-meta-item inline-flex items-center gap-1.5">
                        <i data-lucide="id-card" class="h-3.5 w-3.5 text-[#004282]"></i>
                        NIP: <strong class="text-slate-800">{{ $user->nip }}</strong>
                    </span>
                    <span class="dashboard-meta-item inline-flex items-center gap-1.5">
                        <i data-lucide="briefcase" class="h-3.5 w-3.5 text-[#004282]"></i>
                        {{ $user->jabatan ?? 'Staf / PIC Sub-Kegiatan' }}
                    </span>
                    <span class="dashboard-meta-item inline-flex items-center gap-1.5">
                        <i data-lucide="folder-kanban" class="h-3.5 w-3.5 text-[#08A956]"></i>
                        {{ $user->subKegiatan?->nama ?? 'Belum ditetapkan sub-kegiatan' }}
                    </span>
                    <span class="dashboard-meta-item inline-flex items-center gap-1.5 sm:hidden">
                        <i data-lucide="calendar" class="h-3.5 w-3.5 text-slate-400"></i>
                        {{ $today->translatedFormat('l, d F Y') }}
                    </span>
                </div>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <a href="{{ route('rencana-kerja.create') }}"
                   class="inline-flex items-center gap-2 rounded-lg bg-[#004282] px-3.5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-[#003163]">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    <span>Usulan Rencana Kerja</span>
                </a>
                <a href="{{ route('dinas-luar.create') }}"
                   class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                    <i data-lucide="map-pin" class="h-4 w-4 text-[#004282]"></i>
                    <span>Tambah Dinas Luar</span>
                </a>
            </div>
        </div>
    </div>

    {{-- SPJ Warning Banner (Dynamic) --}}
    @if($spjBelumLengkapCount > 0)
        @php $urgentSpj = $spjBelumLengkapList->first(); @endphp
        <div class="flex flex-col gap-3 rounded-xl border {{ $urgentSpj->level_keterlambatan === 'overdue' ? 'border-red-200 bg-red-50' : 'border-amber-200 bg-amber-50' }} p-3.5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-4">
            <div class="flex items-start gap-3">
                <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $urgentSpj->level_keterlambatan === 'overdue' ? 'bg-red-100 text-red-600' : 'bg-amber-100 text-amber-700' }}">
                    <i data-lucide="{{ $urgentSpj->level_keterlambatan === 'overdue' ? 'alert-octagon' : 'alert-triangle' }}" class="h-5 w-5"></i>
                </div>
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide {{ $urgentSpj->level_keterlambatan === 'overdue' ? 'text-red-700' : 'text-amber-800' }}">
                        Notifikasi Kelengkapan SPJ ({{ $spjBelumLengkapCount }} Aktif)
                    </p>
                    <p class="mt-0.5 text-sm font-medium text-slate-800">
                        SPJ <strong>{{ $urgentSpj->dinasLuar?->nama_kegiatan }} {{ $urgentSpj->dinasLuar?->tujuan }}</strong> belum lengkap ({{ $urgentSpj->checklist_completed_count }}/6 dokumen). Mohon lengkapi dokumen pertanggungjawaban perjalanan dinas Anda.
                    </p>
                </div>
            </div>
            <a href="{{ route('spj.show', $urgentSpj) }}"
               class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-lg {{ $urgentSpj->level_keterlambatan === 'overdue' ? 'bg-red-600 hover:bg-red-700' : 'bg-amber-600 hover:bg-amber-700' }} px-4 py-2 text-xs font-semibold text-white transition">
                <span>Lengkapi SPJ</span>
                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
            </a>
        </div>
    @endif

    {{-- 4 KPI Summary Cards --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="dashboard-stat sim-card p-4 sm:p-5">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-xs font-medium text-slate-500">Total Rencana Kerja</p>
                    <p class="mt-2 text-2xl font-bold leading-none text-slate-900">{{ $totalRencana }}</p>
                    <p class="mt-2 text-xs text-slate-500">Semua rencana atas nama Anda</p>
                </div>
                <div class="dashboard-stat-icon flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#004282]/[0.07] text-[#004282]">
                    <i data-lucide="clipboard-list" class="h-[18px] w-[18px]"></i>
                </div>
            </div>
        </div>

        <div class="dashboard-stat sim-card p-4 sm:p-5">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-xs font-medium text-slate-500">Kegiatan Selesai</p>
                    <p class="mt-2 text-2xl font-bold leading-none text-[#08A956]">{{ $kegiatanSelesai }}</p>
                    <p class="mt-2 text-xs text-slate-500">Telah dituntaskan dengan bukti</p>
                </div>
                <div class="dashboard-stat-icon flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-[#08A956]">
                    <i data-lucide="check-circle-2" class="h-[18px] w-[18px]"></i>
                </div>
            </div>
        </div>

        <div class="dashboard-stat sim-card p-4 sm:p-5">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-xs font-medium text-slate-500">Dinas Luar Mendatang</p>
                    <p class="mt-2 text-2xl font-bold leading-none text-[#004282]">{{ $dinasMendatangCount }}</p>
                    <p class="mt-2 text-xs text-slate-500">Sebagai PIC atau anggota</p>
                </div>
                <div class="dashboard-stat-icon flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-[#004282]">
                    <i data-lucide="plane-takeoff" class="h-[18px] w-[18px]"></i>
                </div>
            </div>
        </div>

        <div class="dashboard-stat sim-card p-4 sm:p-5">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-xs font-medium text-slate-500">SPJ Belum Lengkap</p>
                    <p class="mt-2 text-2xl font-bold leading-none {{ $spjBelumLengkapCount > 0 ? 'text-amber-600' : 'text-slate-900' }}">{{ $spjBelumLengkapCount }}</p>
                    <p class="mt-2 text-xs text-slate-500">Perlu kelengkapan 6 dokumen</p>
                </div>
                <div class="dashboard-stat-icon flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $spjBelumLengkapCount > 0 ? 'bg-amber-50 text-amber-600' : 'bg-slate-100 text-slate-500' }}">
                    <i data-lucide="file-warning" class="h-[18px] w-[18px]"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- Middle Grid: Jadwal Dinas Mendatang + Notifikasi Anda --}}
    <div class="grid grid-cols-1 items-stretch gap-4 lg:grid-cols-12">
        <div class="lg:col-span-8">
            {{-- Panel Jadwal Dinas Mendatang --}}
            <div class="sim-card h-full overflow-hidden">
                <div class="dashboard-panel-heading flex items-center justify-between border-b border-slate-100 px-4 py-3.5 sm:px-5">
                    <div class="flex items-center gap-2">
                        <i data-lucide="map-pin" class="h-4 w-4 text-[#004282]"></i>
                        <h2 class="text-sm font-semibold text-slate-800">Penugasan Dinas Mendatang</h2>
                    </div>
                    @if($jadwalMendatang)
                        <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $jadwalMendatang->badge_status_classes }}">
                            {{ $jadwalMendatang->label_status }}
                        </span>
                    @endif
                </div>

                @if($jadwalMendatang)
                    <div class="p-4 sm:p-5">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <h3 class="text-base font-bold text-slate-900">{{ $jadwalMendatang->nama_kegiatan }} — {{ $jadwalMendatang->tujuan }}</h3>
                                <p class="mt-1 text-xs text-slate-500">{{ $jadwalMendatang->subKegiatan?->nama ?? '-' }}</p>
                            </div>
                            <a href="{{ route('dinas-luar.show', $jadwalMendatang) }}"
                               class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-lg bg-[#004282] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#003163]">
                                <span>Lihat Detail</span>
                                <i data-lucide="external-link" class="h-3.5 w-3.5"></i>
                            </a>
                        </div>

                        <div class="dashboard-info-grid mt-4 grid grid-cols-1 gap-3 rounded-xl bg-slate-50 p-3.5 sm:grid-cols-2 lg:grid-cols-4 sm:p-4">
                            <div class="dashboard-info-item">
                                <p class="text-[11px] font-semibold uppercase text-slate-400">Tujuan</p>
                                <p class="mt-0.5 text-xs font-bold text-slate-800">{{ $jadwalMendatang->tujuan }}</p>
                            </div>
                            <div class="dashboard-info-item">
                                <p class="text-[11px] font-semibold uppercase text-slate-400">Tanggal</p>
                                <p class="mt-0.5 text-xs font-bold text-slate-800">
                                    {{ $jadwalMendatang->tanggal_berangkat->format('d M') }} – {{ $jadwalMendatang->tanggal_pulang->format('d M Y') }}
                                </p>
                            </div>
                            <div class="dashboard-info-item">
                                <p class="text-[11px] font-semibold uppercase text-slate-400">PIC / Personel</p>
                                <p class="mt-0.5 text-xs font-bold text-slate-800">
                                    {{ $jadwalMendatang->personel->pluck('name')->implode(', ') }}
                                </p>
                            </div>
                            <div class="dashboard-info-item">
                                <p class="text-[11px] font-semibold uppercase text-slate-400">Nomor Surat Tugas</p>
                                <p class="mt-0.5 text-xs font-bold {{ $jadwalMendatang->nomor_surat_tugas ? 'text-[#004282]' : 'text-amber-600' }}">
                                    {{ $jadwalMendatang->nomor_surat_tugas ?? 'Menunggu Nomor Surat' }}
                                </p>
                            </div>
                        </div>

                        {{-- Persiapan Dinas Checklist Panel --}}
                        @php $chk = $jadwalMendatang->persiapan_checklist ?? []; @endphp
                        <div class="dashboard-preparation mt-4 rounded-xl border border-emerald-200 bg-emerald-50/70 p-3.5 sm:p-4">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex items-start gap-2.5">
                                    <div class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#08A956] text-white">
                                        <i data-lucide="check-square" class="h-4 w-4"></i>
                                    </div>
                                    <div>
                                        <p class="text-xs font-bold text-emerald-900">Persiapan Dinas Luar</p>
                                        <p class="mt-0.5 text-xs text-emerald-800/90">
                                            Anda dijadwalkan mengikuti kegiatan <strong>{{ $jadwalMendatang->nama_kegiatan }}</strong> di {{ $jadwalMendatang->tujuan }} pada tanggal {{ $jadwalMendatang->tanggal_berangkat->translatedFormat('d F Y') }}.
                                        </p>
                                    </div>
                                </div>
                                <a href="{{ route('dinas-luar.persiapan', $jadwalMendatang) }}"
                                   class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-lg bg-[#08A956] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#068A45]">
                                    <span>Lihat Detail Dinas</span>
                                </a>
                            </div>
                            <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-4 text-xs">
                                @foreach(['surat_tugas' => 'Periksa Surat Tugas', 'sppd' => 'Periksa SPPD', 'konfirmasi_personel' => 'Konfirmasi personel', 'jadwal_keberangkatan' => 'Periksa keberangkatan'] as $key => $label)
                                    <div class="dashboard-check-item flex items-center gap-2 rounded-lg border border-emerald-100 bg-white/80 px-2.5 py-1.5">
                                        <i data-lucide="{{ !empty($chk[$key]) ? 'check-circle-2' : 'circle' }}"
                                           class="h-3.5 w-3.5 shrink-0 {{ !empty($chk[$key]) ? 'text-[#08A956]' : 'text-slate-400' }}"></i>
                                        <span class="{{ !empty($chk[$key]) ? 'font-medium text-emerald-900' : 'text-slate-600' }}">{{ $label }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @else
                    <div class="p-8 text-center">
                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                            <i data-lucide="calendar-off" class="h-6 w-6"></i>
                        </div>
                        <p class="mt-3 text-sm font-semibold text-slate-700">Belum ada jadwal dinas luar mendatang</p>
                        <p class="mt-1 text-xs text-slate-500">Jadwal penugasan yang melibatkan Anda (PIC atau anggota) akan muncul di sini.</p>
                        <a href="{{ route('dinas-luar.create') }}" class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-[#004282] px-4 py-2 text-xs font-semibold text-white hover:bg-[#003163]">
                            <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                            Buat Jadwal Dinas
                        </a>
                    </div>
                @endif
            </div>
        </div>

        {{-- Right Panel: Notifikasi Anda --}}
        <div class="sim-card flex flex-col overflow-hidden lg:col-span-4">
            <div class="dashboard-panel-heading flex items-center justify-between border-b border-slate-100 px-4 py-3.5 sm:px-5">
                <h2 class="text-sm font-bold text-slate-800">Notifikasi Anda</h2>
                <a href="{{ route('notifikasi.index') }}" class="text-xs font-semibold text-[#004282] hover:underline">Lihat Semua</a>
            </div>
            <div class="flex-1 space-y-2 divide-y divide-slate-100 p-3">
                @forelse($notifikasi as $notif)
                    <form method="POST" action="{{ route('notifikasi.read', $notif) }}">
                        @csrf
                        <input type="hidden" name="redirect" value="1">
                        <button type="submit" class="dashboard-notification w-full rounded-lg border p-3 text-left transition hover:shadow-sm {{ $notif->level === 'danger' ? 'border-red-200 bg-red-50/70' : ($notif->level === 'warning' ? 'border-amber-200 bg-amber-50/70' : ($notif->level === 'success' ? 'border-emerald-200 bg-emerald-50/60' : 'border-sky-200 bg-sky-50/60')) }}">
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-xs font-bold {{ $notif->level === 'danger' ? 'text-red-800' : ($notif->level === 'warning' ? 'text-amber-800' : ($notif->level === 'success' ? 'text-emerald-800' : 'text-[#004282]')) }}">
                                    {{ $notif->judul }}
                                </p>
                                @if(!$notif->is_read)
                                    <span class="h-2 w-2 shrink-0 rounded-full bg-[#08A956] mt-1"></span>
                                @endif
                            </div>
                            <p class="mt-1 line-clamp-2 text-[11.5px] text-slate-600">{{ $notif->pesan }}</p>
                            <p class="mt-1.5 text-[10px] font-medium text-slate-400">{{ $notif->created_at->diffForHumans() }}</p>
                        </button>
                    </form>
                @empty
                    <div class="py-10 text-center text-xs text-slate-500">
                        Tidak ada notifikasi saat ini.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Bottom Full-Width Table: Tugas & Progres Rencana Kerja --}}
    <div class="sim-card overflow-hidden">
        <div class="dashboard-panel-heading flex flex-col gap-2 border-b border-slate-100 px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between sm:px-5">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Tugas &amp; Progres Rencana Kerja Saya</h2>
                <p class="text-xs text-slate-500">Daftar rencana kerja pribadi terbaru beserta capaian progresnya.</p>
            </div>
            <a href="{{ route('rencana-kerja.index') }}" class="text-xs font-semibold text-[#004282] hover:underline">
                Kelola Semua Rencana Kerja →
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Nama Kegiatan</th>
                        <th class="px-4 py-3">Periode</th>
                        <th class="px-4 py-3">Target Tanggal</th>
                        <th class="px-4 py-3">Progres</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($rencanaTerbaru as $rk)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-slate-900">{{ $rk->nama_kegiatan }}</p>
                                <p class="text-[11px] text-slate-500">{{ $rk->subKegiatan?->nama ?? '-' }}</p>
                            </td>
                            <td class="px-4 py-3.5 text-slate-600">{{ $rk->label_periode }}</td>
                            <td class="px-4 py-3.5 text-slate-600">{{ $rk->tanggal_selesai->format('d M Y') }}</td>
                            <td class="px-4 py-3.5 w-44">
                                <div class="flex items-center gap-2">
                                    <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-200">
                                        <div class="h-full rounded-full {{ $rk->status_progres === 'selesai' ? 'bg-[#08A956]' : ($rk->status_progres === 'tertunda' ? 'bg-amber-500' : 'bg-[#004282]') }}"
                                             style="width: {{ $rk->progres_persen }}%"></div>
                                    </div>
                                    <span class="w-9 text-right font-semibold text-slate-700">{{ $rk->progres_persen }}%</span>
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $rk->badge_status_classes }}">
                                    {{ $rk->label_status }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('rencana-kerja.show', $rk) }}"
                                   class="inline-flex items-center gap-1 rounded-lg bg-[#004282] px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-[#003163]">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-xs text-slate-500">
                                Belum ada rencana kerja tercatat. Klik <strong>Usulan Rencana Kerja</strong> untuk mulai menambahkan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- SPJ Quick Table --}}
    @if($spjTerbaru->isNotEmpty())
        <div class="sim-card overflow-hidden">
            <div class="dashboard-panel-heading flex items-center justify-between border-b border-slate-100 px-4 py-3.5 sm:px-5">
                <h2 class="text-sm font-bold text-slate-900">Ringkasan Kartu Kendali SPJ Terbaru</h2>
                <a href="{{ route('spj.index') }}" class="text-xs font-semibold text-[#004282] hover:underline">Lihat Semua SPJ →</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-left text-xs">
                    <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kegiatan &amp; Tujuan</th>
                            <th class="px-4 py-3">Tenggat SPJ</th>
                            <th class="px-4 py-3">Progress Dokumen</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($spjTerbaru as $spj)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3">
                                    <p class="font-semibold text-slate-900">{{ $spj->dinasLuar?->nama_kegiatan }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $spj->dinasLuar?->tujuan }} — {{ $spj->kode_spj }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="font-medium {{ $spj->level_keterlambatan === 'overdue' ? 'text-red-600' : ($spj->level_keterlambatan === 'peringatan' ? 'text-amber-600' : 'text-slate-700') }}">
                                        {{ $spj->tenggat_spj->format('d M Y') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 w-44">
                                    <div class="flex items-center gap-2">
                                        <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-200">
                                            <div class="h-full rounded-full {{ $spj->checklist_completed_count === 6 ? 'bg-[#08A956]' : ($spj->level_keterlambatan === 'overdue' ? 'bg-red-500' : 'bg-[#004282]') }}"
                                                 style="width: {{ $spj->checklist_percent }}%"></div>
                                        </div>
                                        <span class="text-[11px] font-semibold text-slate-700">{{ $spj->checklist_completed_count }}/6</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $spj->badge_status_classes }}">
                                        {{ $spj->label_status }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('spj.show', $spj) }}"
                                       class="inline-flex rounded-lg {{ $spj->status === 'selesai_tu' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-[#004282] hover:bg-[#003163]' }} px-3 py-1.5 text-[11px] font-semibold text-white">
                                        {{ $spj->status === 'selesai_tu' ? 'Lihat Arsip' : 'Lengkapi SPJ' }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
