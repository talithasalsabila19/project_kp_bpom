@extends('layouts.admin')

@section('title', 'Profil Admin Sistem')
@section('breadcrumb')
    <span class="font-medium text-blue-100">SIKOM</span>
    <span class="mx-1.5 text-white/60">/</span>
    <span class="font-bold text-white">Profil Admin Sistem</span>
@endsection
@section('header_badge')
    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[11px] font-semibold text-white">
        <i data-lucide="user-cog" class="h-3.5 w-3.5"></i>
        Akun Administrator
    </span>
@endsection

@section('content')
<div class="space-y-5">
    <div>
        <h1 class="text-xl font-extrabold tracking-tight text-slate-900 sm:text-[23px]">Profil Admin Sistem</h1>
        <p class="mt-0.5 text-xs text-slate-500 sm:text-[13px]">Kelola informasi akun, identitas, dan keamanan kata sandi untuk peran Admin Sistem SIKOM.</p>
    </div>

    {{-- Top Identity Card --}}
    <div class="sim-card p-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-4">
                <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-[#004282] text-xl font-extrabold text-white shadow-sm">
                    {{ $user->initials }}
                </span>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-lg font-extrabold text-slate-900">{{ $user->name }}</h2>
                        <span class="rounded-full bg-[#EBF3FB] px-2.5 py-0.5 text-[10.5px] font-bold text-[#004282]">
                            {{ $user->role?->display_name ?? 'Admin Sistem' }}
                        </span>
                        <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[10.5px] font-bold text-[#067A4D]">
                            {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ $user->email }} | NIP <span class="font-mono font-semibold text-slate-700">{{ $user->nip }}</span>
                    </p>
                </div>
            </div>
            <div class="text-left sm:text-right">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Unit Kerja</p>
                <p class="mt-0.5 text-xs font-semibold text-slate-700">{{ $user->unit_kerja }}</p>
            </div>
        </div>
    </div>

    {{-- 2-Column Forms --}}
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        {{-- Informasi Akun --}}
        <form method="POST" action="{{ route('admin.profil.update') }}" class="sim-card flex flex-col justify-between p-6">
            @csrf
            @method('PUT')
            <div class="space-y-4">
                <div class="border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-900">Informasi Akun</h3>
                    <p class="text-xs text-slate-500">Perbarui data identitas dan kontak Admin Sistem.</p>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Nama Lengkap <span class="text-red-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">NIP <span class="text-red-500">*</span></label>
                    <input type="text" name="nip" value="{{ old('nip', $user->nip) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Email Dinas <span class="text-red-500">*</span></label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Jabatan</label>
                    <input type="text" name="jabatan" value="{{ old('jabatan', $user->jabatan) }}" placeholder="Administrator Sistem SIKOM"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Unit Kerja <span class="text-red-500">*</span></label>
                    <input type="text" name="unit_kerja" value="{{ old('unit_kerja', $user->unit_kerja) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Telepon (Opsional)</label>
                    <input type="text" name="telepon" value="{{ old('telepon', $user->telepon) }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
            </div>
            <div class="mt-5 flex justify-end border-t border-slate-100 pt-4">
                <button type="submit" class="rounded-lg bg-[#004282] px-5 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-[#003163]">
                    Simpan Perubahan
                </button>
            </div>
        </form>

        {{-- Keamanan & Kata Sandi --}}
        <form method="POST" action="{{ route('admin.profil.password') }}" class="sim-card flex flex-col justify-between p-6">
            @csrf
            @method('PUT')
            <div class="space-y-4">
                <div class="border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-900">Keamanan &amp; Kata Sandi</h3>
                    <p class="text-xs text-slate-500">Ganti kata sandi secara berkala untuk menjaga keamanan data master.</p>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Kata Sandi Saat Ini <span class="text-red-500">*</span></label>
                    <input type="password" name="current_password" required autocomplete="current-password" placeholder="Masukkan kata sandi saat ini"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Kata Sandi Baru <span class="text-red-500">*</span></label>
                    <input type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Konfirmasi Kata Sandi Baru <span class="text-red-500">*</span></label>
                    <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" placeholder="Ulangi kata sandi baru"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
            </div>
            <div class="mt-5 flex justify-end border-t border-slate-100 pt-4">
                <button type="submit" class="rounded-lg border border-[#004282] bg-white px-5 py-2.5 text-xs font-bold text-[#004282] transition hover:bg-[#EBF3FB]">
                    Perbarui Kata Sandi
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
