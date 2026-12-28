<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — SIM-KENDALI INFOKOM</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative min-h-screen w-full overflow-x-hidden bg-[#002855] flex items-center justify-center p-4 sm:p-6">
    {{-- Full-screen Background Image (z-0 so it is NEVER hidden behind body background!) --}}
    <img src="{{ asset('images/gedung-bbpom-lampung.jpg') }}"
         alt="Gedung Mandawasa BBPOM di Bandar Lampung"
         class="fixed inset-0 z-0 h-full w-full object-cover object-center select-none pointer-events-none">

    {{-- Smooth Translucent Blue-to-Green Overlay matching prototype --}}
    <div class="fixed inset-0 z-10 pointer-events-none"
         style="background: rgba(0, 42, 82, 0.62); backdrop-filter: blur(1px);"></div>

    {{-- Main Split Login Card --}}
    <div class="auth-card relative z-20 grid w-full max-w-[760px] grid-cols-1 overflow-visible rounded-xl bg-white ring-1 ring-white/25 md:grid-cols-12"
         x-data="{
            showPw: false,
            forgotOpen: false,
            roleOpen: false,
            selectedRole: 'staff',
            roles: [
                { id: 'admin_sistem', title: 'Admin Sistem — Pengelolaan Aplikasi', desc: 'Manajemen akun, pegawai, master data, anggaran & monitoring' },
                { id: 'ketua_tim', title: 'Ketua Tim / Pimpinan — Dashboard Eksekutif', desc: 'Monitoring pagu, ACC rencana kerja & validasi jadwal' },
                { id: 'admin_keuangan', title: 'Admin Keuangan Internal — Pagu & Verifikasi SPJ', desc: 'Master pagu, pembayaran & verifikasi SPJ final' },
                { id: 'staff', title: 'PIC / Staf Infokom — Portal Kerja Staf', desc: 'Rencana kerja, dinas luar, kelengkapan SPJ & arsip Drive' },
                { id: 'persuratan', title: 'Petugas Persuratan — Input Nomor ST & SPPD', desc: 'Penerbitan nomor surat tugas & dokumen perjalanan' }
            ],
            get activeRole() {
                return this.roles.find(r => r.id === this.selectedRole) || this.roles[2];
            }
         }">

        {{-- Left Brand Panel --}}
        <div class="relative flex flex-col justify-between overflow-hidden rounded-t-xl bg-[#004282] p-7 text-white md:col-span-5 md:rounded-l-xl md:rounded-tr-none">

            <div class="relative z-10">
                <div class="flex items-center gap-2.5">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-[#004282] shadow-sm">
                        <i data-lucide="shield-check" class="h-5 w-5"></i>
                    </div>
                    <div class="leading-tight">
                        <p class="text-[13px] font-extrabold tracking-tight text-white">SIM-KENDALI INFOKOM</p>
                        <p class="flex items-center gap-1 text-[10.5px] font-medium text-blue-100">
                            <span class="h-1.5 w-1.5 rounded-full bg-[#08A956]"></span>
                            BBPOM di Bandar Lampung
                        </p>
                    </div>
                </div>

                <h1 class="mt-7 text-[22px] font-extrabold leading-[1.25] tracking-tight text-white">
                    Sistem Kartu Kendali Operasional &amp; Anggaran Internal
                </h1>
                <p class="mt-3 text-[11.5px] leading-[1.55] text-blue-100/90">
                    Pusat pemantauan rencana kerja, jadwal dinas luar personel, kelengkapan SPJ pasca-dinas, serta estimasi sisa pagu sub-kegiatan Tim Infokom.
                </p>
            </div>

            <div class="relative z-10 mt-8 rounded-xl border border-white/15 bg-white/10 p-3.5 backdrop-blur-sm">
                <p class="text-[9.5px] font-bold uppercase tracking-wider text-blue-100">Batasan Sistem Internal</p>
                <p class="mt-1 text-[10.5px] leading-[1.5] text-blue-50/90">
                    Aplikasi ini merupakan alat bantu monitoring internal tim dan bukan pengganti aplikasi resmi SAKTI / OM-SPAN maupun SRIKANDI.
                </p>
            </div>
        </div>

        {{-- Right Login Form Panel --}}
        <div class="flex flex-col justify-center rounded-b-xl bg-white p-7 md:col-span-7 md:rounded-b-none md:rounded-r-xl sm:p-8">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[10.5px] font-semibold text-[#08A956]">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#08A956]"></span>
                    Portal Resmi Tim Infokom • TA 2027
                </span>
                <h2 class="mt-2.5 text-[20px] font-extrabold tracking-tight text-slate-900">Masuk ke SIM-KENDALI INFOKOM</h2>
                <p class="mt-1 text-[11.5px] leading-relaxed text-slate-500">
                    Gunakan NIP atau email dinas yang terdaftar. Hak akses ditentukan oleh role pada akun Anda.
                </p>
            </div>

            @if(session('success'))
                <div class="mt-3.5 flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-[11.5px] font-medium text-emerald-800">
                    <i data-lucide="check-circle-2" class="h-4 w-4 shrink-0 text-[#08A956]"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="mt-3.5 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[11.5px] font-medium text-red-700">
                    <i data-lucide="alert-circle" class="mt-0.5 h-4 w-4 shrink-0 text-red-600"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" class="mt-4 space-y-3.5">
                @csrf

                <div>
                    <label for="identity" class="mb-1 block text-[11.5px] font-semibold text-slate-700">NIP atau Email Dinas</label>
                    <input id="identity" name="identity" type="text" required autofocus
                           value="{{ old('identity') }}"
                           placeholder="nama@pom.go.id atau NIP"
                           class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-[13px] text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-[#004282] focus:ring-2 focus:ring-[#004282]/15">
                </div>

                <div>
                    <div class="mb-1 flex items-center justify-between">
                        <label for="password" class="text-[11.5px] font-semibold text-slate-700">Kata Sandi</label>
                        <button type="button" @click="forgotOpen = true" class="text-[11px] font-semibold text-[#004282] hover:underline">
                            Lupa kata sandi?
                        </button>
                    </div>
                    <div class="relative">
                        <input id="password" name="password" :type="showPw ? 'text' : 'password'" required
                               placeholder="Masukkan kata sandi"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 pr-10 text-[13px] text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-[#004282] focus:ring-2 focus:ring-[#004282]/15">
                        <button type="button" @click="showPw = !showPw"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded p-1 text-slate-400 hover:text-slate-700"
                                aria-label="Tampilkan kata sandi">
                            <i data-lucide="eye" class="h-4 w-4" x-show="!showPw"></i>
                            <i data-lucide="eye-off" class="h-4 w-4" x-show="showPw" x-cloak></i>
                        </button>
                    </div>
                </div>

                {{-- Akses Peran Terdaftar Custom Dropdown (matching prototype) --}}
                <div class="relative" @click.outside="roleOpen = false">
                    <label class="mb-1 block text-[11.5px] font-semibold text-slate-700">Akses Peran Terdaftar</label>
                    <input type="hidden" name="selected_role" :value="selectedRole">
                    <button type="button" @click="roleOpen = !roleOpen"
                            class="flex w-full items-center justify-between rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-left text-[12.5px] text-slate-800 outline-none transition hover:border-[#004282] focus:border-[#004282] focus:ring-2 focus:ring-[#004282]/15">
                        <span class="truncate font-medium" x-text="activeRole.title"></span>
                        <i data-lucide="chevron-down" :class="roleOpen ? 'rotate-180' : ''" class="ml-2 h-4 w-4 shrink-0 text-slate-400 transition-transform"></i>
                    </button>

                    <div x-show="roleOpen" x-cloak x-transition.origin.top
                         class="absolute left-0 right-0 z-30 mt-1.5 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl">
                        <template x-for="r in roles" :key="r.id">
                            <button type="button" @click="selectedRole = r.id; roleOpen = false"
                                    class="flex w-full items-center justify-between gap-2.5 border-b border-slate-100 last:border-b-0 px-3.5 py-2.5 text-left transition"
                                    :class="selectedRole === r.id ? 'bg-[#EBF3FB]' : 'hover:bg-slate-50'">
                                <div class="min-w-0">
                                    <p class="truncate text-[12px] font-semibold"
                                       :class="selectedRole === r.id ? 'text-[#004282]' : 'text-slate-800'"
                                       x-text="r.title"></p>
                                    <p class="truncate text-[10.5px] text-slate-500" x-text="r.desc"></p>
                                </div>
                                <span x-show="selectedRole === r.id" class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#004282] text-white">
                                    <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                                </span>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="pt-1">
                    <button type="submit"
                            class="flex w-full items-center justify-center gap-2 rounded-lg bg-[#004282] px-4 py-2.5 text-[13px] font-semibold text-white shadow-sm transition hover:bg-[#003163] active:scale-[0.99]">
                        <span>Masuk ke SIM-KENDALI</span>
                        <i data-lucide="arrow-right" class="h-4 w-4"></i>
                    </button>
                </div>
            </form>

            <p class="mt-4 text-center text-[10.5px] text-slate-400">
                Membutuhkan akses? Hubungi Administrator / Ketua Tim Infokom.
            </p>
        </div>

        {{-- Lupa Kata Sandi Modal --}}
        <div x-show="forgotOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div @click="forgotOpen = false" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
            <div class="relative z-10 w-full max-w-sm rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
                <h3 class="text-sm font-bold text-slate-900">Bantuan Reset Kata Sandi</h3>
                <p class="mt-2 text-xs leading-relaxed text-slate-600">
                    Untuk keamanan akun internal, reset kata sandi dilakukan melalui Administrator atau Ketua Tim Infokom BBPOM di Bandar Lampung.
                </p>
                <div class="mt-4 flex justify-end">
                    <button type="button" @click="forgotOpen = false"
                            class="rounded-lg bg-[#004282] px-4 py-2 text-xs font-semibold text-white hover:bg-[#003163]">
                        Mengerti
                    </button>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
