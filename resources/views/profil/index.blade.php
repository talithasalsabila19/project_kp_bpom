@extends('layouts.app')

@section('title', 'Profil & Pengaturan')
@section('breadcrumb', 'Profil & Pengaturan Akun')

@section('content')
@php $prefs = $user->preferensi_notifikasi ?? ['jadwal_dinas' => true, 'pengingat_spj' => true, 'status_verifikasi' => true]; @endphp
<div class="space-y-5">
    {{-- Top Profile Header Card (Matching Prototype) --}}
    <div class="sim-card p-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-4">
                <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-[#004282] text-xl font-extrabold text-white shadow">
                    {{ $user->initials }}
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl font-extrabold text-slate-900">{{ $user->name }}</h1>
                        <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-bold text-[#08A956]">
                            {{ $user->role?->display_name ?? 'Staf / PIC' }}
                        </span>
                    </div>
                    <p class="mt-0.5 text-xs text-slate-500">NIP: <strong class="text-slate-800">{{ $user->nip }}</strong> • Username: <code class="font-mono text-[#004282]">{{ $user->username ?? $user->kode_pegawai }}</code></p>
                    <p class="mt-0.5 text-xs text-slate-500">{{ $user->unit_kerja }} • Sub-Kegiatan: {{ $user->subKegiatan?->nama ?? '-' }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-2 text-xs font-semibold text-red-700 hover:bg-red-100">
                    <i data-lucide="log-out" class="h-4 w-4"></i>
                    <span>Keluar (Logout)</span>
                </button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        {{-- Left Column: Informasi Pegawai + Ubah Password --}}
        <div class="space-y-5 lg:col-span-7">
            <form method="POST" action="{{ route('profil.update') }}" class="sim-card p-6 space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Informasi Pegawai &amp; Unit Kerja</h2>
                    <p class="text-xs text-slate-500">NIP dan identitas utama dikunci sistem dan tidak dapat diubah sembarangan.</p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Nama Lengkap</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">NIP (Terkunci)</label>
                        <input type="text" value="{{ $user->nip }}" disabled class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-500">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Email Dinas</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">No. WhatsApp / Telepon</label>
                        <input type="text" name="telepon" value="{{ old('telepon', $user->telepon) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Jabatan</label>
                        <input type="text" name="jabatan" value="{{ old('jabatan', $user->jabatan) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Username (Terkunci)</label>
                        <input type="text" value="{{ $user->username ?? $user->kode_pegawai }}" disabled class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-500">
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit" class="rounded-xl bg-[#004282] px-5 py-2 text-xs font-semibold text-white hover:bg-[#003163]">
                        Simpan Perubahan Profil
                    </button>
                </div>
            </form>

            <form method="POST" action="{{ route('profil.password') }}" class="sim-card p-6 space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Keamanan Akun &amp; Kata Sandi</h2>
                    <p class="text-xs text-slate-500">Gunakan minimal 8 karakter untuk menjaga keamanan akun.</p>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Kata Sandi Saat Ini</label>
                        <input type="password" name="current_password" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Kata Sandi Baru</label>
                        <input type="password" name="password" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Konfirmasi Kata Sandi</label>
                        <input type="password" name="password_confirmation" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="rounded-xl bg-[#004282] px-5 py-2 text-xs font-semibold text-white hover:bg-[#003163]">
                        Ubah Kata Sandi
                    </button>
                </div>
            </form>
        </div>

        {{-- Right Column: Hak Akses + Preferensi Notifikasi --}}
        <div class="space-y-5 lg:col-span-5">
            <div class="sim-card p-6">
                <h2 class="text-sm font-bold text-slate-900">Hak Akses Staf / PIC</h2>
                <ul class="mt-3 space-y-2.5 text-xs text-slate-700">
                    <li class="flex items-start gap-2"><i data-lucide="check-circle-2" class="mt-0.5 h-4 w-4 shrink-0 text-[#08A956]"></i> Mengajukan &amp; mengelola rencana kerja milik sendiri</li>
                    <li class="flex items-start gap-2"><i data-lucide="check-circle-2" class="mt-0.5 h-4 w-4 shrink-0 text-[#08A956]"></i> Mencatat jadwal dinas luar &amp; cek bentrok personel</li>
                    <li class="flex items-start gap-2"><i data-lucide="check-circle-2" class="mt-0.5 h-4 w-4 shrink-0 text-[#08A956]"></i> Mengisi checklist 6 dokumen SPJ &amp; tautan Google Drive</li>
                    <li class="flex items-start gap-2"><i data-lucide="check-circle-2" class="mt-0.5 h-4 w-4 shrink-0 text-[#08A956]"></i> Mengunduh rekap kinerja triwulan (Excel &amp; PDF)</li>
                    <li class="flex items-start gap-2 text-slate-400"><i data-lucide="lock" class="mt-0.5 h-4 w-4 shrink-0"></i> Tidak dapat mengubah pagu awal atau realisasi final Admin Keuangan</li>
                </ul>
            </div>

            <form method="POST" action="{{ route('profil.preferences') }}" class="sim-card p-6 space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Preferensi Notifikasi</h2>
                    <p class="text-xs text-slate-500">Pilih jenis pengingat yang aktif pada akun Anda.</p>
                </div>
                <div class="space-y-3 text-xs">
                    <label class="flex cursor-pointer items-center justify-between rounded-xl border border-slate-200 p-3">
                        <span class="font-semibold text-slate-800">Pengingat Jadwal &amp; Persiapan Dinas</span>
                        <input type="checkbox" name="jadwal_dinas" value="1" @checked(!empty($prefs['jadwal_dinas'])) class="h-4 w-4 rounded border-slate-300 text-[#08A956]">
                    </label>
                    <label class="flex cursor-pointer items-center justify-between rounded-xl border border-slate-200 p-3">
                        <span class="font-semibold text-slate-800">Pengingat Tenggat SPJ (H+3 &amp; H+5)</span>
                        <input type="checkbox" name="pengingat_spj" value="1" @checked(!empty($prefs['pengingat_spj'])) class="h-4 w-4 rounded border-slate-300 text-[#08A956]">
                    </label>
                    <label class="flex cursor-pointer items-center justify-between rounded-xl border border-slate-200 p-3">
                        <span class="font-semibold text-slate-800">Status Verifikasi &amp; Revisi Berkas</span>
                        <input type="checkbox" name="status_verifikasi" value="1" @checked(!empty($prefs['status_verifikasi'])) class="h-4 w-4 rounded border-slate-300 text-[#08A956]">
                    </label>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="rounded-xl bg-[#08A956] px-4 py-2 text-xs font-semibold text-white hover:bg-[#068A45]">
                        Simpan Preferensi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
