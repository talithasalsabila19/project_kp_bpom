<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — SIKOM Admin Sistem</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $adminUser = auth()->user();
    $masterOpen = request()->routeIs('admin.pegawai.*', 'admin.sub-kegiatan.*', 'admin.mak.*', 'admin.indikator-pk.*');
    $layananOpen = request()->routeIs('admin.layanan.*');
    $currentLayanan = request()->route('jenis');
@endphp
<body class="min-h-screen bg-[#F5F7FA] text-slate-900 antialiased"
      x-data="{
          mobileMenu: false,
          sidebarCollapsed: false,
          confirmModal: { open: false, title: '', message: '', action: '', method: 'DELETE' },
          openConfirm(title, message, action, method = 'DELETE') {
              this.confirmModal = { open: true, title, message, action, method };
              this.$nextTick(() => window.lucideRefresh && window.lucideRefresh());
          }
      }">
<div class="flex min-h-screen">
    {{-- Mobile Backdrop --}}
    <div x-show="mobileMenu" x-cloak @click="mobileMenu = false"
         x-transition.opacity
         class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-[1px] lg:hidden"></div>

    {{-- Sidebar --}}
    <aside :class="[
            mobileMenu ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
            sidebarCollapsed ? 'lg:w-[74px]' : 'lg:w-[248px]'
        ]"
        class="fixed inset-y-0 left-0 z-50 flex w-[248px] flex-col border-r border-slate-200 bg-white transition-all duration-200 ease-out">

        {{-- Brand --}}
        <div class="flex h-16 items-center justify-between border-b border-slate-100 px-4">
            <a href="{{ route('admin.dashboard') }}" class="flex min-w-0 items-center gap-2.5">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-white shadow-sm"
                      style="background: linear-gradient(135deg, #004282 0%, #067A4D 100%);">
                    <i data-lucide="shield-check" class="h-5 w-5"></i>
                </span>
                <span x-show="!sidebarCollapsed" class="min-w-0 leading-tight">
                    <span class="block text-[14px] font-extrabold tracking-tight text-slate-900">SIKOM</span>
                    <span class="mt-0.5 inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-[#067A4D]">
                        Admin Sistem
                    </span>
                </span>
            </a>
            <button type="button" @click="mobileMenu = false"
                    class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 lg:hidden" aria-label="Tutup menu">
                <i data-lucide="x" class="h-4 w-4"></i>
            </button>
            <button type="button" @click="sidebarCollapsed = !sidebarCollapsed"
                    class="hidden rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-[#004282] lg:inline-flex xl:hidden"
                    title="Ciutkan sidebar">
                <i data-lucide="panel-left-close" class="h-4 w-4" x-show="!sidebarCollapsed"></i>
                <i data-lucide="panel-left-open" class="h-4 w-4" x-show="sidebarCollapsed" x-cloak></i>
            </button>
        </div>

        {{-- Navigation --}}
        <nav class="sim-scroll flex-1 overflow-y-auto px-3 py-4 space-y-1.5">
            <p x-show="!sidebarCollapsed" class="mb-2 px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                Navigasi Utama
            </p>

            {{-- 1. Dashboard --}}
            <a href="{{ route('admin.dashboard') }}"
               class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-[12.5px] font-semibold transition {{ request()->routeIs('admin.dashboard') ? 'text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
               @if(request()->routeIs('admin.dashboard')) style="background: linear-gradient(90deg, #004282 0%, #067A4D 100%);" @endif
               title="Dashboard">
                <i data-lucide="layout-dashboard" class="h-[18px] w-[18px] shrink-0"></i>
                <span x-show="!sidebarCollapsed" class="truncate">Dashboard</span>
            </a>

            {{-- 2. Master --}}
            <div x-data="{ open: {{ $masterOpen ? 'true' : 'false' }} }">
                <button type="button"
                        @click="sidebarCollapsed ? window.location.href='{{ route('admin.pegawai.index') }}' : open = !open"
                        class="flex w-full items-center justify-between gap-2 rounded-lg px-3 py-2.5 text-[12.5px] font-semibold transition {{ $masterOpen ? 'bg-[#EBF3FB] text-[#004282]' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                        title="Master">
                    <span class="flex min-w-0 items-center gap-3">
                        <i data-lucide="database" class="h-[18px] w-[18px] shrink-0"></i>
                        <span x-show="!sidebarCollapsed" class="truncate">Master</span>
                    </span>
                    <i x-show="!sidebarCollapsed" data-lucide="chevron-down"
                       :class="open ? 'rotate-180' : ''"
                       class="h-4 w-4 shrink-0 text-slate-400 transition-transform"></i>
                </button>
                <div x-show="open && !sidebarCollapsed" x-cloak class="mt-1 ml-4 space-y-0.5 border-l border-slate-200 pl-2.5">
                    @php
                        $masterLinks = [
                            ['route' => 'admin.pegawai.index', 'match' => 'admin.pegawai.*', 'label' => 'Master Pegawai'],
                            ['route' => 'admin.sub-kegiatan.index', 'match' => 'admin.sub-kegiatan.*', 'label' => 'Master Sub-Kegiatan'],
                            ['route' => 'admin.mak.index', 'match' => 'admin.mak.*', 'label' => 'Master MAK'],
                            ['route' => 'admin.indikator-pk.index', 'match' => 'admin.indikator-pk.*', 'label' => 'Master Indikator Perjanjian Kinerja'],
                        ];
                    @endphp
                    @foreach($masterLinks as $ml)
                        @php $isAct = request()->routeIs($ml['match']); @endphp
                        <a href="{{ route($ml['route']) }}"
                           class="block rounded-lg px-3 py-2 text-[12px] font-semibold leading-snug transition {{ $isAct ? 'text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-[#004282]' }}"
                           @if($isAct) style="background: linear-gradient(90deg, #004282 0%, #067A4D 100%);" @endif>
                            {{ $ml['label'] }}
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- 3. Layanan Publik --}}
            <div x-data="{ open: {{ $layananOpen ? 'true' : 'false' }} }">
                <button type="button"
                        @click="sidebarCollapsed ? window.location.href='{{ route('admin.layanan.index', 'tatap-muka') }}' : open = !open"
                        class="flex w-full items-center justify-between gap-2 rounded-lg px-3 py-2.5 text-[12.5px] font-semibold transition {{ $layananOpen ? 'bg-[#EBF3FB] text-[#004282]' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                        title="Layanan Publik">
                    <span class="flex min-w-0 items-center gap-3">
                        <i data-lucide="headset" class="h-[18px] w-[18px] shrink-0"></i>
                        <span x-show="!sidebarCollapsed" class="truncate">Layanan Publik</span>
                    </span>
                    <i x-show="!sidebarCollapsed" data-lucide="chevron-down"
                       :class="open ? 'rotate-180' : ''"
                       class="h-4 w-4 shrink-0 text-slate-400 transition-transform"></i>
                </button>
                <div x-show="open && !sidebarCollapsed" x-cloak class="mt-1 ml-4 space-y-0.5 border-l border-slate-200 pl-2.5">
                    @foreach([
                        'tatap-muka' => 'Petugas Layanan Tatap Muka',
                        'cmb' => 'Petugas Layanan CMB',
                        'mpp' => 'Petugas Layanan MPP',
                    ] as $slug => $label)
                        @php $isAct = $layananOpen && $currentLayanan === $slug; @endphp
                        <a href="{{ route('admin.layanan.index', $slug) }}"
                           class="block rounded-lg px-3 py-2 text-[12px] font-semibold leading-snug transition {{ $isAct ? 'text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100 hover:text-[#004282]' }}"
                           @if($isAct) style="background: linear-gradient(90deg, #004282 0%, #067A4D 100%);" @endif>
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>
        </nav>

        {{-- 4. Footer: Profil Admin + Logout --}}
        <div class="border-t border-slate-200 p-3">
            <div class="flex items-center gap-2 rounded-xl p-1.5 {{ request()->routeIs('admin.profil.*') ? 'bg-[#EBF3FB]' : 'hover:bg-slate-50' }}">
                <a href="{{ route('admin.profil.index') }}" class="flex min-w-0 flex-1 items-center gap-2.5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full {{ request()->routeIs('admin.profil.*') ? 'bg-[#004282] text-white' : 'bg-[#EBF3FB] text-[#004282]' }} text-xs font-extrabold">
                        {{ $adminUser->initials }}
                    </span>
                    <span x-show="!sidebarCollapsed" class="min-w-0 leading-tight">
                        <span class="block truncate text-xs font-bold text-slate-900">Admin Sistem</span>
                        <span class="block truncate text-[11px] text-slate-500">Profil Akun</span>
                    </span>
                </a>
                <form x-show="!sidebarCollapsed" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Keluar" aria-label="Keluar"
                            class="rounded-lg p-1.5 text-slate-500 transition hover:bg-red-50 hover:text-red-600">
                        <i data-lucide="log-out" class="h-4 w-4"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Main Column --}}
    <div :class="sidebarCollapsed ? 'lg:pl-[74px]' : 'lg:pl-[248px]'"
         class="flex min-h-screen min-w-0 flex-1 flex-col transition-all duration-200 ease-out">

        {{-- Blue-to-Green Gradient Header Bar (matching prototype) --}}
        <header class="sticky top-0 z-30 flex h-14 items-center justify-between gap-4 px-4 text-white shadow-sm sm:px-6"
                style="background: linear-gradient(90deg, #004282 0%, #005882 55%, #067A4D 100%);">
            <div class="flex min-w-0 items-center gap-3">
                <button type="button" @click="mobileMenu = true"
                        class="rounded-lg p-1.5 text-white/90 hover:bg-white/15 lg:hidden" aria-label="Buka menu">
                    <i data-lucide="menu" class="h-5 w-5"></i>
                </button>
                <div class="truncate text-xs text-blue-100 sm:text-[13px]">
                    @yield('breadcrumb', 'SIKOM / Dashboard')
                </div>
            </div>
            <div class="hidden shrink-0 items-center sm:flex">
                @hasSection('header_badge')
                    @yield('header_badge')
                @else
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[11px] font-semibold text-white backdrop-blur-sm">
                        <i data-lucide="shield-check" class="h-3.5 w-3.5"></i>
                        Admin Sistem SIKOM
                    </span>
                @endif
            </div>
        </header>

        {{-- Flash Feedback --}}
        @if(session('success') || $errors->any())
            <div class="mx-auto w-full max-w-[1360px] space-y-2 px-4 pt-4 sm:px-6">
                @if(session('success'))
                    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)"
                         class="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800 shadow-sm" role="status">
                        <i data-lucide="check-circle-2" class="mt-0.5 h-4 w-4 shrink-0 text-[#08A956]"></i>
                        <span class="flex-1">{{ session('success') }}</span>
                        <button type="button" @click="show = false" class="text-emerald-600 hover:text-emerald-900">
                            <i data-lucide="x" class="h-4 w-4"></i>
                        </button>
                    </div>
                @endif

                @if($errors->any())
                    <div x-data="{ show: true }" x-show="show"
                         class="flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-800 shadow-sm" role="alert">
                        <i data-lucide="alert-circle" class="mt-0.5 h-4 w-4 shrink-0 text-red-600"></i>
                        <div class="flex-1">
                            <p class="font-bold">Terjadi kesalahan validasi:</p>
                            <ul class="mt-1 list-disc pl-4 space-y-0.5">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                        <button type="button" @click="show = false" class="text-red-500 hover:text-red-800">
                            <i data-lucide="x" class="h-4 w-4"></i>
                        </button>
                    </div>
                @endif
            </div>
        @endif

        <main class="mx-auto w-full max-w-[1360px] flex-1 px-4 py-6 sm:px-6">
            @yield('content')
        </main>
    </div>
</div>

{{-- Shared Delete Confirmation Modal (matching prototype) --}}
<div x-show="confirmModal.open" x-cloak class="fixed inset-0 z-[80] flex items-center justify-center p-4" role="dialog" aria-modal="true">
    <div x-show="confirmModal.open" x-transition.opacity @click="confirmModal.open = false"
         class="fixed inset-0 bg-slate-900/45 backdrop-blur-[1px]"></div>
    <div x-show="confirmModal.open" x-transition
         class="relative z-10 w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
        <div class="flex items-start gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-red-50 text-red-600">
                <i data-lucide="alert-triangle" class="h-5 w-5"></i>
            </span>
            <div class="min-w-0 flex-1">
                <h3 class="text-base font-bold text-slate-900" x-text="confirmModal.title"></h3>
                <p class="mt-1.5 text-xs leading-relaxed text-slate-600" x-text="confirmModal.message"></p>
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
                    Ya, Hapus
                </button>
            </form>
        </div>
    </div>
</div>

@stack('scripts')
</body>
</html>
