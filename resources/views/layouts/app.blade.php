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
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
@php
    $authUser = auth()->user();
    $unreadCount = $authUser ? $authUser->unreadNotificationCount() : 0;
    $headerNotifs = $authUser
        ? \App\Models\Notifikasi::where('user_id', $authUser->id)->latest()->take(5)->get()
        : collect();
    $rkOpen = request()->routeIs('rencana-kerja.*');
    $dlOpen = request()->routeIs('dinas-luar.*');
@endphp
<body class="app-body min-h-screen bg-[#F5F7FA] text-slate-900 antialiased" x-data="{
    mobileMenu: false,
    sidebarCollapsed: false,
    notifOpen: false,
    confirmModal: { open: false, title: '', message: '', action: '', method: 'DELETE' },
    openConfirm(title, message, action, method = 'DELETE') {
        this.confirmModal = { open: true, title, message, action, method };
    }
}">
<div class="flex min-h-full">
    {{-- Mobile Backdrop --}}
    <div x-show="mobileMenu" x-cloak @click="mobileMenu = false"
         x-transition.opacity
         class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-[1px] lg:hidden"></div>

    {{-- Sidebar --}}
    <aside
        :class="[
            mobileMenu ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
            sidebarCollapsed ? 'lg:w-[74px]' : 'lg:w-[244px]'
        ]"
        class="app-sidebar fixed inset-y-0 left-0 z-50 flex w-[244px] flex-col border-r border-slate-200 bg-white transition-all duration-200 ease-out">

        {{-- Brand Header --}}
        <div class="flex h-14 items-center justify-between border-b border-slate-100 px-4">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 overflow-hidden">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#004282] text-white shadow-sm">
                    <i data-lucide="shield-check" class="h-5 w-5"></i>
                </div>
                <div x-show="!sidebarCollapsed" x-transition.opacity class="min-w-0 leading-tight">
                    <div class="truncate text-sm font-extrabold tracking-tight text-[#004282]">SIM-KENDALI</div>
                    <div class="flex items-center gap-1 truncate text-[11px] font-semibold text-[#08A956]">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#08A956]"></span>
                        Ruang Kerja Staf
                    </div>
                </div>
            </a>
            <button @click="mobileMenu = false" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 lg:hidden" aria-label="Tutup menu">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
            <button @click="sidebarCollapsed = !sidebarCollapsed"
                    class="hidden rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 lg:flex xl:hidden"
                    title="Ciutkan sidebar">
                <i data-lucide="panel-left-close" class="h-4 w-4" x-show="!sidebarCollapsed"></i>
                <i data-lucide="panel-left-open" class="h-4 w-4" x-show="sidebarCollapsed" x-cloak></i>
            </button>
        </div>

        {{-- Navigation --}}
        <nav @click="if ($event.target.closest('a')) mobileMenu = false" class="sim-scroll flex-1 space-y-5 overflow-y-auto px-3 py-4">
            <div>
                <p x-show="!sidebarCollapsed" class="mb-2 px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                    Menu Utama
                </p>
                <div class="space-y-1">
                    {{-- 1. Dashboard --}}
                    <a href="{{ route('dashboard') }}"
                       class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-[13px] font-semibold transition-colors {{ request()->routeIs('dashboard') ? 'bg-[#004282] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                       title="Dashboard">
                        <i data-lucide="layout-dashboard" class="h-[18px] w-[18px] shrink-0"></i>
                        <span x-show="!sidebarCollapsed" class="truncate">Dashboard</span>
                    </a>

                    {{-- 2. Rencana Kerja --}}
                    <div x-data="{ open: {{ $rkOpen ? 'true' : 'false' }} }">
                        <button type="button"
                                @click="sidebarCollapsed ? window.location.href='{{ route('rencana-kerja.index') }}' : open = !open"
                                class="flex w-full items-center justify-between gap-2 rounded-lg px-3 py-2.5 text-[13px] font-semibold transition-colors {{ $rkOpen ? 'bg-[#004282]/10 text-[#004282]' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                                title="Rencana Kerja">
                            <span class="flex items-center gap-3 min-w-0">
                                <i data-lucide="clipboard-list" class="h-[18px] w-[18px] shrink-0"></i>
                                <span x-show="!sidebarCollapsed" class="truncate">Rencana Kerja</span>
                            </span>
                            <i x-show="!sidebarCollapsed" data-lucide="chevron-down"
                               :class="open ? 'rotate-180' : ''"
                               class="h-4 w-4 shrink-0 text-slate-400 transition-transform"></i>
                        </button>
                        <div x-show="open && !sidebarCollapsed" x-collapse x-cloak class="mt-1 ml-4 space-y-0.5 border-l border-slate-200 pl-3">
                            <a href="{{ route('rencana-kerja.create') }}"
                               class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-[12.5px] font-medium transition-colors {{ request()->routeIs('rencana-kerja.create') ? 'bg-[#004282] text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-[#004282]' }}">
                                <i data-lucide="plus-circle" class="h-3.5 w-3.5 shrink-0"></i>
                                <span>Tambah Rencana Kerja</span>
                            </a>
                            <a href="{{ route('rencana-kerja.index') }}"
                               class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-[12.5px] font-medium transition-colors {{ request()->routeIs('rencana-kerja.index', 'rencana-kerja.show', 'rencana-kerja.edit') ? 'bg-[#004282] text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-[#004282]' }}">
                                <i data-lucide="history" class="h-3.5 w-3.5 shrink-0"></i>
                                <span>Riwayat Rencana Kerja</span>
                            </a>
                        </div>
                    </div>

                    {{-- 3. Dinas Luar --}}
                    <div x-data="{ open: {{ $dlOpen ? 'true' : 'false' }} }">
                        <button type="button"
                                @click="sidebarCollapsed ? window.location.href='{{ route('dinas-luar.jadwal-saya') }}' : open = !open"
                                class="flex w-full items-center justify-between gap-2 rounded-lg px-3 py-2.5 text-[13px] font-semibold transition-colors {{ $dlOpen ? 'bg-[#004282]/10 text-[#004282]' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                                title="Dinas Luar">
                            <span class="flex items-center gap-3 min-w-0">
                                <i data-lucide="map-pin" class="h-[18px] w-[18px] shrink-0"></i>
                                <span x-show="!sidebarCollapsed" class="truncate">Dinas Luar</span>
                            </span>
                            <i x-show="!sidebarCollapsed" data-lucide="chevron-down"
                               :class="open ? 'rotate-180' : ''"
                               class="h-4 w-4 shrink-0 text-slate-400 transition-transform"></i>
                        </button>
                        <div x-show="open && !sidebarCollapsed" x-collapse x-cloak class="mt-1 ml-4 space-y-0.5 border-l border-slate-200 pl-3">
                            <a href="{{ route('dinas-luar.create') }}"
                               class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-[12.5px] font-medium transition-colors {{ request()->routeIs('dinas-luar.create') ? 'bg-[#004282] text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-[#004282]' }}">
                                <i data-lucide="calendar-plus" class="h-3.5 w-3.5 shrink-0"></i>
                                <span>Tambah Dinas Luar</span>
                            </a>
                            <a href="{{ route('dinas-luar.jadwal-saya') }}"
                               class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-[12.5px] font-medium transition-colors {{ request()->routeIs('dinas-luar.jadwal-saya', 'dinas-luar.show', 'dinas-luar.persiapan') ? 'bg-[#004282] text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-[#004282]' }}">
                                <i data-lucide="calendar-check" class="h-3.5 w-3.5 shrink-0"></i>
                                <span>Jadwal Dinas Saya</span>
                            </a>
                            <a href="{{ route('dinas-luar.kalender-tim') }}"
                               class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-[12.5px] font-medium transition-colors {{ request()->routeIs('dinas-luar.kalender-tim') ? 'bg-[#004282] text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-[#004282]' }}">
                                <i data-lucide="calendar-days" class="h-3.5 w-3.5 shrink-0"></i>
                                <span>Kalender Dinas Tim</span>
                            </a>
                        </div>
                    </div>

                    {{-- 4. Kartu Kendali SPJ --}}
                    <a href="{{ route('spj.index') }}"
                       class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-[13px] font-semibold transition-colors {{ request()->routeIs('spj.*') ? 'bg-[#004282] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                       title="Kartu Kendali SPJ">
                        <i data-lucide="file-check-2" class="h-[18px] w-[18px] shrink-0"></i>
                        <span x-show="!sidebarCollapsed" class="truncate">Kartu Kendali SPJ</span>
                    </a>

                    {{-- 5. Rekap Triwulan & Unduh --}}
                    <a href="{{ route('rekap.index') }}"
                       class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-[13px] font-semibold transition-colors {{ request()->routeIs('rekap.*') ? 'bg-[#004282] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                       title="Rekap Triwulan & Unduh">
                        <i data-lucide="bar-chart-3" class="h-[18px] w-[18px] shrink-0"></i>
                        <span x-show="!sidebarCollapsed" class="truncate">Rekap Triwulan & Unduh</span>
                    </a>

                    {{-- 6. Notifikasi --}}
                    <a href="{{ route('notifikasi.index') }}"
                       class="flex items-center justify-between gap-2 rounded-lg px-3 py-2.5 text-[13px] font-semibold transition-colors {{ request()->routeIs('notifikasi.*') ? 'bg-[#004282] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                       title="Notifikasi">
                        <span class="flex items-center gap-3 min-w-0">
                            <i data-lucide="bell" class="h-[18px] w-[18px] shrink-0"></i>
                            <span x-show="!sidebarCollapsed" class="truncate">Notifikasi</span>
                        </span>
                        @if($unreadCount > 0)
                            <span x-show="!sidebarCollapsed"
                                  class="rounded-full px-2 py-0.5 text-[10.5px] font-bold {{ request()->routeIs('notifikasi.*') ? 'bg-white/20 text-white' : 'bg-red-500 text-white' }}">
                                {{ $unreadCount }}
                            </span>
                        @endif
                    </a>
                </div>
            </div>

            <div>
                <p x-show="!sidebarCollapsed" class="mb-2 px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                    Menu Akun
                </p>
                <a href="{{ route('profil.index') }}"
                   class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-[13px] font-semibold transition-colors {{ request()->routeIs('profil.*') ? 'bg-[#004282] text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                   title="Profil & Pengaturan">
                    <i data-lucide="user-cog" class="h-[18px] w-[18px] shrink-0"></i>
                    <span x-show="!sidebarCollapsed" class="truncate">Profil & Pengaturan</span>
                </a>
            </div>
        </nav>

        {{-- Sidebar Reminder --}}
        <div x-show="!sidebarCollapsed" class="px-3 pb-3">
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                <p class="text-[10px] font-bold uppercase tracking-wider text-[#08A956]">Perlu Tindakan</p>
                <p class="mt-1 text-xs leading-relaxed text-slate-700">
                    Baru pulang dinas? Langsung lengkapi checklist SPJ &amp; tautan Google Drive.
                </p>
                <a href="{{ route('spj.index') }}"
                   class="mt-2.5 flex w-full items-center justify-center gap-1.5 rounded-lg bg-[#08A956] px-3 py-2 text-xs font-semibold text-white transition hover:bg-[#068A45]">
                    <i data-lucide="link-2" class="h-3.5 w-3.5"></i>
                    <span>Isi Tautan Bukti SPJ</span>
                </a>
            </div>
        </div>

        {{-- User Footer Chip --}}
        <div class="border-t border-slate-100 p-3">
            <div class="flex items-center gap-2.5 rounded-lg p-1.5">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#004282]/10 text-xs font-bold text-[#004282]">
                    {{ $authUser->initials }}
                </div>
                <div x-show="!sidebarCollapsed" class="min-w-0 flex-1 leading-tight">
                    <div class="truncate text-xs font-bold text-slate-900">{{ $authUser->name }}</div>
                    <div class="truncate text-[11px] text-slate-500">{{ $authUser->kode_pegawai ?? 'STAF' }} • {{ $authUser->jabatan ?? 'PIC' }}</div>
                </div>
                <form x-show="!sidebarCollapsed" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Keluar" class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600 transition">
                        <i data-lucide="log-out" class="h-4 w-4"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Main Content Area --}}
    <div :class="sidebarCollapsed ? 'lg:pl-[74px]' : 'lg:pl-[244px]'"
         class="flex min-h-screen min-w-0 flex-1 flex-col transition-all duration-200 ease-out">

        <header class="app-topbar sticky top-0 z-30 flex h-14 items-center justify-between gap-4 border-b border-slate-200 bg-white px-4 text-slate-800 sm:px-6">
            <div class="flex min-w-0 items-center gap-3">
                <button @click="mobileMenu = true" class="rounded-lg p-2 text-slate-600 transition hover:bg-slate-100 hover:text-[#004282] lg:hidden" aria-label="Buka menu">
                    <i data-lucide="menu" class="h-5 w-5"></i>
                </button>
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5 truncate text-xs text-slate-500 sm:text-[13px]">
                        <span class="hidden font-medium sm:inline">SIM-KENDALI</span>
                        <span class="hidden text-slate-300 sm:inline">/</span>
                        <span class="truncate font-semibold text-slate-800">@yield('breadcrumb', 'Dashboard & Tugas')</span>
                    </div>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-2.5 sm:gap-3">
                <span class="hidden items-center gap-1.5 rounded-md bg-slate-50 px-2.5 py-1.5 text-xs text-slate-600 lg:flex">
                    <i data-lucide="calendar" class="h-3.5 w-3.5"></i>
                    {{ \Carbon\Carbon::today()->translatedFormat('l, d F Y') }}
                </span>

                {{-- Notification Dropdown --}}
                <div class="relative" @click.outside="notifOpen = false">
                    <button @click="notifOpen = !notifOpen" aria-label="Notifikasi" title="Notifikasi"
                            class="relative flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-50 hover:text-[#004282]">
                        <i data-lucide="bell" class="h-4 w-4"></i>
                        @if($unreadCount > 0)
                            <span class="absolute -right-1 -top-1 inline-flex h-4 min-w-[16px] items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-semibold text-white">
                                {{ $unreadCount }}
                            </span>
                        @endif
                    </button>

                    <div x-show="notifOpen" x-cloak x-transition
                         class="absolute right-0 mt-2 w-80 overflow-hidden rounded-xl border border-slate-200 bg-white text-slate-900 shadow-lg sm:w-96">
                        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                            <span class="text-xs font-bold text-slate-900">Notifikasi Terbaru</span>
                            @if($unreadCount > 0)
                                <form method="POST" action="{{ route('notifikasi.read-all') }}">
                                    @csrf
                                    <button type="submit" class="text-[11px] font-semibold text-[#004282] hover:underline">
                                        Tandai semua dibaca
                                    </button>
                                </form>
                            @endif
                        </div>
                        <div class="max-h-72 divide-y divide-slate-100 overflow-y-auto">
                            @forelse($headerNotifs as $hn)
                                <form method="POST" action="{{ route('notifikasi.read', $hn) }}">
                                    @csrf
                                    <input type="hidden" name="redirect" value="1">
                                    <button type="submit" class="flex w-full items-start gap-3 px-4 py-3 text-left transition hover:bg-slate-50 {{ $hn->is_read ? 'opacity-70' : 'bg-blue-50/40' }}">
                                        <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full {{ $hn->level === 'danger' ? 'bg-red-100 text-red-600' : ($hn->level === 'warning' ? 'bg-amber-100 text-amber-600' : ($hn->level === 'success' ? 'bg-emerald-100 text-[#08A956]' : 'bg-sky-100 text-[#004282]')) }}">
                                            <i data-lucide="{{ $hn->level === 'danger' ? 'alert-triangle' : ($hn->level === 'warning' ? 'clock' : 'bell-ring') }}" class="h-3.5 w-3.5"></i>
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-xs font-semibold text-slate-900">{{ $hn->judul }}</p>
                                            <p class="mt-0.5 line-clamp-2 text-[11.5px] text-slate-500">{{ $hn->pesan }}</p>
                                            <p class="mt-1 text-[10px] text-slate-400">{{ $hn->created_at->diffForHumans() }}</p>
                                        </div>
                                        @if(!$hn->is_read)
                                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-[#08A956]"></span>
                                        @endif
                                    </button>
                                </form>
                            @empty
                                <div class="px-4 py-8 text-center text-xs text-slate-500">
                                    Belum ada notifikasi baru.
                                </div>
                            @endforelse
                        </div>
                        <a href="{{ route('notifikasi.index') }}" class="block border-t border-slate-100 bg-slate-50 py-2.5 text-center text-xs font-semibold text-[#004282] hover:bg-slate-100">
                            Lihat Semua Notifikasi
                        </a>
                    </div>
                </div>

                <div class="flex items-center gap-2 border-l border-slate-200 pl-2.5 sm:pl-3">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#EAF2FA] text-xs font-semibold text-[#004282]">
                        {{ $authUser->initials }}
                    </div>
                    <div class="hidden min-w-0 leading-tight sm:block">
                        <p class="max-w-36 truncate text-xs font-semibold text-slate-800">{{ $authUser->name }}</p>
                        <p class="max-w-36 truncate text-[11px] text-slate-500">{{ $authUser->jabatan ?? 'Pegawai' }}</p>
                    </div>
                </div>
            </div>
        </header>

        {{-- Toast Flash Messages --}}
        @if(session('success') || $errors->any())
        <div class="mx-auto w-full max-w-[1320px] px-4 pt-4 sm:px-6">
            @if(session('success'))
                <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)"
                     x-transition
                     class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs text-emerald-800 shadow-sm">
                    <i data-lucide="check-circle-2" class="mt-0.5 h-4 w-4 shrink-0 text-[#08A956]"></i>
                    <div class="flex-1 font-medium">{{ session('success') }}</div>
                    <button @click="show = false" class="text-emerald-600 hover:text-emerald-900">
                        <i data-lucide="x" class="h-4 w-4"></i>
                    </button>
                </div>
            @endif

            @if($errors->any())
                <div x-data="{ show: true }" x-show="show" x-transition
                     class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-800 shadow-sm">
                    <i data-lucide="alert-circle" class="mt-0.5 h-4 w-4 shrink-0 text-red-600"></i>
                    <div class="flex-1">
                        <p class="font-semibold">Mohon periksa kembali isian Anda:</p>
                        <ul class="mt-1 list-disc pl-5 text-[11.5px] space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <button @click="show = false" class="text-red-500 hover:text-red-800">
                        <i data-lucide="x" class="h-4 w-4"></i>
                    </button>
                </div>
            @endif
        </div>
        @endif

        {{-- Page Body --}}
        <main class="app-main mx-auto w-full max-w-[1320px] flex-1 px-4 py-5 sm:px-6">
            @yield('content')
        </main>

        {{-- Institutional Footer --}}
        <footer class="app-footer border-t border-slate-200 bg-white px-4 py-2.5 text-center text-[11px] text-slate-500 sm:flex sm:items-center sm:justify-between sm:px-6 sm:text-left">
            <span><strong>SIM-KENDALI INFOKOM</strong> — Balai Besar Pengawas Obat dan Makanan di Bandar Lampung</span>
            <span class="mt-0.5 block sm:mt-0">Tim Informasi dan Komunikasi • TA {{ now()->year }}</span>
        </footer>
    </div>
</div>

{{-- Reusable Confirmation Modal --}}
<div x-show="confirmModal.open" x-cloak
     class="fixed inset-0 z-[70] flex items-center justify-center p-4"
     role="dialog" aria-modal="true">
    <div x-show="confirmModal.open" x-transition.opacity @click="confirmModal.open = false"
         class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
    <div x-show="confirmModal.open" x-transition
         class="relative z-10 w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
        <div class="flex items-start gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-red-100 text-red-600">
                <i data-lucide="alert-triangle" class="h-5 w-5"></i>
            </div>
            <div class="min-w-0 flex-1">
                <h3 class="text-base font-bold text-slate-900" x-text="confirmModal.title"></h3>
                <p class="mt-1.5 text-sm leading-relaxed text-slate-600" x-text="confirmModal.message"></p>
            </div>
        </div>
        <div class="mt-6 flex items-center justify-end gap-2.5">
            <button type="button" @click="confirmModal.open = false"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                Batal
            </button>
            <form :action="confirmModal.action" method="POST">
                @csrf
                <input type="hidden" name="_method" :value="confirmModal.method">
                <button type="submit"
                        class="rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white hover:bg-red-700">
                    Ya, Lanjutkan
                </button>
            </form>
        </div>
    </div>
</div>

@stack('scripts')
</body>
</html>
