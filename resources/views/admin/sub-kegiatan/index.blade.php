@extends('layouts.admin')

@section('title', 'Sub Kegiatan')
@section('breadcrumb')
    <span class="font-medium text-blue-100">SIKOM</span>
    <span class="mx-1.5 text-white/60">/</span>
    <span class="font-medium text-blue-100">Master</span>
    <span class="mx-1.5 text-white/60">/</span>
    <span class="font-bold text-white">Sub Kegiatan</span>
@endsection
@section('header_badge')
    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[11px] font-semibold text-white">
        <i data-lucide="folder-kanban" class="h-3.5 w-3.5"></i>
        Data Referensi Infokom
    </span>
@endsection

@section('content')
@php
    $arsipOptions = $klasifikasiList->map(fn ($ar) => [
        'id' => $ar->id,
        'kode' => $ar->kode,
        'kode_utama' => $ar->kode_utama,
        'nama' => $ar->nama,
        'level' => $ar->level,
    ])->values();
@endphp
<div class="space-y-5" x-data="subKegiatanPage({ arsip: @js($arsipOptions) })">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-extrabold tracking-tight text-slate-900 sm:text-[23px]">Sub Kegiatan</h1>
            <p class="mt-0.5 text-xs text-slate-500 sm:text-[13px]">Kelola daftar kegiatan beserta sub-kegiatan bidang Infokom (klasifikasi arsip resmi <strong>OT</strong>, <strong>PM</strong>, dan <strong>HM</strong>).</p>
        </div>
        <button type="button" @click="openCreate()"
                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-[#004282] px-4 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-[#003163]">
            <i data-lucide="plus" class="h-4 w-4"></i>
            <span>Tambah Sub Kegiatan</span>
        </button>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('admin.sub-kegiatan.index') }}" class="sim-card flex flex-wrap items-center gap-3 p-3.5">
        <div class="relative min-w-[220px] flex-1">
            <i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama sub kegiatan atau klasifikasi arsip..."
                   class="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-xs outline-none focus:border-[#004282]">
        </div>
        <select name="kode_utama" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <option value="">Semua Kode (OT/PM/HM)</option>
            <option value="OT" @selected(($filters['kode_utama'] ?? '') === 'OT')>OT — Organisasi &amp; Tata Laksana</option>
            <option value="HM" @selected(($filters['kode_utama'] ?? '') === 'HM')>HM — Hubungan Masyarakat</option>
            <option value="PM" @selected(($filters['kode_utama'] ?? '') === 'PM')>PM — Pemberdayaan Masyarakat</option>
        </select>
        <select name="status" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <option value="">Semua Status</option>
            <option value="aktif" @selected(($filters['status'] ?? '') === 'aktif')>Aktif</option>
            <option value="nonaktif" @selected(($filters['status'] ?? '') === 'nonaktif')>Nonaktif</option>
        </select>
        <span class="ml-auto text-xs font-semibold text-slate-500">Menampilkan {{ $items->total() }} sub kegiatan</span>
    </form>

    {{-- Table --}}
    <div class="sim-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[680px] text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Nama Sub Kegiatan</th>
                        <th class="px-4 py-3">Klasifikasi Arsip</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($items as $row)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-slate-900">{{ $row->nama }}</p>
                            </td>
                            <td class="px-4 py-3.5">
                                @if($row->klasifikasiArsip)
                                    <span class="font-mono text-xs font-bold text-[#004282]">{{ $row->klasifikasiArsip->kode }}</span>
                                @else
                                    <span class="text-[11px] italic text-slate-400">Belum ditetapkan</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[10.5px] font-bold {{ $row->is_active ? 'border-emerald-200 bg-emerald-50 text-[#067A4D]' : 'border-slate-200 bg-slate-100 text-slate-600' }}">
                                    {{ $row->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                            @click="openEdit({{ Js::from([
                                                'nama' => $row->nama,
                                                'klasifikasi_arsip_id' => $row->klasifikasi_arsip_id ? (string) $row->klasifikasi_arsip_id : '',
                                                'is_active' => $row->is_active ? '1' : '0',
                                                'update_url' => route('admin.sub-kegiatan.update', $row),
                                            ]) }})"
                                            title="Edit Sub Kegiatan"
                                            class="rounded-lg border border-slate-300 bg-white p-1.5 text-slate-600 hover:border-[#004282] hover:text-[#004282]">
                                        <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                    </button>
                                    <button type="button"
                                            @click="openConfirm('Konfirmasi Penghapusan', 'Apakah Anda yakin ingin menghapus sub kegiatan {{ addslashes($row->nama) }}?', '{{ route('admin.sub-kegiatan.destroy', $row) }}')"
                                            title="Hapus Sub Kegiatan"
                                            class="rounded-lg border border-red-200 bg-white p-1.5 text-red-600 hover:bg-red-50">
                                        <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-12 text-center">
                                <i data-lucide="folder-kanban" class="mx-auto h-9 w-9 text-slate-300"></i>
                                <p class="mt-2 text-sm font-semibold text-slate-700">Belum ada data sub kegiatan</p>
                                <p class="mt-0.5 text-xs text-slate-500">Klik tombol <strong>Tambah Sub Kegiatan</strong> untuk menambahkan data baru dari kode klasifikasi resmi OT, PM, atau HM.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 px-5 py-3 text-xs text-slate-500">
            <span>Halaman {{ $items->currentPage() }} dari {{ max(1, $items->lastPage()) }}</span>
            <div>{{ $items->links() }}</div>
        </div>
    </div>

    {{-- Modal Tambah Sub-Kegiatan (3 field: Nama Sub Kegiatan, Klasifikasi Arsip, Status) --}}
    <div x-show="createOpen" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div @click="createOpen = false" class="fixed inset-0 bg-slate-900/45 backdrop-blur-[1px]"></div>
        <div class="relative z-10 w-full max-w-md rounded-2xl border border-slate-200 bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h2 class="text-base font-bold text-slate-900">Tambah Sub Kegiatan</h2>
                <button type="button" @click="createOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>
            <form method="POST" action="{{ route('admin.sub-kegiatan.store') }}" class="p-6 space-y-4">
                @csrf
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Nama Sub Kegiatan</label>
                    <input type="text" name="nama" x-model="form.nama" required placeholder="Contoh: Pengelolaan Media Sosial"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-xs outline-none focus:border-[#004282] focus:ring-2 focus:ring-[#004282]/15">
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Klasifikasi Arsip</label>
                        <select name="klasifikasi_arsip_id" x-model="form.klasifikasi_arsip_id" @change="onPickArsip()" required
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-xs font-mono outline-none focus:border-[#004282] focus:ring-2 focus:ring-[#004282]/15">
                            <option value="">OT.01</option>
                            @foreach(['OT' => 'OT — Organisasi & Tata Laksana', 'HM' => 'HM — Hubungan Masyarakat', 'PM' => 'PM — Pemberdayaan Masyarakat'] as $root => $groupLabel)
                                <optgroup label="{{ $groupLabel }}">
                                    @foreach($klasifikasiList->where('kode_utama', $root) as $ar)
                                        <option value="{{ $ar->id }}">{{ $ar->kode }} — {{ $ar->nama }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        <p x-show="selectedKode()" x-cloak class="mt-1 text-[10.5px] font-semibold text-[#004282]">
                            Kode: <span class="font-mono" x-text="selectedKode()"></span>
                        </p>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Status</label>
                        <select name="is_active" x-model="form.is_active" required
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-xs outline-none focus:border-[#004282] focus:ring-2 focus:ring-[#004282]/15">
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="flex justify-end gap-2.5 border-t border-slate-100 pt-4">
                    <button type="button" @click="createOpen = false" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#004282] px-5 py-2 text-xs font-semibold text-white hover:bg-[#003163]">Simpan Sub Kegiatan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Sub-Kegiatan (persis 3 field yang sama) --}}
    <div x-show="editOpen" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div @click="editOpen = false" class="fixed inset-0 bg-slate-900/45 backdrop-blur-[1px]"></div>
        <div class="relative z-10 w-full max-w-md rounded-2xl border border-slate-200 bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h2 class="text-base font-bold text-slate-900">Edit Sub Kegiatan</h2>
                <button type="button" @click="editOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>
            <form :action="editUrl" method="POST" class="p-6 space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Nama Sub Kegiatan</label>
                    <input type="text" name="nama" x-model="form.nama" required placeholder="Contoh: Pengelolaan Media Sosial"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-xs outline-none focus:border-[#004282] focus:ring-2 focus:ring-[#004282]/15">
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Klasifikasi Arsip</label>
                        <select name="klasifikasi_arsip_id" x-model="form.klasifikasi_arsip_id" @change="onPickArsip()" required
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-xs font-mono outline-none focus:border-[#004282] focus:ring-2 focus:ring-[#004282]/15">
                            <option value="">OT.01</option>
                            @foreach(['OT' => 'OT — Organisasi & Tata Laksana', 'HM' => 'HM — Hubungan Masyarakat', 'PM' => 'PM — Pemberdayaan Masyarakat'] as $root => $groupLabel)
                                <optgroup label="{{ $groupLabel }}">
                                    @foreach($klasifikasiList->where('kode_utama', $root) as $ar)
                                        <option value="{{ $ar->id }}">{{ $ar->kode }} — {{ $ar->nama }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        <p x-show="selectedKode()" x-cloak class="mt-1 text-[10.5px] font-semibold text-[#004282]">
                            Kode: <span class="font-mono" x-text="selectedKode()"></span>
                        </p>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Status</label>
                        <select name="is_active" x-model="form.is_active" required
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-xs outline-none focus:border-[#004282] focus:ring-2 focus:ring-[#004282]/15">
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="flex justify-end gap-2.5 border-t border-slate-100 pt-4">
                    <button type="button" @click="editOpen = false" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#004282] px-5 py-2 text-xs font-semibold text-white hover:bg-[#003163]">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function subKegiatanPage(cfg) {
    return {
        arsip: cfg.arsip || [],
        createOpen: false,
        editOpen: false,
        editUrl: '',
        lastAutoNama: '',
        form: { nama: '', klasifikasi_arsip_id: '', is_active: '1' },
        selectedArsip() {
            return this.arsip.find(a => String(a.id) === String(this.form.klasifikasi_arsip_id));
        },
        selectedKode() {
            return this.selectedArsip()?.kode || '';
        },
        onPickArsip() {
            const picked = this.selectedArsip();
            if (!picked) return;
            // Isi nama otomatis bila masih kosong atau masih hasil pilihan sebelumnya
            if (!this.form.nama || this.form.nama === this.lastAutoNama) {
                this.form.nama = picked.nama;
                this.lastAutoNama = picked.nama;
            }
        },
        openCreate() {
            this.form = { nama: '', klasifikasi_arsip_id: '', is_active: '1' };
            this.lastAutoNama = '';
            this.editOpen = false;
            this.createOpen = true;
            this.$nextTick(() => window.lucideRefresh && window.lucideRefresh());
        },
        openEdit(item) {
            this.form = {
                nama: item.nama || '',
                klasifikasi_arsip_id: item.klasifikasi_arsip_id || '',
                is_active: item.is_active || '1',
            };
            this.lastAutoNama = '';
            this.editUrl = item.update_url;
            this.createOpen = false;
            this.editOpen = true;
            this.$nextTick(() => window.lucideRefresh && window.lucideRefresh());
        },
    };
}
</script>
@endpush
