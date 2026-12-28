@extends('layouts.app')

@section('title', 'Tambah Dinas Luar')
@section('breadcrumb', 'Dinas Luar / Tambah Jadwal')

@php
    $staffPayload = $staffList->map(fn ($s) => [
        'id' => $s->id,
        'name' => $s->name,
        'nip' => $s->nip,
        'kode' => $s->kode_pegawai,
        'jabatan' => $s->jabatan ?? 'Staf Infokom',
        'sub' => $s->subKegiatan?->nama ?? '-',
    ])->values();
    $initialSelected = array_values(array_unique(array_map('intval', old('personel_ids', [$user->id]))));
@endphp

@section('content')
<div class="space-y-5" x-data="dinasLuarForm({
    staff: @js($staffPayload),
    selectedIds: @js($initialSelected),
    picId: {{ $user->id }},
    start: '{{ old('tanggal_berangkat', $defaultStart) }}',
    end: '{{ old('tanggal_pulang', $defaultEnd) }}',
    subKegiatanId: '{{ old('sub_kegiatan_id', $rencanaKerja?->sub_kegiatan_id ?? $user->sub_kegiatan_id ?? '') }}',
    availability: @js($availability),
    checkUrl: '{{ route('dinas-luar.check-conflict') }}',
    paguUrl: '{{ route('rencana-kerja.pagu-summary') }}',
    csrf: '{{ csrf_token() }}',
    linkedToRk: {{ $rencanaKerja ? 'true' : 'false' }},
    transport: {{ (float) old('biaya_transportasi', 800000) }},
    harian: {{ (float) old('biaya_uang_harian', 1520000) }},
    penginapan: {{ (float) old('biaya_penginapan', 0) }},
    lainnya: {{ (float) old('biaya_lainnya', 0) }}
})">
    <div>
        <h1 class="text-xl font-extrabold text-slate-900">Tambah Jadwal Dinas Luar</h1>
        <p class="text-xs text-slate-500">Catat rencana perjalanan dinas beserta pemilihan personel. Sistem otomatis memeriksa potensi bentrok jadwal dinas maupun piket layanan publik.</p>
    </div>

    {{-- Top Conflict / Safe Banner (Matching Prototype) --}}
    <div x-show="conflicts.length > 0" x-cloak
         class="rounded-xl border border-red-200 bg-red-50 p-4 text-xs text-red-800">
        <div class="flex items-start gap-3">
            <div class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-red-100 text-red-600">
                <i data-lucide="alert-triangle" class="h-4 w-4"></i>
            </div>
            <div class="flex-1">
                <p class="font-bold text-red-900">Peringatan Bentrok Jadwal Terdeteksi!</p>
                <p class="mt-0.5">Anggota berikut sudah memiliki jadwal dinas atau piket layanan publik yang beririsan. Ubah tanggal atau personel sebelum menyimpan:</p>
                <ul class="mt-2 space-y-1">
                    <template x-for="(c, idx) in conflicts" :key="idx">
                        <li class="rounded-lg bg-white/80 border border-red-100 px-3 py-1.5">
                            <strong x-text="c.nama"></strong> (<span x-text="c.nip"></span>) —
                            <span x-text="c.kegiatan"></span> di <span x-text="c.tujuan"></span> pada <strong x-text="c.tanggal"></strong>
                        </li>
                    </template>
                </ul>
            </div>
        </div>
    </div>

    <div x-show="conflicts.length === 0 && start && end && selectedIds.length > 0" x-cloak
         class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs text-emerald-800">
        <i data-lucide="check-circle-2" class="h-4 w-4 shrink-0 text-[#08A956]"></i>
        <span><strong>Tidak Ada Bentrok Jadwal:</strong> Seluruh personel yang dipilih tersedia pada rentang tanggal tersebut.</span>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        {{-- Left Main Form --}}
        <form method="POST" action="{{ route('dinas-luar.store') }}" class="sim-card divide-y divide-slate-100 lg:col-span-8">
            @csrf
            @if($rencanaKerja)
                <input type="hidden" name="rencana_kerja_id" value="{{ $rencanaKerja->id }}">
            @endif

            {{-- Bagian A — Informasi Perjalanan Dinas --}}
            <div class="p-5 sm:p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="flex h-6 w-6 items-center justify-center rounded-md bg-[#004282] text-[11px] font-bold text-white">A</span>
                        <h2 class="text-sm font-bold text-slate-900">Informasi Perjalanan Dinas</h2>
                    </div>
                    <span class="rounded-full bg-amber-50 border border-amber-200 px-2.5 py-0.5 text-[10.5px] font-semibold text-amber-700">
                        Menunggu Nomor Surat (jika kosong)
                    </span>
                </div>

                @if($rencanaKerja)
                    <div class="rounded-lg border border-sky-200 bg-sky-50 px-3.5 py-2.5 text-xs text-[#004282]">
                        Terhubung ke Rencana Kerja: <strong>{{ $rencanaKerja->nama_kegiatan }}</strong> (anggaran tidak dihitung ganda).
                    </div>
                @endif

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Nama Kegiatan <span class="text-red-500">*</span></label>
                        <input type="text" name="nama_kegiatan" value="{{ old('nama_kegiatan', $rencanaKerja?->nama_kegiatan ?? '') }}" required
                               placeholder="contoh: KIE Masyarakat"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-[#004282]">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Sub-Kegiatan <span class="text-red-500">*</span></label>
                        <select name="sub_kegiatan_id" x-model="subKegiatanId" @change="fetchPagu()" required
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-[#004282]">
                            <option value="">-- Pilih Sub-Kegiatan --</option>
                            @foreach($subKegiatanList as $sub)
                                <option value="{{ $sub->id }}">{{ $sub->kode }} — {{ $sub->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Tujuan Kabupaten/Kota <span class="text-red-500">*</span></label>
                        <input type="text" name="tujuan" value="{{ old('tujuan') }}" required
                               placeholder="contoh: Kota Metro"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-[#004282]">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Tanggal Berangkat <span class="text-red-500">*</span></label>
                        <input type="date" name="tanggal_berangkat" x-model="start" @change="runConflictCheck(); fetchPagu()" required
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#004282]">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Tanggal Pulang <span class="text-red-500">*</span></label>
                        <input type="date" name="tanggal_pulang" x-model="end" @change="runConflictCheck()" required
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#004282]">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Nomor Surat Tugas (Opsional)</label>
                        <input type="text" name="nomor_surat_tugas" value="{{ old('nomor_surat_tugas') }}"
                               placeholder="Diisi jika sudah diterbitkan persuratan"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-[#004282]">
                        <p class="mt-1 text-[10.5px] text-slate-400">Sistem tidak membuat nomor surat secara otomatis.</p>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Dasar Penugasan / Catatan</label>
                        <input type="text" name="dasar_penugasan" value="{{ old('dasar_penugasan') }}"
                               placeholder="Uraian singkat maksud perjalanan dinas"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-[#004282]">
                    </div>
                </div>
            </div>

            {{-- Bagian B — Multi-Select Personel dengan Deteksi Bentrok --}}
            <div class="p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="flex h-6 w-6 items-center justify-center rounded-md bg-[#004282] text-[11px] font-bold text-white">B</span>
                        <h2 class="text-sm font-bold text-slate-900">Pemilihan Personel (Master Pegawai)</h2>
                    </div>
                    <span x-show="checkingConflict" x-cloak class="text-[11px] font-medium text-[#004282]">Memeriksa jadwal...</span>
                </div>

                {{-- Selected chips --}}
                <div class="flex flex-wrap gap-2">
                    <template x-for="id in selectedIds" :key="id">
                        <span class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold"
                              :class="isAvailable(id) ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-red-200 bg-red-50 text-red-700'">
                            <span x-text="getStaff(id)?.name + (id === picId ? ' (PIC)' : '')"></span>
                            <button type="button" x-show="id !== picId" @click="togglePerson(id)" class="ml-0.5 hover:text-red-600">×</button>
                            <input type="hidden" name="personel_ids[]" :value="id">
                        </span>
                    </template>
                </div>

                {{-- Dropdown Multi-select matching prototype --}}
                <div class="relative" @click.outside="dropdownOpen = false">
                    <button type="button" @click="dropdownOpen = !dropdownOpen"
                            class="flex w-full items-center justify-between rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-left text-sm text-slate-700 hover:border-[#004282]">
                        <span x-text="selectedIds.length + ' personel dipilih (klik untuk menambah/mengubah)'"></span>
                        <i data-lucide="chevrons-up-down" class="h-4 w-4 text-slate-400"></i>
                    </button>

                    <div x-show="dropdownOpen" x-cloak
                         class="absolute z-20 mt-1 max-h-72 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white p-2 shadow-lg space-y-1">
                        <template x-for="person in staff" :key="person.id">
                            <button type="button"
                                    @click="person.id !== picId && togglePerson(person.id)"
                                    class="flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2 text-left text-xs transition"
                                    :class="selectedIds.includes(person.id) ? 'bg-blue-50 border border-[#004282]/30' : 'hover:bg-slate-50 border border-transparent'">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <input type="checkbox" :checked="selectedIds.includes(person.id)" :disabled="person.id === picId"
                                           class="pointer-events-none rounded border-slate-300 text-[#004282]">
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900 truncate">
                                            <span x-text="person.name"></span>
                                            <span class="font-normal text-slate-500" x-text="'• ' + person.kode"></span>
                                            <span x-show="person.id === picId" class="ml-1 rounded bg-[#004282] px-1.5 py-0.5 text-[9px] font-bold text-white">PIC</span>
                                        </p>
                                        <p class="text-[11px] text-slate-500 truncate" x-text="person.nip + ' — ' + person.jabatan"></p>
                                        <p x-show="!isAvailable(person.id)" class="text-[10.5px] font-medium text-red-600 truncate"
                                           x-text="'Bentrok: ' + (availability[person.id]?.reason || '')"></p>
                                    </div>
                                </div>
                                <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-bold"
                                      :class="isAvailable(person.id) ? 'bg-emerald-100 text-[#08A956]' : 'bg-red-100 text-red-600'"
                                      x-text="isAvailable(person.id) ? 'Tersedia' : 'Bentrok'"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Bagian C — Estimasi Biaya & Pagu --}}
            <div class="p-5 sm:p-6 space-y-4">
                <div class="flex items-center gap-2">
                    <span class="flex h-6 w-6 items-center justify-center rounded-md bg-[#004282] text-[11px] font-bold text-white">C</span>
                    <h2 class="text-sm font-bold text-slate-900">Rincian Estimasi Biaya</h2>
                </div>

                <div class="rounded-xl border border-slate-200 bg-[#F5F7FA] p-4" x-show="pagu.tersedia">
                    <div class="grid grid-cols-3 gap-3 text-xs">
                        <div>
                            <p class="text-[10.5px] font-semibold uppercase text-slate-400">Pagu Awal</p>
                            <p class="mt-0.5 font-bold text-slate-900" x-text="formatRp(pagu.pagu_awal)"></p>
                        </div>
                        <div>
                            <p class="text-[10.5px] font-semibold uppercase text-slate-400">Estimasi Pengajuan</p>
                            <p class="mt-0.5 font-bold text-[#004282]" x-text="formatRp(totalBiaya())"></p>
                        </div>
                        <div>
                            <p class="text-[10.5px] font-semibold uppercase text-slate-400">Sisa Pagu Setelahnya</p>
                            <p class="mt-0.5 font-extrabold"
                               :class="sisaSetelah() < 0 ? 'text-red-600' : 'text-[#08A956]'"
                               x-text="formatRp(sisaSetelah())"></p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Biaya Transportasi (Rp)</label>
                        <input type="number" name="biaya_transportasi" x-model.number="transport" min="0" step="1000" required
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Uang Harian (Rp)</label>
                        <input type="number" name="biaya_uang_harian" x-model.number="harian" min="0" step="1000" required
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Biaya Penginapan (Rp)</label>
                        <input type="number" name="biaya_penginapan" x-model.number="penginapan" min="0" step="1000" required
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <label class="mt-1.5 inline-flex items-center gap-1.5 text-[11px] text-slate-600">
                            <input type="checkbox" name="ada_penginapan" value="1" :checked="penginapan > 0" class="rounded border-slate-300 text-[#004282]">
                            Perjalanan memerlukan penginapan (hotel)
                        </label>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Biaya Lainnya (Rp)</label>
                        <input type="number" name="biaya_lainnya" x-model.number="lainnya" min="0" step="1000" required
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 rounded-xl border border-sky-200 bg-sky-50/70 p-4 sm:grid-cols-2">
                    <div>
                        <p class="text-[11px] font-semibold uppercase text-slate-500">Total Estimasi Biaya</p>
                        <p class="mt-0.5 text-lg font-extrabold text-[#004282]" x-text="formatRp(totalBiaya())"></p>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold uppercase text-slate-500">Estimasi per Personel (<span x-text="selectedIds.length"></span> orang)</p>
                        <p class="mt-0.5 text-lg font-bold text-slate-800" x-text="formatRp(perPersonel())"></p>
                    </div>
                </div>
            </div>

            {{-- Bagian D — Dokumen Resmi (Tautan) --}}
            <div class="p-5 sm:p-6 space-y-4">
                <div class="flex items-center gap-2">
                    <span class="flex h-6 w-6 items-center justify-center rounded-md bg-[#004282] text-[11px] font-bold text-white">D</span>
                    <h2 class="text-sm font-bold text-slate-900">Tautan Dokumen Resmi (Opsional)</h2>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Link Surat Tugas (jika sudah terbit)</label>
                        <input type="url" name="link_surat_tugas" value="{{ old('link_surat_tugas') }}" placeholder="https://drive.google.com/..."
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Link SPPD (jika sudah terbit)</label>
                        <input type="url" name="link_sppd" value="{{ old('link_sppd') }}" placeholder="https://drive.google.com/..."
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="rounded-lg border border-blue-200 bg-blue-50/70 p-3 text-[11.5px] text-[#004282]">
                    <strong>Status Keterpaduan Sistem:</strong> Aplikasi ini mencatat jadwal dan tautan dokumen yang diterbitkan oleh bagian persuratan/kearsipan. Aplikasi tidak menerbitkan nomor atau surat tugas resmi palsu.
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2.5 bg-slate-50 px-5 py-4 sm:px-6 rounded-b-xl">
                <button type="submit" name="action" value="draft"
                        class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                    Simpan Draft
                </button>
                <button type="submit" name="action" value="submit"
                        :disabled="conflicts.length > 0"
                        :class="conflicts.length > 0 ? 'opacity-50 cursor-not-allowed' : 'hover:bg-[#003163]'"
                        class="rounded-xl bg-[#004282] px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition">
                    Simpan Jadwal Dinas
                </button>
            </div>
        </form>

        {{-- Right Card: Pengajuan Saya --}}
        <div class="space-y-4 lg:col-span-4">
            <div class="sim-card p-5">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900">Pengajuan Saya</h3>
                    <span class="text-[11px] font-semibold text-slate-400">Terbaru</span>
                </div>
                <div class="mt-4 space-y-3">
                    @forelse($pengajuanSaya as $ps)
                        <a href="{{ route('dinas-luar.show', $ps) }}" class="block rounded-xl border border-slate-200 p-3 transition hover:border-[#004282]/40 hover:bg-slate-50">
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-xs font-bold text-slate-900 line-clamp-1">{{ $ps->nama_kegiatan }}</p>
                                <span class="shrink-0 rounded-full border px-2 py-0.5 text-[10px] font-semibold {{ $ps->badge_status_classes }}">{{ $ps->label_status }}</span>
                            </div>
                            <p class="mt-0.5 text-[11px] text-slate-500">{{ $ps->tujuan }}</p>
                            <p class="mt-1.5 text-[11px] font-medium text-slate-600">
                                {{ $ps->tanggal_berangkat->format('d M') }} – {{ $ps->tanggal_pulang->format('d M Y') }} •
                                Rp{{ number_format((float)$ps->estimasi_biaya, 0, ',', '.') }}
                            </p>
                        </a>
                    @empty
                        <p class="text-xs text-slate-500">Belum ada pengajuan dinas luar.</p>
                    @endforelse
                </div>
                <a href="{{ route('dinas-luar.jadwal-saya') }}" class="mt-4 block w-full rounded-lg border border-slate-200 py-2 text-center text-xs font-semibold text-[#004282] hover:bg-slate-50">
                    Lihat Jadwal Dinas Saya
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function dinasLuarForm(config) {
    return {
        staff: config.staff,
        selectedIds: config.selectedIds,
        picId: config.picId,
        start: config.start,
        end: config.end,
        subKegiatanId: config.subKegiatanId,
        availability: config.availability || {},
        conflicts: [],
        dropdownOpen: false,
        checkingConflict: false,
        linkedToRk: config.linkedToRk,
        transport: config.transport,
        harian: config.harian,
        penginapan: config.penginapan,
        lainnya: config.lainnya,
        pagu: { tersedia: false, pagu_awal: 0, dana_terikat: 0, realisasi: 0, sisa_pagu: 0 },
        init() {
            this.runConflictCheck();
            if (this.subKegiatanId) this.fetchPagu();
        },
        getStaff(id) {
            return this.staff.find(s => s.id === id);
        },
        isAvailable(id) {
            return !this.availability[id] || this.availability[id].available !== false;
        },
        togglePerson(id) {
            if (this.selectedIds.includes(id)) {
                this.selectedIds = this.selectedIds.filter(i => i !== id);
            } else {
                this.selectedIds.push(id);
            }
            this.runConflictCheck();
        },
        async runConflictCheck() {
            if (!this.start || !this.end) return;
            this.checkingConflict = true;
            try {
                const res = await fetch(config.checkUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf },
                    body: JSON.stringify({
                        tanggal_berangkat: this.start,
                        tanggal_pulang: this.end,
                        personel_ids: this.selectedIds,
                    }),
                });
                const data = await res.json();
                this.conflicts = data.conflicts || [];
                this.availability = data.availability || {};
            } finally {
                this.checkingConflict = false;
                this.$nextTick(() => window.lucideRefresh && window.lucideRefresh());
            }
        },
        async fetchPagu() {
            if (!this.subKegiatanId) return;
            const year = this.start ? this.start.substring(0, 4) : new Date().getFullYear();
            const res = await fetch(`${config.paguUrl}?sub_kegiatan_id=${this.subKegiatanId}&tahun=${year}`);
            this.pagu = await res.json();
        },
        totalBiaya() {
            return (Number(this.transport) || 0) + (Number(this.harian) || 0) + (Number(this.penginapan) || 0) + (Number(this.lainnya) || 0);
        },
        perPersonel() {
            return this.selectedIds.length > 0 ? this.totalBiaya() / this.selectedIds.length : 0;
        },
        sisaSetelah() {
            return (Number(this.pagu.sisa_pagu) || 0) - (this.linkedToRk ? 0 : this.totalBiaya());
        },
        formatRp(n) {
            return 'Rp' + Math.round(Number(n) || 0).toLocaleString('id-ID');
        }
    };
}
</script>
@endpush
