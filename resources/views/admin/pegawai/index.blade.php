@extends('layouts.admin')

@section('title', 'Master Pegawai & Akun Pengguna')
@section('breadcrumb')
    <span class="font-medium text-blue-100">SIKOM</span>
    <span class="mx-1.5 text-white/60">/</span>
    <span class="font-medium text-blue-100">Master</span>
    <span class="mx-1.5 text-white/60">/</span>
    <span class="font-bold text-white">Master Pegawai &amp; Akun Pengguna</span>
@endsection
@section('header_badge')
    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[11px] font-semibold text-white">
        <i data-lucide="users" class="h-3.5 w-3.5"></i>
        Data Pegawai &amp; Hak Akses
    </span>
@endsection

@section('content')
<div class="space-y-5" x-data="{ createOpen: false, editUser: null }">
    <div>
        <h1 class="text-xl font-extrabold tracking-tight text-slate-900 sm:text-[23px]">Master Pegawai &amp; Akun Pengguna</h1>
        <p class="mt-0.5 text-xs text-slate-500 sm:text-[13px]">
            Kelola data pegawai (Nama, NIP, Jabatan, Unit Kerja) sekaligus akun pengguna, role/hak akses, dan status aktif. Akun Admin Sistem dikelola di
            <a href="{{ route('admin.profil.index') }}" class="font-semibold text-[#004282] hover:underline">Profil Admin Sistem</a>.
        </p>
        <div class="mt-3">
            <button type="button" @click="createOpen = true; $nextTick(() => window.lucideRefresh && window.lucideRefresh())"
                    class="inline-flex items-center gap-2 rounded-lg bg-[#004282] px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-[#003163]">
                <i data-lucide="user-plus" class="h-4 w-4"></i>
                <span>Tambah Pegawai &amp; Akun</span>
            </button>
        </div>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('admin.pegawai.index') }}" class="sim-card flex flex-wrap items-center gap-3 p-3.5">
        <div class="relative min-w-[210px] flex-1">
            <i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama, NIP, email, atau jabatan..."
                   class="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-xs outline-none focus:border-[#004282]">
        </div>
        <select name="unit_kerja" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <option value="">Semua Unit Kerja</option>
            @foreach($unitKerjaList as $unit)
                <option value="{{ $unit }}" @selected(($filters['unit_kerja'] ?? '') === $unit)>{{ $unit }}</option>
            @endforeach
        </select>
        <select name="role_id" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <option value="">Semua Role</option>
            @foreach($roles as $role)
                <option value="{{ $role->id }}" @selected((string)($filters['role_id'] ?? '') === (string)$role->id)>{{ $role->display_name }}</option>
            @endforeach
        </select>
        <select name="status" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <option value="">Semua Status</option>
            <option value="aktif" @selected(($filters['status'] ?? '') === 'aktif')>Aktif</option>
            <option value="nonaktif" @selected(($filters['status'] ?? '') === 'nonaktif')>Nonaktif</option>
        </select>
        <button type="submit" class="rounded-lg bg-[#004282] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#003163]">Cari</button>
        <span class="ml-auto text-xs font-semibold text-slate-500">Menampilkan {{ $pegawai->total() }} pegawai</span>
    </form>

    {{-- Table --}}
    <div class="sim-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[920px] text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Pegawai &amp; Email</th>
                        <th class="px-4 py-3">NIP &amp; Jabatan</th>
                        <th class="px-4 py-3">Unit Kerja</th>
                        <th class="px-4 py-3">Role / Hak Akses</th>
                        <th class="px-4 py-3">Status Akun</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pegawai as $row)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-slate-900">{{ $row->name }}</p>
                                <p class="text-[11px] text-slate-500">{{ $row->email }}</p>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-mono text-[11.5px] font-semibold text-slate-800">{{ $row->nip }}</p>
                                <p class="text-[11px] text-slate-500">{{ $row->jabatan ?: '-' }}</p>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[10.5px] font-semibold text-[#067A4D]">
                                    {{ $row->unit_kerja }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex rounded-full bg-[#EBF3FB] border border-sky-200 px-2.5 py-0.5 text-[10.5px] font-semibold text-[#004282]">
                                    {{ $row->role?->display_name ?? '-' }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[10.5px] font-bold {{ $row->is_active ? 'border-emerald-200 bg-emerald-50 text-[#067A4D]' : 'border-red-200 bg-red-50 text-red-700' }}">
                                    {{ $row->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <form method="POST" action="{{ route('admin.pegawai.status', $row) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" @disabled($row->id === auth()->id())
                                                class="rounded-lg border px-2.5 py-1.5 text-[11px] font-semibold transition disabled:opacity-45 disabled:cursor-not-allowed {{ $row->is_active ? 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50' : 'border-emerald-200 bg-emerald-50 text-[#067A4D] hover:bg-emerald-100' }}">
                                            {{ $row->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <button type="button"
                                            @click="editUser = {{ Js::from([
                                                'id' => $row->id,
                                                'name' => $row->name,
                                                'nip' => $row->nip,
                                                'email' => $row->email,
                                                'username' => $row->username,
                                                'jabatan' => $row->jabatan,
                                                'unit_kerja' => $row->unit_kerja,
                                                'telepon' => $row->telepon,
                                                'sub_kegiatan_id' => $row->sub_kegiatan_id,
                                                'role_id' => $row->role_id,
                                                'is_active' => $row->is_active ? '1' : '0',
                                                'update_url' => route('admin.pegawai.update', $row),
                                            ]) }}; $nextTick(() => window.lucideRefresh && window.lucideRefresh())"
                                            title="Edit Pegawai"
                                            class="rounded-lg border border-slate-300 bg-white p-1.5 text-slate-600 hover:border-[#004282] hover:text-[#004282]">
                                        <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                    </button>
                                    <button type="button" @disabled($row->id === auth()->id())
                                            @click="openConfirm('Konfirmasi Penghapusan', 'Apakah Anda yakin ingin menghapus data pegawai {{ addslashes($row->name) }} (NIP {{ $row->nip }}) beserta akun penggunanya?', '{{ route('admin.pegawai.destroy', $row) }}')"
                                            title="Hapus Pegawai"
                                            class="rounded-lg border border-red-200 bg-white p-1.5 text-red-600 hover:bg-red-50 disabled:opacity-40 disabled:cursor-not-allowed">
                                        <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-xs text-slate-500">
                                Tidak ada data pegawai yang sesuai dengan filter pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 px-5 py-3 text-xs text-slate-500">
            <span>Halaman {{ $pegawai->currentPage() }} dari {{ max(1, $pegawai->lastPage()) }}</span>
            <div>{{ $pegawai->links() }}</div>
        </div>
    </div>

    {{-- Modal Tambah Pegawai & Akun --}}
    <div x-show="createOpen" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div @click="createOpen = false" class="fixed inset-0 bg-slate-900/45 backdrop-blur-[1px]"></div>
        <div class="relative z-10 max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h2 class="text-base font-bold text-slate-900">Tambah Pegawai &amp; Akun</h2>
                <button type="button" @click="createOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>
            <form method="POST" action="{{ route('admin.pegawai.store') }}" class="p-6 space-y-4">
                @csrf
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Nama Pegawai <span class="text-red-500">*</span></label>
                    <input type="text" name="name" required placeholder="Contoh: Nama Lengkap Pegawai"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">NIP <span class="text-red-500">*</span></label>
                        <input type="text" name="nip" required placeholder="199203102018012004"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Email Dinas / Username <span class="text-red-500">*</span></label>
                        <input type="email" name="email" required placeholder="nama@pom.go.id"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Jabatan</label>
                        <input type="text" name="jabatan" placeholder="PFM Ahli Muda"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Unit Kerja <span class="text-red-500">*</span></label>
                        <input type="text" name="unit_kerja" required value="BBPOM di Bandar Lampung - Tim Infokom"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Role / Hak Akses <span class="text-red-500">*</span></label>
                        <select name="role_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}">{{ $role->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Status Akun <span class="text-red-500">*</span></label>
                        <select name="is_active" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Sub-Kegiatan (opsional)</label>
                        <select name="sub_kegiatan_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                            <option value="">Tidak terikat sub-kegiatan</option>
                            @foreach($subKegiatanList as $sub)
                                <option value="{{ $sub->id }}">{{ $sub->kode }} — {{ $sub->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Kata Sandi Awal <span class="text-red-500">*</span></label>
                        <input type="password" name="password" required minlength="8" autocomplete="new-password"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Konfirmasi Kata Sandi <span class="text-red-500">*</span></label>
                        <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                </div>
                <div class="flex justify-end gap-2.5 border-t border-slate-100 pt-4">
                    <button type="button" @click="createOpen = false" class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#004282] px-5 py-2 text-xs font-semibold text-white hover:bg-[#003163]">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Pegawai & Akun --}}
    <div x-show="editUser" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div @click="editUser = null" class="fixed inset-0 bg-slate-900/45 backdrop-blur-[1px]"></div>
        <div class="relative z-10 max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h2 class="text-base font-bold text-slate-900">Edit Pegawai &amp; Akun</h2>
                <button type="button" @click="editUser = null" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>
            <form :action="editUser?.update_url" method="POST" class="p-6 space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Nama Pegawai <span class="text-red-500">*</span></label>
                    <input type="text" name="name" required :value="editUser?.name"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">NIP <span class="text-red-500">*</span></label>
                        <input type="text" name="nip" required :value="editUser?.nip"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Email Dinas <span class="text-red-500">*</span></label>
                        <input type="email" name="email" required :value="editUser?.email"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Username</label>
                        <input type="text" name="username" :value="editUser?.username"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Jabatan</label>
                        <input type="text" name="jabatan" :value="editUser?.jabatan"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Unit Kerja <span class="text-red-500">*</span></label>
                        <input type="text" name="unit_kerja" required :value="editUser?.unit_kerja"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Role / Hak Akses</label>
                        <select name="role_id" required :value="editUser?.role_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}">{{ $role->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Status Akun</label>
                        <select name="is_active" required :value="editUser?.is_active" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Sub-Kegiatan (opsional)</label>
                        <select name="sub_kegiatan_id" :value="editUser?.sub_kegiatan_id ?? ''" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                            <option value="">Tidak terikat</option>
                            @foreach($subKegiatanList as $sub)
                                <option value="{{ $sub->id }}">{{ $sub->kode }} — {{ $sub->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Kata Sandi Baru (opsional)</label>
                        <input type="password" name="password" minlength="8" autocomplete="new-password" placeholder="Kosongkan jika tetap"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Konfirmasi Kata Sandi</label>
                        <input type="password" name="password_confirmation" minlength="8" autocomplete="new-password"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                </div>
                <div class="flex justify-end gap-2.5 border-t border-slate-100 pt-4">
                    <button type="button" @click="editUser = null" class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#004282] px-5 py-2 text-xs font-semibold text-white hover:bg-[#003163]">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
