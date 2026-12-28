@extends('layouts.admin')

@section('title', $title)
@section('breadcrumb', $title)

@php
    $descriptions = [
        'users' => 'Kelola akun, status akses, dan peran pengguna SIM-KENDALI.',
        'employees' => 'Kelola data pegawai dan hubungkan pegawai dengan akun akses.',
        'master-data' => 'Kelola katalog referensi yang digunakan pada rencana kerja dan administrasi.',
        'budgets' => 'Atur pagu awal serta pantau dana terikat, realisasi, dan sisa anggaran.',
        'activities' => 'Pantau rencana kerja dan progres pelaksanaan seluruh pegawai.',
        'trips' => 'Pantau penugasan dan perjalanan dinas luar.',
        'spj' => 'Pantau kelengkapan dan status pemeriksaan SPJ perjalanan dinas.',
        'reports' => 'Telusuri rencana kerja berdasarkan periode dan unduh rekapitulasi.',
        'settings' => 'Kelola identitas instansi dan konfigurasi dasar aplikasi.',
    ];
    $statusOptions = match ($section) {
        'activities' => ['belum_mulai' => 'Belum mulai', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai', 'tertunda' => 'Tertunda'],
        'trips' => ['draft' => 'Draft', 'menunggu_nomor_surat' => 'Menunggu nomor surat', 'terjadwal' => 'Terjadwal', 'berlangsung' => 'Berlangsung', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'],
        'spj' => ['menunggu_kelengkapan' => 'Menunggu kelengkapan', 'dalam_proses' => 'Dalam proses', 'menunggu_verifikasi' => 'Menunggu verifikasi', 'revisi_berkas' => 'Revisi berkas', 'selesai_tu' => 'Selesai / diserahkan'],
        default => ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'],
    };
    $currentQuery = request()->except('page');
@endphp

@section('content')
<div class="admin-workspace space-y-5" x-data>
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="font-semibold text-slate-900">{{ $title }}</h1>
            <p class="mt-1 max-w-2xl text-sm text-slate-500">{{ $descriptions[$section] }}</p>
        </div>
        @if(in_array($section, ['users', 'employees', 'master-data', 'budgets'], true))
            <button type="button" class="sim-button-primary self-start sm:self-auto" @click="$refs.createDialog.showModal()">
                <i data-lucide="plus" class="h-4 w-4"></i>
                {{ $section === 'budgets' ? 'Tambah Pagu' : 'Tambah Data' }}
            </button>
        @endif
    </div>

    @if($section === 'master-data')
        <nav class="flex flex-wrap gap-2" aria-label="Kategori master data">
            @foreach($masterTypes as $type => $label)
                <a href="{{ route('admin.workspace', ['section' => 'master-data', 'jenis' => $type]) }}"
                   class="rounded-md border px-3 py-2 text-xs font-medium transition {{ $selectedType === $type ? 'border-[#004282] bg-[#EAF2FA] text-[#004282]' : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:text-[#004282]' }}">
                    {{ $label }}
                </a>
            @endforeach
        </nav>
    @endif

    @if($section !== 'settings')
        <form method="GET" action="{{ route('admin.workspace', $section) }}" class="sim-card flex flex-col gap-3 p-4 lg:flex-row lg:items-end">
            @if($section === 'master-data')
                <input type="hidden" name="jenis" value="{{ $selectedType }}">
            @endif
            <label class="admin-form-field min-w-0 flex-1">
                <span>Pencarian</span>
                <span class="relative block">
                    <i data-lucide="search" class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                    <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama, kode, atau keterangan..." class="pl-9">
                </span>
            </label>
            @if(in_array($section, ['users', 'employees', 'master-data'], true))
                <label class="admin-form-field min-w-36">
                    <span>Status</span>
                    <select name="status">
                        <option value="">Semua status</option>
                        @foreach($statusOptions as $key => $label)
                            <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
            @if(in_array($section, ['budgets', 'activities', 'trips', 'spj'], true))
                <label class="admin-form-field w-full sm:w-36">
                    <span>Tahun</span>
                    <select name="tahun">
                        @foreach(range(now()->year - 3, now()->year + 1) as $optionYear)
                            <option value="{{ $optionYear }}" @selected($year === $optionYear)>{{ $optionYear }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
            @if(in_array($section, ['activities', 'reports'], true))
                <label class="admin-form-field w-full sm:w-48">
                    <span>Pegawai</span>
                    <select name="user_id">
                        <option value="">Semua pegawai</option>
                        @foreach($users as $userOption)
                            <option value="{{ $userOption->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $userOption->id)>{{ $userOption->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="admin-form-field w-full sm:w-48">
                    <span>Subkegiatan</span>
                    <select name="sub_kegiatan_id">
                        <option value="">Semua subkegiatan</option>
                        @foreach($subKegiatanOptions as $subOption)
                            <option value="{{ $subOption->id }}" @selected((string) ($filters['sub_kegiatan_id'] ?? '') === (string) $subOption->id)>{{ $subOption->kode }} — {{ $subOption->nama }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
            @if($section === 'activities')
                <label class="admin-form-field w-full sm:w-40">
                    <span>Progres</span>
                    <select name="status">
                        <option value="">Semua progres</option>
                        @foreach($statusOptions as $key => $label)
                            <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            @elseif(in_array($section, ['trips', 'spj'], true))
                <label class="admin-form-field w-full sm:w-44">
                    <span>Status</span>
                    <select name="status">
                        <option value="">Semua status</option>
                        @foreach($statusOptions as $key => $label)
                            <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
            @if($section === 'reports')
                <label class="admin-form-field w-full sm:w-36">
                    <span>Periode</span>
                    <select name="periode">
                        @foreach(['harian' => 'Harian', 'mingguan' => 'Mingguan', 'bulanan' => 'Bulanan', 'tahunan' => 'Tahunan'] as $period => $periodLabel)
                            <option value="{{ $period }}" @selected(($filters['periode'] ?? 'tahunan') === $period)>{{ $periodLabel }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="admin-form-field w-full sm:w-40">
                    <span>Dari tanggal</span>
                    <input type="date" name="dari" value="{{ $filters['dari'] ?? '' }}">
                </label>
                <label class="admin-form-field w-full sm:w-40">
                    <span>Sampai tanggal</span>
                    <input type="date" name="sampai" value="{{ $filters['sampai'] ?? '' }}">
                </label>
            @endif
            <div class="flex gap-2">
                <button type="submit" class="sim-button-primary">
                    <i data-lucide="list-filter" class="h-4 w-4"></i>Filter
                </button>
                <a href="{{ route('admin.workspace', $section) }}{{ $section === 'master-data' ? '?jenis=' . urlencode($selectedType) : '' }}"
                   class="sim-button-secondary">Reset</a>
            </div>
        </form>
    @endif

    @if($section === 'settings')
        <section class="sim-card max-w-4xl p-5 sm:p-6">
            <div class="mb-5 border-b border-slate-100 pb-4">
                <h2 class="text-base font-semibold text-slate-800">Identitas aplikasi</h2>
                <p class="mt-1 text-xs text-slate-500">Informasi ini digunakan sebagai konfigurasi dasar SIM-KENDALI.</p>
            </div>
            <form method="POST" action="{{ route('admin.settings.update') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                @csrf
                @method('PUT')
                <label class="admin-form-field">
                    <span>Nama instansi</span>
                    <input name="nama_instansi" value="{{ old('nama_instansi', $settings->nama_instansi) }}" required maxlength="200">
                </label>
                <label class="admin-form-field">
                    <span>Nama aplikasi</span>
                    <input name="nama_aplikasi" value="{{ old('nama_aplikasi', $settings->nama_aplikasi) }}" required maxlength="150">
                </label>
                <label class="admin-form-field">
                    <span>Tahun anggaran aktif</span>
                    <input type="number" name="tahun_anggaran_aktif" value="{{ old('tahun_anggaran_aktif', $settings->tahun_anggaran_aktif) }}" min="2000" max="2100" required>
                </label>
                <label class="admin-form-field">
                    <span>URL logo instansi <span class="font-normal text-slate-400">(opsional)</span></span>
                    <input type="url" name="logo_url" value="{{ old('logo_url', $settings->logo_url) }}" placeholder="https://...">
                </label>
                <label class="admin-form-field sm:col-span-2">
                    <span>Format nomor dokumen</span>
                    <input name="format_nomor_dokumen" value="{{ old('format_nomor_dokumen', $settings->format_nomor_dokumen) }}" required maxlength="150">
                    <span class="text-[11px] font-normal text-slate-500">Gunakan penanda seperti {jenis}, {nomor}, {unit}, dan {tahun} sesuai kebutuhan.</span>
                </label>
                <div class="flex justify-end border-t border-slate-100 pt-4 sm:col-span-2">
                    <button type="submit" class="sim-button-primary">
                        <i data-lucide="save" class="h-4 w-4"></i>Simpan pengaturan
                    </button>
                </div>
            </form>
        </section>
    @elseif($section === 'reports')
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-slate-500">
                Periode rekap: {{ \Carbon\Carbon::parse($reportRange['start'])->format('d/m/Y') }} – {{ \Carbon\Carbon::parse($reportRange['end'])->format('d/m/Y') }}
            </p>
            <div class="flex gap-2">
                <a class="sim-button-secondary" href="{{ route('admin.reports.export', ['format' => 'excel'] + $currentQuery) }}">
                    <i data-lucide="sheet" class="h-4 w-4"></i>Unduh Excel
                </a>
                <a class="sim-button-secondary" href="{{ route('admin.reports.export', ['format' => 'pdf'] + $currentQuery) }}">
                    <i data-lucide="file-down" class="h-4 w-4"></i>Unduh PDF
                </a>
            </div>
        </div>
        @include('admin.workspace.partials.table')
    @else
        @include('admin.workspace.partials.table')
    @endif

    @if($section === 'budgets')
        <section class="sim-card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-800">Riwayat perubahan anggaran</h2>
                <p class="mt-1 text-xs text-slate-500">Aktivitas pagu pada data yang tampil untuk tahun {{ $year }}.</p>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($budgetChanges as $change)
                    <div class="flex flex-col gap-1 px-5 py-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="text-xs font-medium text-slate-800">
                                {{ str($change->aksi)->replace('_', ' ')->title() }}
                                @if(isset($change->data_baru['pagu_awal']))
                                    · Pagu Rp {{ number_format((float) ($change->data_lama['pagu_awal'] ?? 0), 0, ',', '.') }}
                                    menjadi Rp {{ number_format((float) $change->data_baru['pagu_awal'], 0, ',', '.') }}
                                @endif
                            </p>
                            <p class="mt-1 text-[11px] text-slate-500">{{ $change->user?->name ?? 'Sistem' }}</p>
                        </div>
                        <time class="text-[11px] text-slate-500">{{ $change->created_at?->format('d M Y, H:i') }}</time>
                    </div>
                @empty
                    <p class="px-5 py-8 text-center text-xs text-slate-500">Belum ada perubahan pagu yang tercatat untuk data pada halaman ini.</p>
                @endforelse
            </div>
        </section>
    @endif

    @if(in_array($section, ['users', 'employees', 'master-data', 'budgets'], true))
        <dialog x-ref="createDialog" class="admin-dialog">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="font-semibold text-slate-900">{{ $section === 'budgets' ? 'Tambah Pagu Anggaran' : 'Tambah ' . ($section === 'users' ? 'Pengguna' : ($section === 'employees' ? 'Pegawai' : 'Data Master')) }}</h2>
                    <p class="mt-1 text-xs text-slate-500">Lengkapi informasi yang diperlukan.</p>
                </div>
                <button type="button" @click="$refs.createDialog.close()" class="rounded-md p-2 text-slate-500 hover:bg-slate-100" aria-label="Tutup">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>
            <form method="POST" action="{{ route('admin.records.store', $section) }}" class="space-y-4 p-5">
                @csrf
                @if(in_array($section, ['users', 'employees'], true))
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <label class="admin-form-field sm:col-span-2"><span>Nama lengkap</span><input name="name" required maxlength="150"></label>
                        <label class="admin-form-field"><span>NIP</span><input name="nip" required maxlength="30"></label>
                        <label class="admin-form-field"><span>Kode pegawai</span><input name="kode_pegawai" maxlength="30"></label>
                        <label class="admin-form-field"><span>Username</span><input name="username" maxlength="80"></label>
                        <label class="admin-form-field"><span>Email dinas</span><input type="email" name="email" required maxlength="150"></label>
                        <label class="admin-form-field"><span>Jabatan</span><input name="jabatan" maxlength="150"></label>
                        <label class="admin-form-field"><span>Unit kerja</span><input name="unit_kerja" value="BBPOM di Bandar Lampung - Tim Infokom" required maxlength="150"></label>
                        <label class="admin-form-field"><span>Nomor telepon</span><input name="telepon" maxlength="30"></label>
                        <label class="admin-form-field"><span>Subkegiatan</span>
                            <select name="sub_kegiatan_id"><option value="">Pilih subkegiatan</option>@foreach($subKegiatanOptions as $subOption)<option value="{{ $subOption->id }}">{{ $subOption->kode }} — {{ $subOption->nama }}</option>@endforeach</select>
                        </label>
                        @if($section === 'users')
                            <label class="admin-form-field"><span>Role</span>
                                <select name="role_id" required>@foreach($roles as $role)<option value="{{ $role->id }}">{{ $role->display_name }}</option>@endforeach</select>
                            </label>
                        @endif
                        <label class="admin-form-field"><span>Kata sandi awal</span><input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
                        <label class="admin-form-field"><span>Konfirmasi kata sandi</span><input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label>
                    </div>
                @elseif($section === 'master-data')
                    <input type="hidden" name="jenis" value="{{ $selectedType }}">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <label class="admin-form-field"><span>Kode</span><input name="kode" required maxlength="50"></label>
                        <label class="admin-form-field"><span>Nama</span><input name="nama" required maxlength="200"></label>
                        <label class="admin-form-field sm:col-span-2"><span>{{ $selectedType === 'sub_kegiatan' ? 'Deskripsi' : 'Keterangan' }}</span><textarea name="keterangan" maxlength="5000"></textarea></label>
                    </div>
                @else
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <label class="admin-form-field sm:col-span-2"><span>Subkegiatan</span>
                            <select name="sub_kegiatan_id" required>@foreach($subKegiatanOptions as $subOption)<option value="{{ $subOption->id }}">{{ $subOption->kode }} — {{ $subOption->nama }}</option>@endforeach</select>
                        </label>
                        <label class="admin-form-field"><span>Tahun anggaran</span><input type="number" name="tahun" value="{{ $year }}" min="2000" max="2100" required></label>
                        <label class="admin-form-field"><span>Pagu awal (Rp)</span><input type="number" name="pagu_awal" min="0" step="0.01" required></label>
                        <label class="admin-form-field sm:col-span-2"><span>Keterangan</span><textarea name="keterangan" maxlength="5000"></textarea></label>
                    </div>
                @endif
                <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                    <button type="button" class="sim-button-secondary" @click="$refs.createDialog.close()">Batal</button>
                    <button type="submit" class="sim-button-primary"><i data-lucide="save" class="h-4 w-4"></i>Simpan</button>
                </div>
            </form>
        </dialog>
    @endif
</div>
@endsection
