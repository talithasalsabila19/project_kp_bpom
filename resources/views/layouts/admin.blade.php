<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard Admin') — {{ $settings?->nama_aplikasi ?? 'SIM-KENDALI INFOKOM' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="app-body min-h-screen bg-[#F5F7FA] text-slate-900 antialiased"
      x-data="{ mobileMenu: false, sidebarCollapsed: false }">
<div class="min-h-screen">
    <div x-show="mobileMenu" x-cloak @click="mobileMenu = false"
         x-transition.opacity
         class="fixed inset-0 z-40 bg-slate-900/45 lg:hidden"></div>

    <aside :class="[
            mobileMenu ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
            sidebarCollapsed ? 'lg:w-[76px]' : 'lg:w-[248px]'
        ]"
        class="app-sidebar fixed inset-y-0 left-0 z-50 flex w-[248px] flex-col border-r border-slate-200 bg-white transition-all duration-200">
        <div class="flex h-16 items-center justify-between border-b border-slate-200 px-4">
            <a href="{{ route('admin.dashboard') }}" class="flex min-w-0 items-center gap-2.5">
                @if($settings?->logo_url)
                    <img src="{{ $settings->logo_url }}" alt="Logo instansi" class="h-9 w-9 shrink-0 rounded-lg border border-slate-200 object-contain p-1">
                @else
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#004282] text-white">
                        <i data-lucide="shield-check" class="h-[19px] w-[19px]"></i>
                    </span>
                @endif
                <span x-show="!sidebarCollapsed" class="min-w-0 leading-tight">
                    <span class="block truncate text-[13px] font-bold text-[#004282]">{{ $settings?->nama_aplikasi ?? 'SIM-KENDALI INFOKOM' }}</span>
                    <span class="block truncate text-[11px] text-slate-500">Admin Sistem</span>
                </span>
            </a>
            <button type="button" @click="mobileMenu = false"
                    class="rounded-md p-1.5 text-slate-500 hover:bg-slate-100 lg:hidden"
                    aria-label="Tutup menu">
                <i data-lucide="x" class="h-4 w-4"></i>
            </button>
            <button type="button" @click="sidebarCollapsed = !sidebarCollapsed"
                    class="hidden rounded-md p-1.5 text-slate-500 hover:bg-slate-100 hover:text-[#004282] lg:inline-flex"
                    title="Ciutkan sidebar">
                <i data-lucide="panel-left-close" class="h-4 w-4" x-show="!sidebarCollapsed"></i>
                <i data-lucide="panel-left-open" class="h-4 w-4" x-show="sidebarCollapsed" x-cloak></i>
            </button>
        </div>

        <nav @click="if ($event.target.closest('a')) mobileMenu = false"
             class="sim-scroll flex-1 space-y-5 overflow-y-auto px-3 py-4">
            <section>
                <p x-show="!sidebarCollapsed" class="mb-2 px-2 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Ikhtisar</p>
                <a href="{{ route('admin.dashboard') }}"
                   class="admin-nav-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}"
                   title="Dashboard">
                    <i data-lucide="layout-dashboard"></i>
                    <span x-show="!sidebarCollapsed">Dashboard</span>
                </a>
            </section>

            <section>
                <p x-show="!sidebarCollapsed" class="mb-2 px-2 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Administrasi</p>
                <a href="{{ route('admin.workspace', 'users') }}"
                   class="admin-nav-link {{ request()->routeIs('admin.workspace') && request()->route('section') === 'users' ? 'is-active' : '' }}"
                   title="Manajemen Pengguna">
                    <i data-lucide="users"></i><span x-show="!sidebarCollapsed">Manajemen Pengguna</span>
                </a>
                <a href="{{ route('admin.workspace', 'employees') }}"
                   class="admin-nav-link {{ request()->route('section') === 'employees' ? 'is-active' : '' }}"
                   title="Master Pegawai">
                    <i data-lucide="contact-round"></i><span x-show="!sidebarCollapsed">Master Pegawai</span>
                </a>
                <a href="{{ route('admin.workspace', ['section' => 'master-data', 'jenis' => 'mak']) }}"
                   class="admin-nav-link {{ request()->route('section') === 'master-data' ? 'is-active' : '' }}"
                   title="Master Data">
                    <i data-lucide="database"></i><span x-show="!sidebarCollapsed">Master Data</span>
                </a>
                <div x-show="!sidebarCollapsed" class="ml-7 space-y-0.5 border-l border-slate-200 pl-3">
                    @foreach([
                        'mak' => 'Master MAK',
                        'sub_kegiatan' => 'Subkegiatan',
                        'jenis_kegiatan' => 'Jenis Kegiatan',
                        'jenis_dokumen_spj' => 'Jenis Dokumen SPJ',
                        'jenis_transportasi' => 'Jenis Transportasi',
                        'jenis_pengeluaran' => 'Jenis Pengeluaran',
                    ] as $masterType => $masterLabel)
                        <a href="{{ route('admin.workspace', ['section' => 'master-data', 'jenis' => $masterType]) }}"
                           class="block rounded-md px-2 py-1.5 text-[11px] transition {{ request()->route('section') === 'master-data' && request()->query('jenis', 'mak') === $masterType ? 'font-semibold text-[#004282]' : 'text-slate-500 hover:bg-slate-50 hover:text-[#004282]' }}">
                            {{ $masterLabel }}
                        </a>
                    @endforeach
                </div>
                <a href="{{ route('admin.workspace', 'budgets') }}"
                   class="admin-nav-link {{ request()->route('section') === 'budgets' ? 'is-active' : '' }}"
                   title="Manajemen Anggaran">
                    <i data-lucide="landmark"></i><span x-show="!sidebarCollapsed">Manajemen Anggaran</span>
                </a>
            </section>

            <section>
                <p x-show="!sidebarCollapsed" class="mb-2 px-2 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Pemantauan</p>
                <a href="{{ route('admin.workspace', 'activities') }}"
                   class="admin-nav-link {{ request()->route('section') === 'activities' ? 'is-active' : '' }}"
                   title="Monitoring Kegiatan">
                    <i data-lucide="clipboard-check"></i><span x-show="!sidebarCollapsed">Monitoring Kegiatan</span>
                </a>
                <a href="{{ route('admin.workspace', 'trips') }}"
                   class="admin-nav-link {{ request()->route('section') === 'trips' ? 'is-active' : '' }}"
                   title="Perjalanan Dinas">
                    <i data-lucide="map"></i><span x-show="!sidebarCollapsed">Perjalanan Dinas</span>
                </a>
                <a href="{{ route('admin.workspace', 'spj') }}"
                   class="admin-nav-link {{ request()->route('section') === 'spj' ? 'is-active' : '' }}"
                   title="Monitoring SPJ">
                    <i data-lucide="file-check-2"></i><span x-show="!sidebarCollapsed">Monitoring SPJ</span>
                </a>
                <a href="{{ route('admin.workspace', 'reports') }}"
                   class="admin-nav-link {{ request()->route('section') === 'reports' ? 'is-active' : '' }}"
                   title="Rekapitulasi">
                    <i data-lucide="chart-no-axes-combined"></i><span x-show="!sidebarCollapsed">Rekapitulasi</span>
                </a>
            </section>

            <section>
                <p x-show="!sidebarCollapsed" class="mb-2 px-2 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Konfigurasi</p>
                <a href="{{ route('admin.workspace', 'settings') }}"
                   class="admin-nav-link {{ request()->route('section') === 'settings' ? 'is-active' : '' }}"
                   title="Pengaturan Sistem">
                    <i data-lucide="settings-2"></i><span x-show="!sidebarCollapsed">Pengaturan Sistem</span>
                </a>
            </section>
        </nav>

        <div class="border-t border-slate-200 p-3">
            <div class="flex items-center gap-2.5">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#EAF2FA] text-xs font-semibold text-[#004282]">
                    {{ auth()->user()->initials }}
                </span>
                <div x-show="!sidebarCollapsed" class="min-w-0 flex-1">
                    <p class="truncate text-xs font-semibold text-slate-800">{{ auth()->user()->name }}</p>
                    <p class="truncate text-[11px] text-slate-500">Admin Sistem</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-md p-1.5 text-slate-500 hover:bg-red-50 hover:text-red-600"
                            title="Keluar" aria-label="Keluar">
                        <i data-lucide="log-out" class="h-4 w-4"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div :class="sidebarCollapsed ? 'lg:pl-[76px]' : 'lg:pl-[248px]'"
         class="flex min-h-screen min-w-0 flex-col transition-all duration-200">
        <header class="app-topbar sticky top-0 z-30 flex h-14 items-center justify-between border-b border-slate-200 bg-white px-4 sm:px-6">
            <div class="flex min-w-0 items-center gap-3">
                <button type="button" @click="mobileMenu = true"
                        class="rounded-md p-2 text-slate-600 hover:bg-slate-100 lg:hidden"
                        aria-label="Buka menu">
                    <i data-lucide="menu" class="h-5 w-5"></i>
                </button>
                <div class="truncate text-xs text-slate-500 sm:text-[13px]">
                    <span class="hidden sm:inline">SIM-KENDALI / </span>
                    <span class="font-semibold text-slate-800">@yield('breadcrumb', 'Dashboard')</span>
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-2.5">
                <span class="hidden items-center gap-1.5 rounded-md bg-slate-50 px-2.5 py-1.5 text-xs text-slate-600 md:flex">
                    <i data-lucide="calendar-days" class="h-3.5 w-3.5"></i>
                    {{ now()->translatedFormat('d F Y') }}
                </span>
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-[#EAF2FA] text-xs font-semibold text-[#004282] sm:hidden">
                    {{ auth()->user()->initials }}
                </span>
                <div class="hidden border-l border-slate-200 pl-3 sm:block">
                    <p class="max-w-40 truncate text-xs font-semibold text-slate-800">{{ auth()->user()->name }}</p>
                    <p class="text-[11px] text-slate-500">Admin Sistem</p>
                </div>
            </div>
        </header>

        @if(session('success') || $errors->any())
            <div class="mx-auto w-full max-w-[1440px] space-y-2 px-4 pt-4 sm:px-6">
                @if(session('success'))
                    <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                        {{ session('success') }}
                    </div>
                @endif
                @if($errors->any())
                    <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                        <p class="font-semibold">Periksa kembali data yang dimasukkan.</p>
                        <ul class="mt-1 list-disc pl-5 text-xs">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        @endif

        <main class="app-main mx-auto w-full max-w-[1440px] flex-1 px-4 sm:px-6">
            @yield('content')
        </main>
        <footer class="border-t border-slate-200 bg-white px-4 py-3 text-center text-[11px] text-slate-500 sm:px-6">
            {{ $settings?->nama_aplikasi ?? 'SIM-KENDALI INFOKOM' }} · {{ $settings?->nama_instansi ?? 'BBPOM di Bandar Lampung' }} · Tahun Anggaran {{ $settings?->tahun_anggaran_aktif ?? now()->year }}
        </footer>
    </div>
</div>

@stack('scripts')
</body>
</html>
