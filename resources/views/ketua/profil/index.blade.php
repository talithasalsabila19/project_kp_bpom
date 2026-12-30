@extends('layouts.ketua')

@section('title', 'Profil & Pengaturan Akun')

@section('breadcrumb')
    <a href="{{ route('ketua.dashboard') }}" class="hover:underline">Dashboard</a>
    <span>/</span>
    <span class="text-white">Profil &amp; Pengaturan Akun</span>
@endsection

@section('topbar_right')
    <a href="{{ route('ketua.dashboard') }}"
       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded bg-white/15 text-white text-[12px] font-semibold hover:bg-white/25 transition-colors">
        <span class="material-symbols-outlined text-[15px]">arrow_back</span>
        <span>Kembali ke Dashboard</span>
    </a>
@endsection

@section('content')
    {{-- Header Profile Card --}}
    <section class="bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="w-16 h-16 rounded-full bg-[#006D35] text-white flex items-center justify-center font-display text-[22px] font-extrabold shrink-0">
                {{ $user->initials }}
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="font-headline text-[22px] font-bold text-[#1A1C20]">{{ $user->name }}</h1>
                    <span class="px-2.5 py-0.5 rounded-full bg-[#C4FFCC] text-[#00210C] text-[12px] font-semibold">
                        Aktif Ketua Tim
                    </span>
                </div>
                <p class="font-mono text-[13px] text-[#424750] mt-0.5">
                    NIP: {{ $user->nip ?? '-' }} Email: {{ $user->email }}
                </p>
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">
                <span class="material-symbols-outlined text-[17px]">logout</span>
                <span>Ganti Peran / Keluar</span>
            </button>
        </form>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        {{-- Left 2/3: Informasi Pegawai & Keamanan Akun --}}
        <div class="lg:col-span-2 flex flex-col gap-6">
            <form method="POST" action="{{ route('ketua.profil.update') }}"
                  class="bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-4">
                @csrf
                @method('PUT')
                <h2 class="font-headline text-[18px] font-bold text-[#1A1C20]">Informasi Pegawai &amp; Unit Kerja</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[12px] font-semibold text-[#424750] mb-1">Nama Lengkap</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                               class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3.5 py-2 text-[13px]">
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-[#424750] mb-1">NIP</label>
                        <input type="text" value="{{ $user->nip ?? '-' }}" disabled
                               class="w-full rounded-lg border border-[#C3C6D2] bg-[#F5F7FA] px-3.5 py-2 text-[13px] font-mono text-[#424750]">
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-[#424750] mb-1">Email Dinas Resmi</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                               class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3.5 py-2 text-[13px]">
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-[#424750] mb-1">No. WhatsApp / Telepon</label>
                        <input type="text" name="telepon" value="{{ old('telepon', $user->telepon) }}"
                               class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3.5 py-2 text-[13px] font-mono">
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-[#424750] mb-1">Unit Kerja</label>
                        <input type="text" name="unit_kerja" value="{{ old('unit_kerja', $user->unit_kerja) }}"
                               class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3.5 py-2 text-[13px]">
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-[#424750] mb-1">Jabatan / Peran</label>
                        <input type="text" value="{{ $user->jabatan ?? 'Ketua Tim Infokom' }}" disabled
                               class="w-full rounded-lg border border-[#C3C6D2] bg-[#F5F7FA] px-3.5 py-2 text-[13px] text-[#424750]">
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#004282] text-white text-xs font-semibold shadow-sm hover:bg-[#003163]">
                        <span class="material-symbols-outlined text-[16px]">save</span>
                        <span>Simpan Profil</span>
                    </button>
                </div>
            </form>

            <form method="POST" action="{{ route('ketua.profil.password') }}"
                  class="bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-4">
                @csrf
                @method('PUT')
                <h2 class="font-headline text-[18px] font-bold text-[#1A1C20]">Keamanan Akun &amp; Kata Sandi</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[12px] font-semibold text-[#424750] mb-1">Kata Sandi Baru</label>
                        <input type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter"
                               class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3.5 py-2 text-[13px]">
                    </div>
                    <div>
                        <label class="block text-[12px] font-semibold text-[#424750] mb-1">Konfirmasi Kata Sandi</label>
                        <input type="password" name="password_confirmation" required minlength="8" placeholder="Ulangi kata sandi baru"
                               class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3.5 py-2 text-[13px]">
                    </div>
                </div>

                <div class="flex justify-end pt-1">
                    <button type="submit"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#004282] text-white text-xs font-semibold shadow-sm hover:bg-[#003163]">
                        <span class="material-symbols-outlined text-[16px]">lock_reset</span>
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Right 1/3: Hak Akses & Preferensi --}}
        <aside class="flex flex-col gap-6">
            <section class="bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-3">
                <h2 class="font-headline text-[18px] font-bold text-[#1A1C20]">Hak Akses Ketua Tim</h2>
                <ul class="flex flex-col gap-2.5 text-[13px] text-[#1A1C20]">
                    <li class="flex items-start gap-2">
                        <span class="material-symbols-outlined text-[#006D35] text-[18px] shrink-0">check_circle</span>
                        <span>ACC / tolak usulan Rencana Kerja dan Dinas Luar staf</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="material-symbols-outlined text-[#006D35] text-[18px] shrink-0">check_circle</span>
                        <span>Tambah Rencana Kerja, Dinas Luar &amp; jadwal Layanan Publik</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="material-symbols-outlined text-[#006D35] text-[18px] shrink-0">check_circle</span>
                        <span>Pantau seluruh kelengkapan SPJ staf &amp; kirim pengingat</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="material-symbols-outlined text-[#006D35] text-[18px] shrink-0">check_circle</span>
                        <span>Pantau serapan pagu &amp; unduh Rekap Triwulan/Tahunan</span>
                    </li>
                </ul>
            </section>

            <form method="POST" action="{{ route('ketua.profil.preferences') }}"
                  class="bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-3">
                @csrf
                @method('PUT')
                <h2 class="font-headline text-[18px] font-bold text-[#1A1C20]">Preferensi Notifikasi</h2>
                @php $prefs = $user->preferensi_notifikasi ?? []; @endphp
                <label class="flex items-center justify-between text-[13px] cursor-pointer">
                    <span>Notifikasi usulan jadwal baru</span>
                    <input type="checkbox" name="jadwal_dinas" value="1" @checked($prefs['jadwal_dinas'] ?? true) class="rounded text-[#006D35]">
                </label>
                <label class="flex items-center justify-between text-[13px] cursor-pointer">
                    <span>Peringatan SPJ overdue (&gt;5 hari)</span>
                    <input type="checkbox" name="pengingat_spj" value="1" @checked($prefs['pengingat_spj'] ?? true) class="rounded text-[#006D35]">
                </label>
                <label class="flex items-center justify-between text-[13px] cursor-pointer">
                    <span>Status verifikasi Admin Keuangan</span>
                    <input type="checkbox" name="status_verifikasi" value="1" @checked($prefs['status_verifikasi'] ?? true) class="rounded text-[#006D35]">
                </label>
                <button type="submit" class="mt-2 px-3 py-2 rounded-lg border border-[#C3C6D2] text-[12px] font-semibold hover:bg-[#F5F7FA]">
                    Simpan Preferensi
                </button>
            </form>
        </aside>
    </div>
@endsection
