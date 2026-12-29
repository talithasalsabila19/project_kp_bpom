@extends('layouts.admin')

@section('title', 'Master Indikator Perjanjian Kinerja')
@section('breadcrumb')
    <span class="font-medium text-blue-100">SIKOM</span>
    <span class="mx-1.5 text-white/60">/</span>
    <span class="font-medium text-blue-100">Master</span>
    <span class="mx-1.5 text-white/60">/</span>
    <span class="font-bold text-white">Master Indikator Perjanjian Kinerja</span>
@endsection
@section('header_badge')
    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[11px] font-semibold text-white">
        <i data-lucide="target" class="h-3.5 w-3.5"></i>
        Target Kinerja Infokom
    </span>
@endsection

@section('content')
<div class="space-y-5" x-data="{ createOpen: false, editItem: null }">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-extrabold tracking-tight text-slate-900 sm:text-[23px]">Master Indikator Perjanjian Kinerja</h1>
            <p class="mt-0.5 text-xs text-slate-500 sm:text-[13px]">Kelola nama indikator, uraian indikator, target, satuan, dan tahun anggaran Perjanjian Kinerja (PK).</p>
        </div>
        <button type="button" @click="createOpen = true; $nextTick(() => window.lucideRefresh && window.lucideRefresh())"
                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-[#004282] px-4 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-[#003163]">
            <i data-lucide="plus" class="h-4 w-4"></i>
            <span>Tambah Indikator PK</span>
        </button>
    </div>

    <form method="GET" action="{{ route('admin.indikator-pk.index') }}" class="sim-card flex flex-wrap items-center gap-3 p-3.5">
        <div class="relative min-w-[220px] flex-1">
            <i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama atau uraian indikator..."
                   class="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-xs outline-none focus:border-[#004282]">
        </div>
        <select name="tahun" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <option value="">Semua Tahun Anggaran</option>
            @foreach($tahunOptions as $yr)
                <option value="{{ $yr }}" @selected((string)($filters['tahun'] ?? '') === (string)$yr)>TA {{ $yr }}</option>
            @endforeach
        </select>
        <span class="ml-auto text-xs font-semibold text-slate-500">Menampilkan {{ $items->total() }} indikator</span>
    </form>

    <div class="sim-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[780px] text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Nama Indikator</th>
                        <th class="px-4 py-3">Uraian Indikator</th>
                        <th class="px-4 py-3 text-right">Target</th>
                        <th class="px-4 py-3">Satuan</th>
                        <th class="px-4 py-3">Tahun</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($items as $row)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 max-w-[260px]">
                                <p class="font-bold text-slate-900">{{ $row->nama }}</p>
                                @if($row->subKegiatan)
                                    <p class="mt-0.5 text-[10.5px] text-slate-400">{{ $row->subKegiatan->kode }} — {{ $row->subKegiatan->nama }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-slate-600 max-w-[300px]">{{ $row->target_deskripsi ?: '-' }}</td>
                            <td class="px-4 py-3.5 text-right font-mono font-bold text-[#004282]">{{ $row->target_display }}</td>
                            <td class="px-4 py-3.5 text-slate-700">{{ $row->satuan ?: '-' }}</td>
                            <td class="px-4 py-3.5 font-semibold text-slate-600 whitespace-nowrap">TA {{ $row->tahun }}</td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                            @click="editItem = {{ Js::from([
                                                'nama' => $row->nama,
                                                'target_deskripsi' => $row->target_deskripsi,
                                                'target_nilai' => $row->target_nilai !== null ? (float) $row->target_nilai : '',
                                                'satuan' => $row->satuan,
                                                'tahun' => $row->tahun,
                                                'sub_kegiatan_id' => $row->sub_kegiatan_id,
                                                'update_url' => route('admin.indikator-pk.update', $row),
                                            ]) }}; $nextTick(() => window.lucideRefresh && window.lucideRefresh())"
                                            title="Edit Indikator"
                                            class="rounded-lg border border-slate-300 bg-white p-1.5 text-slate-600 hover:border-[#004282] hover:text-[#004282]">
                                        <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                    </button>
                                    <button type="button"
                                            @click="openConfirm('Konfirmasi Penghapusan', 'Apakah Anda yakin ingin menghapus indikator PK {{ addslashes($row->nama) }}?', '{{ route('admin.indikator-pk.destroy', $row) }}')"
                                            title="Hapus Indikator"
                                            class="rounded-lg border border-red-200 bg-white p-1.5 text-red-600 hover:bg-red-50">
                                        <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-xs text-slate-500">
                                Belum ada indikator Perjanjian Kinerja.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($items->hasPages())
            <div class="border-t border-slate-100 px-5 py-3">{{ $items->links() }}</div>
        @endif
    </div>

    {{-- Modal Tambah Indikator PK --}}
    <div x-show="createOpen" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div @click="createOpen = false" class="fixed inset-0 bg-slate-900/45 backdrop-blur-[1px]"></div>
        <div class="relative z-10 w-full max-w-lg rounded-2xl border border-slate-200 bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h2 class="text-base font-bold text-slate-900">Tambah Indikator PK</h2>
                <button type="button" @click="createOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>
            <form method="POST" action="{{ route('admin.indikator-pk.store') }}" class="p-6 space-y-4">
                @csrf
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Nama Indikator <span class="text-red-500">*</span></label>
                    <input type="text" name="nama" required placeholder="Contoh: Indeks Kepuasan Layanan Informasi Publik"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Uraian Indikator</label>
                    <textarea name="target_deskripsi" rows="3" placeholder="Penjelasan ringkas pengukuran indikator..."
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"></textarea>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Target <span class="text-red-500">*</span></label>
                        <input type="number" name="target_nilai" required min="0" step="0.01" placeholder="92"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Satuan <span class="text-red-500">*</span></label>
                        <input type="text" name="satuan" required placeholder="Persen (%)"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Tahun <span class="text-red-500">*</span></label>
                        <input type="number" name="tahun" required min="2020" max="2100" value="{{ now()->year + 1 }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Sub-Kegiatan Terkait (opsional)</label>
                    <select name="sub_kegiatan_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                        <option value="">Lintas sub-kegiatan</option>
                        @foreach($subKegiatanList as $sub)
                            <option value="{{ $sub->id }}">{{ $sub->kode }} — {{ $sub->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex justify-end gap-2.5 border-t border-slate-100 pt-4">
                    <button type="button" @click="createOpen = false" class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#004282] px-5 py-2 text-xs font-semibold text-white hover:bg-[#003163]">Simpan Indikator</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Indikator PK --}}
    <div x-show="editItem" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div @click="editItem = null" class="fixed inset-0 bg-slate-900/45 backdrop-blur-[1px]"></div>
        <div class="relative z-10 w-full max-w-lg rounded-2xl border border-slate-200 bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h2 class="text-base font-bold text-slate-900">Edit Indikator PK</h2>
                <button type="button" @click="editItem = null" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>
            <form :action="editItem?.update_url" method="POST" class="p-6 space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Nama Indikator <span class="text-red-500">*</span></label>
                    <input type="text" name="nama" required :value="editItem?.nama"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Uraian Indikator</label>
                    <textarea name="target_deskripsi" rows="3" x-text="editItem?.target_deskripsi ?? ''"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"></textarea>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Target <span class="text-red-500">*</span></label>
                        <input type="number" name="target_nilai" required min="0" step="0.01" :value="editItem?.target_nilai"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Satuan <span class="text-red-500">*</span></label>
                        <input type="text" name="satuan" required :value="editItem?.satuan"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Tahun <span class="text-red-500">*</span></label>
                        <input type="number" name="tahun" required min="2020" max="2100" :value="editItem?.tahun"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Sub-Kegiatan Terkait (opsional)</label>
                    <select name="sub_kegiatan_id" :value="editItem?.sub_kegiatan_id ?? ''" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                        <option value="">Lintas sub-kegiatan</option>
                        @foreach($subKegiatanList as $sub)
                            <option value="{{ $sub->id }}">{{ $sub->kode }} — {{ $sub->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex justify-end gap-2.5 border-t border-slate-100 pt-4">
                    <button type="button" @click="editItem = null" class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#004282] px-5 py-2 text-xs font-semibold text-white hover:bg-[#003163]">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
