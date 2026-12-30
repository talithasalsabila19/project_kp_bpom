<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — SIM-KENDALI INFOKOM</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .ketua-shell {
            font-family: 'Plus Jakarta Sans', 'Inter', ui-sans-serif, system-ui, -apple-system, sans-serif;
            color: #263445;
            background-color: #F5F7FA;
        }
        .ketua-shell .font-headline,
        .ketua-shell .font-display {
            font-family: 'Plus Jakarta Sans', 'Inter', ui-sans-serif, system-ui, -apple-system, sans-serif;
        }
        .material-symbols-outlined {
            display: inline-block;
            width: 1em;
            height: 1em;
            line-height: 1 !important;
            box-sizing: content-box;
            overflow: hidden;
            white-space: nowrap;
            direction: ltr;
            vertical-align: middle;
        }
        [hidden] { display: none !important; }
    </style>
    @stack('head')
</head>
@php
    $ketuaUser = auth()->user();
    $settings = \App\Models\AdminSystemSetting::query()->first();
    $activeYear = $settings?->tahun_anggaran_aktif ?? (int) now()->year;
    $spjBadgeCount = \App\Models\KartuKendaliSpj::query()
        ->whereIn('status', ['menunggu_kelengkapan', 'dalam_proses', 'revisi_berkas'])
        ->count();
    $layananActive = request()->routeIs('ketua.layanan.*');
    $currentLayanan = request()->route('jenis');
    $mppCount = 4;
@endphp
<body class="ketua-shell min-h-screen bg-[#F0F0F6] text-[#1A1C20] antialiased"
      x-data="{ mobileMenu: false }">
<div class="min-h-screen flex bg-[#F0F0F6]">

    {{-- Mobile Backdrop --}}
    <div x-show="mobileMenu" x-cloak @click="mobileMenu = false"
         x-transition.opacity
         class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-[1px] lg:hidden"></div>

    {{-- Persistent Left Sidebar Ketua Tim (Biru + Hijau BPOM) --}}
    <aside :class="mobileMenu ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
           class="fixed inset-y-0 left-0 z-50 w-64 shrink-0 bg-white border-r border-[#C3C6D2] flex flex-col justify-between p-4 transition-transform duration-200 ease-out lg:static">
        <div class="flex flex-col gap-6 overflow-y-auto sim-scroll">
            {{-- Brand --}}
            <div class="flex items-center justify-between gap-2 px-1">
                <a href="{{ route('ketua.dashboard') }}" class="flex items-center gap-2 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-[#004282] to-[#006D35] text-white flex items-center justify-center shrink-0 ring-2 ring-[#08A956]/40">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">verified_user</span>
                    </div>
                    <div class="flex flex-col min-w-0">
                        <span class="font-headline text-[16px] font-bold text-[#1A1C20] leading-tight truncate">SIM-KENDALI</span>
                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-[#C4FFCC] text-[#00210C] text-[11px] font-semibold w-fit mt-0.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#006D35] inline-block"></span>
                            Ketua Tim Infokom
                        </span>
                    </div>
                </a>
                <button type="button" @click="mobileMenu = false"
                        class="rounded-lg p-1.5 text-[#424750] hover:bg-[#F0F0F6] lg:hidden" aria-label="Tutup menu">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>

            {{-- Navigation --}}
            <div class="flex flex-col gap-1">
                <span class="px-2 text-[11px] font-semibold tracking-wide text-[#424750] uppercase">MENU KETUA TIM</span>
                <nav aria-label="Menu Utama Ketua Tim" class="flex flex-col gap-1 mt-1">
                    @php
                        $navClass = fn (bool $active) => $active
                            ? 'flex items-center gap-2.5 px-2.5 py-2 rounded-lg bg-gradient-to-r from-[#004282] to-[#006D35] text-white text-[13px] font-semibold shadow-sm'
                            : 'flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-[#424750] hover:bg-[#F0F0F6] hover:text-[#1A1C20] text-[13px] font-semibold transition-colors';
                    @endphp

                    <a href="{{ route('ketua.dashboard') }}" class="{{ $navClass(request()->routeIs('ketua.dashboard')) }}">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">dashboard</span>
                        <span>Dashboard</span>
                    </a>

                    <a href="{{ route('ketua.rencana-kerja.index') }}" class="{{ $navClass(request()->routeIs('ketua.rencana-kerja.*')) }}">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">assignment</span>
                        <span>Rencana Kerja</span>
                    </a>

                    <a href="{{ route('ketua.dinas-luar.index') }}" class="{{ $navClass(request()->routeIs('ketua.dinas-luar.*')) }}">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">flight_takeoff</span>
                        <span>Dinas Luar</span>
                    </a>

                    {{-- Layanan Publik with sub-items --}}
                    <div>
                        <a href="{{ route('ketua.layanan.index', 'tatap-muka') }}" class="{{ $navClass($layananActive) }}">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">support_agent</span>
                            <span>Layanan Publik</span>
                        </a>
                        @if($layananActive)
                            <div class="mt-1 ml-3 pl-2.5 border-l border-[#C3C6D2] flex flex-col gap-0.5">
                                <a href="{{ route('ketua.layanan.index', 'tatap-muka') }}"
                                   class="flex items-center justify-between px-2.5 py-1.5 rounded text-[12px] font-semibold transition-colors {{ $currentLayanan === 'tatap-muka' ? 'bg-[#D5E3FF] text-[#001B3C]' : 'text-[#424750] hover:bg-[#F0F0F6]' }}">
                                    <span>Petugas Layanan Tatap Muka</span>
                                </a>
                                <a href="{{ route('ketua.layanan.index', 'cmb') }}"
                                   class="flex items-center justify-between px-2.5 py-1.5 rounded text-[12px] font-semibold transition-colors {{ $currentLayanan === 'cmb' ? 'bg-[#D5E3FF] text-[#001B3C]' : 'text-[#424750] hover:bg-[#F0F0F6]' }}">
                                    <span>Petugas Layanan CMB</span>
                                </a>
                                <a href="{{ route('ketua.layanan.index', 'mpp') }}"
                                   class="flex items-center justify-between px-2.5 py-1.5 rounded text-[12px] font-semibold transition-colors {{ $currentLayanan === 'mpp' ? 'bg-[#D5E3FF] text-[#001B3C]' : 'text-[#424750] hover:bg-[#F0F0F6]' }}">
                                    <span>Petugas Layanan MPP</span>
                                    <span class="px-1.5 py-0.2 rounded-full bg-[#004282] text-white font-mono text-[11px]">{{ $mppCount }}</span>
                                </a>
                            </div>
                        @endif
                    </div>

                    <a href="{{ route('ketua.spj.index') }}" class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-lg text-[13px] font-semibold transition-colors {{ request()->routeIs('ketua.spj.*') ? 'bg-gradient-to-r from-[#004282] to-[#006D35] text-white shadow-sm' : 'text-[#424750] hover:bg-[#F0F0F6] hover:text-[#1A1C20]' }}">
                        <span class="flex items-center gap-2.5">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">fact_check</span>
                            <span>Kartu Kendali SPJ</span>
                        </span>
                        @if($spjBadgeCount > 0)
                            <span class="px-1.5 py-0.5 rounded-full {{ request()->routeIs('ketua.spj.*') ? 'bg-white/20 text-white' : 'bg-[#FFDAD6] text-[#410002]' }} font-mono text-[11px]">{{ $spjBadgeCount }}</span>
                        @endif
                    </a>

                    <a href="{{ route('ketua.anggaran.index') }}" class="{{ $navClass(request()->routeIs('ketua.anggaran.*')) }}">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">monitoring</span>
                        <span>Pemantauan Anggaran</span>
                    </a>

                    <a href="{{ route('ketua.rekap.index') }}" class="{{ $navClass(request()->routeIs('ketua.rekap.*')) }}">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">summarize</span>
                        <span>Rekap Kegiatan</span>
                    </a>
                </nav>
            </div>

            {{-- Contextual Sidebar Card --}}
            @hasSection('sidebar_card')
                @yield('sidebar_card')
            @else
                <div class="p-3 rounded-xl bg-[#C4FFCC]/40 border border-[#006D35]/30 flex flex-col gap-2">
                    <span class="text-[11px] font-bold tracking-wide text-[#006D35] uppercase">SINKRONISASI PERAN</span>
                    <p class="text-[13px] leading-snug text-[#424750]">Pantau realisasi anggaran &amp; SPJ yang diverifikasi Admin Keuangan.</p>
                    <a href="{{ route('ketua.anggaran.index') }}"
                       class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#08A956] px-3 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-[#068A45]">
                        <span class="material-symbols-outlined text-[15px]" aria-hidden="true">monitoring</span>
                        <span>Pemantauan Anggaran</span>
                    </a>
                </div>
            @endif
        </div>

        {{-- Sidebar Footer --}}
        <div class="pt-4 mt-4 border-t border-[#C3C6D2] flex items-center justify-between gap-2">
            <a href="{{ route('ketua.profil.index') }}" class="flex items-center gap-2.5 min-w-0 rounded-lg p-1 -m-1 hover:bg-[#F0F0F6] transition-colors flex-1">
                <div class="w-9 h-9 rounded-full bg-[#D5E3FF] text-[#001B3C] flex items-center justify-center shrink-0">
                    <span class="text-[13px] font-bold">{{ $ketuaUser?->initials ?? 'KT' }}</span>
                </div>
                <div class="flex flex-col min-w-0">
                    <span class="text-[13px] font-semibold text-[#1A1C20] truncate">{{ $ketuaUser?->name ?? 'Ketua Tim Infokom' }}</span>
                    <span class="text-[11px] font-medium text-[#424750] truncate">Tahun Anggaran {{ $activeYear }}</span>
                </div>
            </a>
            <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                @csrf
                <button type="submit" title="Keluar / Ganti Peran"
                        class="p-1.5 rounded-lg text-[#424750] hover:bg-[#F0F0F6] hover:text-[#004282] transition-colors">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">logout</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Main Content Area --}}
    <div class="flex-1 flex flex-col min-w-0">
        {{-- Top Header Biru+Hijau BPOM --}}
        <header class="bg-gradient-to-r from-[#004282] via-[#004282] to-[#006D35] text-white border-b-2 border-[#08A956] px-4 sm:px-6 py-3.5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" @click="mobileMenu = true"
                        class="rounded-lg p-1.5 text-white/90 hover:bg-white/15 lg:hidden" aria-label="Buka menu">
                    <span class="material-symbols-outlined text-[20px]">menu</span>
                </button>
                <div class="flex items-center gap-1.5 text-[13px] font-semibold text-[#D5E3FF] min-w-0 truncate">
                    @yield('breadcrumb')
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                @hasSection('topbar_right')
                    @yield('topbar_right')
                @else
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded bg-white/15 text-white text-[12px] font-semibold">
                        <span class="material-symbols-outlined text-[15px]" aria-hidden="true">verified_user</span>
                        <span class="tabular-nums">Kendali Internal TA {{ $activeYear }}</span>
                    </span>
                @endif
            </div>
        </header>

        {{-- Main Body --}}
        <main class="p-4 sm:p-6 flex flex-col gap-6 max-w-7xl w-full mx-auto">
            @if(session('success'))
                <div class="flex items-center gap-2.5 rounded-xl border border-[#006D35]/30 bg-[#C4FFCC] px-4 py-3 text-[13px] font-semibold text-[#00210C]">
                    <span class="material-symbols-outlined text-[18px] text-[#006D35]">check_circle</span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="flex items-center gap-2.5 rounded-xl border border-[#BA1A1A]/30 bg-[#FFDAD6] px-4 py-3 text-[13px] font-semibold text-[#410002]">
                    <span class="material-symbols-outlined text-[18px] text-[#BA1A1A]">error</span>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="flex items-start gap-2.5 rounded-xl border border-[#BA1A1A]/30 bg-[#FFDAD6] px-4 py-3 text-[13px] font-semibold text-[#410002]">
                    <span class="material-symbols-outlined text-[18px] text-[#BA1A1A] mt-0.5">warning</span>
                    <div>
                        <p>Periksa kembali isian Anda:</p>
                        <ul class="list-disc list-inside font-normal text-[12px] mt-1">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

@stack('scripts')
</body>
</html>
