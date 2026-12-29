@extends('layouts.admin')

@section('title', 'Master MAK & Struktur Anggaran')
@section('breadcrumb')
    <span class="font-medium text-blue-100">SIKOM</span>
    <span class="mx-1.5 text-white/60">/</span>
    <span class="font-medium text-blue-100">Master</span>
    <span class="mx-1.5 text-white/60">/</span>
    <span class="font-bold text-white">Master MAK</span>
@endsection
@section('header_badge')
    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[11px] font-semibold text-white">
        <i data-lucide="file-spreadsheet" class="h-3.5 w-3.5"></i>
        Mata Anggaran Keluaran — TA {{ $tahun }}
    </span>
@endsection

@section('content')
@php
    $allIdsWithChildren = array_keys($hasChildrenMap);
    $defaultExpanded = $allIdsWithChildren;
@endphp
<div class="space-y-5" x-data="makTree({
    expanded: @js($hasFilter ? $allIdsWithChildren : $defaultExpanded),
    allExpandable: @js($allIdsWithChildren),
    ancestors: @js($parentPathMap),
    hasFilter: {{ $hasFilter ? 'true' : 'false' }},
})">
    <div>
        <h1 class="text-xl font-extrabold tracking-tight text-slate-900 sm:text-[23px]">Master MAK &amp; Struktur Anggaran</h1>
        <p class="mt-0.5 text-xs text-slate-500 sm:text-[13px]">
            Struktur anggaran Program hingga Item Belanja sesuai laporan SP2D TA {{ $tahun }}. Arahkan kursor ke garis pemisah baris untuk menambah data baru.
        </p>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('admin.mak.index') }}" class="sim-card flex flex-wrap items-center gap-3 p-3.5">
        <div class="relative min-w-[200px] flex-1">
            <i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari kode, kegiatan, MAK, atau item..."
                   class="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-xs outline-none focus:border-[#004282]">
        </div>
        <select name="level" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <option value="">Semua Level (Lengkap)</option>
            @foreach(\App\Models\MakStruktur::LEVELS as $lvKey => $lvLabel)
                <option value="{{ $lvKey }}" @selected(($filters['level'] ?? '') === $lvKey)>{{ $lvLabel }}</option>
            @endforeach
        </select>
        <select name="status" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <option value="">Semua Status</option>
            <option value="aktif" @selected(($filters['status'] ?? '') === 'aktif')>Aktif</option>
            <option value="nonaktif" @selected(($filters['status'] ?? '') === 'nonaktif')>Nonaktif</option>
        </select>
        @if($availableYears->count() > 1)
            <select name="tahun" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                @foreach($availableYears as $yr)
                    <option value="{{ $yr }}" @selected($tahun == $yr)>TA {{ $yr }}</option>
                @endforeach
            </select>
        @endif
        <button type="button" @click="toggleAll()"
                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
            <i data-lucide="chevrons-up-down" class="h-3.5 w-3.5"></i>
            <span x-text="isAllExpanded() ? 'Tutup Semua' : 'Buka Semua'"></span>
        </button>
        <span class="ml-auto text-xs font-semibold text-slate-500">
            Menampilkan {{ count($rows) }} / {{ $totalBaris }} baris ({{ $totalAkunMak }} Akun MAK unik)
        </span>
    </form>

    {{-- Tree Table with Hover Divider "+" Row Inserter (matching Tambah MAK.png!) --}}
    <div class="sim-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[920px] border-separate border-spacing-0 text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="w-[230px] px-5 py-3">Kode &amp; Struktur</th>
                        <th class="px-4 py-3">Uraian</th>
                        <th class="px-4 py-3 text-right whitespace-nowrap">Pagu Revisi</th>
                        <th class="px-4 py-3 text-right whitespace-nowrap">Realisasi s.d.</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="w-[100px] px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $node)
                        @php
                            $depth = $node->depth;
                            $hasChildren = isset($hasChildrenMap[$node->id]);
                            $isMakCode = $node->level === 'akun';
                            $isBold = in_array($node->level, ['program', 'kegiatan', 'akun'], true);
                            $indentPx = $depth * 18;
                        @endphp
                        <tr x-show="isVisible({{ $node->id }})"
                            class="transition hover:bg-slate-50/90 {{ in_array($node->level, ['program', 'kegiatan'], true) ? 'bg-slate-50/40' : '' }}">
                            <td class="px-5 py-2.5 whitespace-nowrap">
                                <div class="flex items-center gap-1.5" style="padding-left: {{ $indentPx }}px">
                                    @if($hasChildren && !$hasFilter)
                                        <button type="button" @click="toggle({{ $node->id }})"
                                                class="flex h-5 w-5 shrink-0 items-center justify-center rounded text-slate-500 hover:bg-slate-200/70">
                                            <svg :class="expanded.includes({{ $node->id }}) ? 'rotate-90' : ''"
                                                 class="h-3.5 w-3.5 transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                                <polyline points="9 18 15 12 9 6"/>
                                            </svg>
                                        </button>
                                    @else
                                        <span class="inline-block w-5 shrink-0"></span>
                                    @endif
                                    <span class="font-mono text-[11.5px] {{ $isMakCode ? 'font-bold text-[#004282]' : ($isBold ? 'font-bold text-slate-800' : 'text-slate-600') }}">
                                        {{ $node->kode }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-2.5">
                                <p class="{{ $isBold ? 'font-bold text-slate-900' : 'text-slate-700' }}">{{ $node->uraian }}</p>
                            </td>
                            <td class="px-4 py-2.5 text-right font-mono tabular-nums {{ $isBold ? 'font-bold text-slate-900' : 'text-slate-700' }} whitespace-nowrap">
                                Rp{{ number_format((float) $node->pagu_revisi, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-2.5 text-right font-mono tabular-nums text-slate-600 whitespace-nowrap">
                                Rp{{ number_format((float) $node->realisasi_sd, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-2.5">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[10.5px] font-bold {{ $node->is_active ? 'border-emerald-200 bg-emerald-50 text-[#067A4D]' : 'border-slate-200 bg-slate-100 text-slate-600' }}">
                                    {{ $node->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-5 py-2.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                            @click="editNode = {{ Js::from([
                                                'kode' => $node->kode,
                                                'uraian' => $node->uraian,
                                                'level' => $node->level_label,
                                                'pagu_awal' => $node->pagu_awal !== null ? (float) $node->pagu_awal : '',
                                                'pagu_revisi' => (float) $node->pagu_revisi,
                                                'realisasi_sd' => (float) $node->realisasi_sd,
                                                'lock_pagu' => (float) $node->lock_pagu,
                                                'sisa_anggaran' => (float) $node->sisa_anggaran,
                                                'is_active' => $node->is_active ? '1' : '0',
                                                'update_url' => route('admin.mak.update', $node),
                                            ]) }}; $nextTick(() => window.lucideRefresh && window.lucideRefresh())"
                                            title="Edit {{ $node->kode }}"
                                            class="rounded-lg border border-slate-300 bg-white p-1.5 text-slate-600 hover:border-[#004282] hover:text-[#004282]">
                                        <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                    </button>
                                    <button type="button"
                                            @click="openConfirm('Konfirmasi Penghapusan', 'Apakah Anda yakin ingin menghapus akun/struktur {{ addslashes($node->kode) }} ({{ addslashes(\Illuminate\Support\Str::limit($node->uraian, 80)) }}) beserta sub-datanya?', '{{ route('admin.mak.destroy', $node) }}')"
                                            title="Hapus {{ $node->kode }}"
                                            class="rounded-lg border border-red-200 bg-white p-1.5 text-red-600 hover:bg-red-50">
                                        <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>

                        {{-- Garis pemisah interaktif antar baris: hover -> muncul garis biru + tombol "+" bulat! --}}
                        <tr x-show="isVisible({{ $node->id }})" class="h-[6px] group/divider">
                            <td colspan="6" class="relative p-0">
                                <button type="button"
                                        @click="openInline({{ $node->id }}, {{ $node->parent_id ?? 'null' }}, '{{ $node->level }}', '{{ addslashes($node->kode) }}')"
                                        title="Tambah baris baru di bawah {{ $node->kode }}"
                                        class="absolute inset-x-0 -top-[5px] z-10 flex h-[16px] w-full cursor-pointer items-center focus:outline-none">
                                    {{-- Thin divider line (subtle slate by default, vivid blue on hover/active) --}}
                                    <span class="block w-full transition-all duration-150"
                                          :class="inlineAfterId === {{ $node->id }}
                                              ? 'h-[2px] bg-[#004282]'
                                              : 'h-[1px] bg-slate-200 group-hover/divider:h-[2px] group-hover/divider:bg-[#004282]'"></span>
                                    {{-- Circular blue "+" icon sitting right on the line --}}
                                    <span class="absolute left-5 flex h-5 w-5 items-center justify-center rounded-full bg-[#004282] text-white shadow-md transition-all duration-150"
                                          :class="inlineAfterId === {{ $node->id }}
                                              ? 'scale-100 opacity-100'
                                              : 'scale-75 opacity-0 group-hover/divider:scale-100 group-hover/divider:opacity-100'">
                                        <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round">
                                            <line x1="12" y1="5" x2="12" y2="19"/>
                                            <line x1="5" y1="12" x2="19" y2="12"/>
                                        </svg>
                                    </span>
                                </button>
                            </td>
                        </tr>

                        {{-- Inline Row Add Form (Muncul tepat setelah garis "+" diklik!) --}}
                        <tr x-show="inlineAfterId === {{ $node->id }}" x-cloak class="border-b-2 border-[#004282]/30 bg-[#EBF3FB]/60">
                            <td colspan="6" class="px-5 py-3">
                                <form method="POST" action="{{ route('admin.mak.store') }}" class="flex flex-wrap items-center gap-2.5">
                                    @csrf
                                    <input type="hidden" name="tahun_anggaran" value="{{ $tahun }}">
                                    <input type="hidden" name="parent_id" :value="inlineParentId">
                                    <input type="text" name="kode" required placeholder="Kode & Struktur"
                                           class="w-44 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-mono outline-none focus:border-[#004282]">
                                    <input type="text" name="uraian" required placeholder="Isi uraian..."
                                           class="min-w-[220px] flex-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs outline-none focus:border-[#004282]">
                                    <input type="number" name="pagu_revisi" required min="0" step="1" value="0" placeholder="Pagu Revisi"
                                           class="w-36 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-mono text-right outline-none focus:border-[#004282]">
                                    <select name="is_active" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs outline-none focus:border-[#004282]">
                                        <option value="1">Aktif</option>
                                        <option value="0">Nonaktif</option>
                                    </select>
                                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-[#004282] px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-[#003163]">
                                        <i data-lucide="check" class="h-3.5 w-3.5"></i>
                                        <span>Simpan</span>
                                    </button>
                                    <button type="button" @click="inlineAfterId = null" title="Batal"
                                            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-bold text-slate-600 hover:bg-slate-100">
                                        ×
                                    </button>
                                </form>
                                <p class="mt-1.5 text-[10.5px] text-slate-600">
                                    Ditambahkan di bawah struktur induk: <strong x-text="inlineParentLabel"></strong>
                                </p>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-xs text-slate-500">
                                Belum ada data struktur MAK yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Riwayat Revisi Pagu MAK --}}
    @if($revisiLogs->isNotEmpty())
        <section class="sim-card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-3.5">
                <h2 class="text-sm font-bold text-slate-900">Riwayat Revisi Anggaran MAK</h2>
                <p class="text-[11.5px] text-slate-500">Catatan perubahan pagu revisi yang dilakukan melalui aplikasi SIKOM.</p>
            </div>
            <div class="divide-y divide-slate-100">
                @foreach($revisiLogs as $log)
                    <div class="flex flex-wrap items-center justify-between gap-2 px-5 py-3 text-xs">
                        <div>
                            <span class="font-mono font-bold text-[#004282]">{{ $log->mak?->kode }}</span>
                            <span class="text-slate-700"> — {{ \Illuminate\Support\Str::limit($log->mak?->uraian ?? '-', 65) }}</span>
                            <p class="mt-0.5 text-[11px] text-slate-500">
                                Rp{{ number_format((float)$log->pagu_lama, 0, ',', '.') }} → <strong>Rp{{ number_format((float)$log->pagu_baru, 0, ',', '.') }}</strong>
                                @if($log->alasan) — {{ $log->alasan }} @endif
                            </p>
                        </div>
                        <div class="text-right text-[11px] text-slate-400">
                            <p class="font-semibold text-slate-600">{{ $log->user?->name ?? 'Sistem' }}</p>
                            <p>{{ $log->created_at?->format('d M Y, H:i') }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Modal Edit MAK --}}
    <div x-show="editNode" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div @click="editNode = null" class="fixed inset-0 bg-slate-900/45 backdrop-blur-[1px]"></div>
        <div class="relative z-10 w-full max-w-lg rounded-2xl border border-slate-200 bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Edit Kode &amp; Struktur</h2>
                    <p class="text-[11px] text-slate-500" x-text="'Level: ' + (editNode?.level ?? '')"></p>
                </div>
                <button type="button" @click="editNode = null" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>
            <form :action="editNode?.update_url" method="POST" class="p-6 space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Kode &amp; Struktur <span class="text-red-500">*</span></label>
                    <input type="text" name="kode" required :value="editNode?.kode"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Uraian <span class="text-red-500">*</span></label>
                    <input type="text" name="uraian" required :value="editNode?.uraian"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Pagu Revisi (Rp) <span class="text-red-500">*</span></label>
                        <input type="number" name="pagu_revisi" required min="0" step="1" :value="editNode?.pagu_revisi"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Status</label>
                        <select name="is_active" :value="editNode?.is_active" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Pagu Awal (Rp, opsional)</label>
                        <input type="number" name="pagu_awal" min="0" step="1" :value="editNode?.pagu_awal" placeholder="Belum tersedia di Excel"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Alasan Revisi (opsional)</label>
                        <input type="text" name="alasan_revisi" placeholder="Catatan revisi anggaran..."
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    </div>
                </div>
                <div class="rounded-lg bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-[11px] text-slate-600">
                    Realisasi s.d. periode: <strong x-text="'Rp' + Number(editNode?.realisasi_sd || 0).toLocaleString('id-ID')"></strong> |
                    Lock Pagu: <strong x-text="'Rp' + Number(editNode?.lock_pagu || 0).toLocaleString('id-ID')"></strong>
                </div>
                <div class="flex justify-end gap-2.5 border-t border-slate-100 pt-4">
                    <button type="button" @click="editNode = null" class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#004282] px-5 py-2 text-xs font-semibold text-white hover:bg-[#003163]">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function makTree(cfg) {
    return {
        expanded: cfg.expanded || [],
        allExpandable: cfg.allExpandable || [],
        ancestors: cfg.ancestors || {},
        hasFilter: cfg.hasFilter || false,
        editNode: null,
        inlineAfterId: null,
        inlineParentId: null,
        inlineParentLabel: '',
        isVisible(id) {
            if (this.hasFilter) return true;
            const list = this.ancestors[id] || [];
            return list.every(pid => this.expanded.includes(pid));
        },
        toggle(id) {
            if (this.expanded.includes(id)) {
                this.expanded = this.expanded.filter(x => x !== id);
            } else {
                this.expanded.push(id);
            }
        },
        isAllExpanded() {
            return this.allExpandable.length > 0 && this.expanded.length >= this.allExpandable.length;
        },
        toggleAll() {
            if (this.isAllExpanded()) {
                this.expanded = [];
            } else {
                this.expanded = [...this.allExpandable];
            }
        },
        openInline(nodeId, parentId, nodeLevel, nodeKode) {
            if (this.inlineAfterId === nodeId) {
                this.inlineAfterId = null;
                return;
            }
            this.inlineAfterId = nodeId;
            if (nodeLevel === 'item') {
                this.inlineParentId = parentId ?? '';
                this.inlineParentLabel = 'Sejajar di bawah item ' + nodeKode;
            } else {
                this.inlineParentId = nodeId;
                this.inlineParentLabel = nodeKode + ' (' + nodeLevel + ')';
                if (!this.expanded.includes(nodeId)) {
                    this.expanded.push(nodeId);
                }
            }
            this.$nextTick(() => window.lucideRefresh && window.lucideRefresh());
        },
    };
}
</script>
@endpush
