@extends('layouts.app')

@section('title', 'Tambah Rencana Kerja')
@section('breadcrumb', 'Rencana Kerja / Tambah Baru')

@section('content')
<div class="space-y-5" x-data="rencanaKerjaForm({
    subKegiatanId: '{{ old('sub_kegiatan_id', $user->sub_kegiatan_id ?? '') }}',
    tahun: '{{ old('tahun', $tahunDefault) }}',
    jenisPeriode: '{{ old('jenis_periode', 'bulanan') }}',
    estimasi: {{ (float) old('estimasi_anggaran', 0) }},
    butuhDinas: {{ old('butuh_dinas_luar', '0') == '1' ? 'true' : 'false' }},
    paguUrl: '{{ route('rencana-kerja.pagu-summary') }}'
})">
    <div class="flex items-start gap-3">
        <a href="{{ route('rencana-kerja.index') }}" title="Kembali" aria-label="Kembali"
           class="mt-0.5 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-[#004282] shadow-sm transition hover:border-[#004282] hover:bg-blue-50">
            <i data-lucide="arrow-left" class="h-4.5 w-4.5"></i>
        </a>
        <div>
            <h1 class="text-xl font-extrabold text-slate-900">Tambah Rencana Kerja Saya</h1>
            <p class="mt-1 text-xs text-slate-500">Catat rencana kegiatan beserta sub-kegiatan, periode, indikator PK, estimasi anggaran, dan tautan bukti dukung.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        {{-- Left Main Form --}}
        <form method="POST" action="{{ route('rencana-kerja.store') }}" class="sim-card divide-y divide-slate-100 lg:col-span-8">
            @csrf

            {{-- Bagian A — Informasi Kegiatan --}}
            <div class="p-5 sm:p-6 space-y-4">
                <div class="flex items-center gap-2">
                    <span class="flex h-6 w-6 items-center justify-center rounded-md bg-[#004282] text-[11px] font-bold text-white">A</span>
                    <h2 class="text-sm font-bold text-slate-900">Informasi Kegiatan</h2>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Nama Kegiatan <span class="text-red-500">*</span></label>
                    <input type="text" name="nama_kegiatan" value="{{ old('nama_kegiatan') }}" required
                           placeholder="contoh: Pelaksanaan KIE Masyarakat Kabupaten Lampung Barat"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-[#004282] focus:ring-2 focus:ring-[#004282]/15">
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Deskripsi Kegiatan</label>
                    <textarea name="deskripsi" rows="3" placeholder="Uraian singkat sasaran, tujuan, dan keluaran kegiatan..."
                              class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-[#004282] focus:ring-2 focus:ring-[#004282]/15">{{ old('deskripsi') }}</textarea>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Sub-Kegiatan (Master Data) <span class="text-red-500">*</span></label>
                        <select name="sub_kegiatan_id" x-model="subKegiatanId" @change="fetchPagu()" required
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-[#004282] focus:ring-2 focus:ring-[#004282]/15">
                            <option value="">-- Pilih Sub-Kegiatan --</option>
                            @foreach($subKegiatanList as $sub)
                                <option value="{{ $sub->id }}">{{ $sub->kode }} — {{ $sub->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">PIC / Penanggung Jawab</label>
                        <input type="text" readonly value="{{ $user->name }} ({{ $user->nip }})"
                               class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm text-slate-600">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Indikator Perjanjian Kinerja (PK)</label>
                        <select name="indikator_pk_id"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-[#004282] focus:ring-2 focus:ring-[#004282]/15">
                            <option value="">-- Pilih Indikator PK --</option>
                            @foreach($indikatorPkList as $pk)
                                <option value="{{ $pk->id }}" @selected(old('indikator_pk_id') == $pk->id)>{{ $pk->kode }} — {{ $pk->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Kode Klasifikasi Arsip BPOM</label>
                        <select name="klasifikasi_arsip_id"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-[#004282] focus:ring-2 focus:ring-[#004282]/15">
                            <option value="">-- Pilih Klasifikasi Arsip --</option>
                            @foreach($arsipList as $ar)
                                <option value="{{ $ar->id }}" @selected(old('klasifikasi_arsip_id') == $ar->id)>{{ $ar->kode }} — {{ $ar->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            {{-- Bagian B — Periode Kegiatan --}}
            <div class="p-5 sm:p-6 space-y-4">
                <div class="flex items-center gap-2">
                    <span class="flex h-6 w-6 items-center justify-center rounded-md bg-[#004282] text-[11px] font-bold text-white">B</span>
                    <h2 class="text-sm font-bold text-slate-900">Periode Kegiatan</h2>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Jenis Periode <span class="text-red-500">*</span></label>
                        <select name="jenis_periode" x-model="jenisPeriode" required
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-[#004282]">
                            <option value="mingguan">Mingguan</option>
                            <option value="bulanan">Bulanan</option>
                            <option value="triwulanan">Triwulanan</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Tahun <span class="text-red-500">*</span></label>
                        <input type="number" name="tahun" x-model="tahun" @change="fetchPagu()" min="2024" max="2035" required
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#004282]">
                    </div>
                    <div x-show="jenisPeriode === 'mingguan'">
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Minggu ke-</label>
                        <select name="minggu_ke" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-[#004282]">
                            @for($w = 1; $w <= 52; $w++)
                                <option value="{{ $w }}" @selected(old('minggu_ke', 1) == $w)>Minggu ke-{{ $w }}</option>
                            @endfor
                        </select>
                    </div>
                    <div x-show="jenisPeriode === 'bulanan'">
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Bulan</label>
                        <select name="bulan_ke" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-[#004282]">
                            @foreach([1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'] as $m => $nm)
                                <option value="{{ $m }}" @selected(old('bulan_ke', now()->month) == $m)>{{ $nm }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div x-show="jenisPeriode === 'triwulanan'" x-cloak>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Triwulan</label>
                        <select name="triwulan" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-[#004282]">
                            <option value="1" @selected(old('triwulan') == 1)>TW I (Jan–Mar)</option>
                            <option value="2" @selected(old('triwulan') == 2)>TW II (Apr–Jun)</option>
                            <option value="3" @selected(old('triwulan') == 3)>TW III (Jul–Sep)</option>
                            <option value="4" @selected(old('triwulan') == 4)>TW IV (Okt–Des)</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Tanggal Mulai <span class="text-red-500">*</span></label>
                        <input type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', now()->toDateString()) }}" required
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#004282]">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Tanggal Selesai <span class="text-red-500">*</span></label>
                        <input type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai', now()->addDays(2)->toDateString()) }}" required
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-[#004282]">
                    </div>
                </div>
            </div>

            {{-- Bagian C — Estimasi Anggaran --}}
            <div class="p-5 sm:p-6 space-y-4">
                <div class="flex items-center gap-2">
                    <span class="flex h-6 w-6 items-center justify-center rounded-md bg-[#004282] text-[11px] font-bold text-white">C</span>
                    <h2 class="text-sm font-bold text-slate-900">Estimasi Anggaran &amp; Informasi Pagu</h2>
                </div>

                {{-- Read-only Pagu Box --}}
                <div class="rounded-xl border border-slate-200 bg-[#F5F7FA] p-4">
                    <template x-if="loadingPagu">
                        <p class="text-xs text-slate-500">Memuat informasi pagu sub-kegiatan...</p>
                    </template>
                    <template x-if="!loadingPagu && pagu.tersedia">
                        <div>
                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 text-xs">
                                <div>
                                    <p class="text-[10.5px] font-semibold uppercase text-slate-400">Pagu Awal</p>
                                    <p class="mt-0.5 font-bold text-slate-900" x-text="formatRp(pagu.pagu_awal)"></p>
                                </div>
                                <div>
                                    <p class="text-[10.5px] font-semibold uppercase text-slate-400">Dana Terikat</p>
                                    <p class="mt-0.5 font-bold text-amber-700" x-text="formatRp(pagu.dana_terikat)"></p>
                                </div>
                                <div>
                                    <p class="text-[10.5px] font-semibold uppercase text-slate-400">Realisasi</p>
                                    <p class="mt-0.5 font-bold text-[#004282]" x-text="formatRp(pagu.realisasi)"></p>
                                </div>
                                <div>
                                    <p class="text-[10.5px] font-semibold uppercase text-slate-400">Estimasi Sisa Pagu</p>
                                    <p class="mt-0.5 font-extrabold" :class="sisaSetelahEstimasi() < 0 ? 'text-red-600' : 'text-[#08A956]'" x-text="formatRp(pagu.sisa_pagu)"></p>
                                </div>
                            </div>
                            <p class="mt-2 text-[11px] text-slate-500">
                                Estimasi sisa pagu setelah komitmen baru ini:
                                <strong :class="sisaSetelahEstimasi() < 0 ? 'text-red-600' : 'text-slate-800'" x-text="formatRp(sisaSetelahEstimasi())"></strong>
                            </p>
                        </div>
                    </template>
                    <template x-if="!loadingPagu && !pagu.tersedia">
                        <p class="text-xs text-slate-500">Pilih sub-kegiatan untuk melihat informasi pagu read-only dari Admin Keuangan.</p>
                    </template>
                </div>

                {{-- Over-budget Alert --}}
                <div x-show="pagu.tersedia && sisaSetelahEstimasi() < 0" x-cloak
                     class="flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 p-3.5 text-xs text-red-800">
                    <i data-lucide="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0 text-red-600"></i>
                    <div>
                        <p class="font-bold">Peringatan: Estimasi Anggaran Melebihi Sisa Pagu!</p>
                        <p class="mt-0.5">Estimasi tidak dapat langsung disimpan sebagai komitmen. Kurangi nominal atau gunakan tombol <strong>Simpan sebagai Draft</strong> untuk koordinasi lebih lanjut.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Estimasi Anggaran Kegiatan (Rp) <span class="text-red-500">*</span></label>
                        <input type="number" name="estimasi_anggaran" x-model.number="estimasi" min="0" step="1000" required
                               placeholder="0"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-[#004282] focus:ring-2 focus:ring-[#004282]/15">
                        <p class="mt-1 text-[11px] text-slate-500">Nilai saat ini: <strong x-text="formatRp(estimasi || 0)"></strong></p>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Keterangan Penggunaan Anggaran</label>
                        <input type="text" name="keterangan_anggaran" value="{{ old('keterangan_anggaran') }}"
                               placeholder="Rincian singkat komponen biaya..."
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-[#004282]">
                    </div>
                </div>
            </div>

            {{-- Bagian D — Kebutuhan Perjalanan Dinas --}}
            <div class="p-5 sm:p-6 space-y-3">
                <div class="flex items-center gap-2">
                    <span class="flex h-6 w-6 items-center justify-center rounded-md bg-[#004282] text-[11px] font-bold text-white">D</span>
                    <h2 class="text-sm font-bold text-slate-900">Kebutuhan Perjalanan Dinas</h2>
                </div>

                <p class="text-xs font-medium text-slate-700">Apakah kegiatan membutuhkan perjalanan dinas?</p>
                <div class="flex items-center gap-5">
                    <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-medium text-slate-700">
                        <input type="radio" name="butuh_dinas_luar" value="1" :checked="butuhDinas" @change="butuhDinas = true"
                               class="text-[#004282] focus:ring-[#004282]">
                        <span>Ya</span>
                    </label>
                    <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-medium text-slate-700">
                        <input type="radio" name="butuh_dinas_luar" value="0" :checked="!butuhDinas" @change="butuhDinas = false"
                               class="text-[#004282] focus:ring-[#004282]">
                        <span>Tidak</span>
                    </label>
                </div>

                <div x-show="butuhDinas" x-cloak class="rounded-xl border border-sky-200 bg-sky-50/70 p-4 text-xs text-[#004282]">
                    <p class="font-semibold">Lanjut ke Pengisian Perjalanan Dinas</p>
                    <p class="mt-0.5 text-slate-600">Centang opsi di bawah agar setelah menyimpan rencana kerja Anda langsung diarahkan ke formulir Dinas Luar.</p>
                    <label class="mt-2.5 inline-flex cursor-pointer items-center gap-2 font-semibold">
                        <input type="checkbox" name="lanjut_dinas_luar" value="1" checked class="rounded border-slate-300 text-[#004282]">
                        <span>Langsung isi jadwal &amp; personel Dinas Luar setelah simpan</span>
                    </label>
                </div>
            </div>

            {{-- Bagian E — Bukti Dukung --}}
            <div class="p-5 sm:p-6 space-y-4">
                <div class="flex items-center gap-2">
                    <span class="flex h-6 w-6 items-center justify-center rounded-md bg-[#004282] text-[11px] font-bold text-white">E</span>
                    <h2 class="text-sm font-bold text-slate-900">Bukti Dukung (Google Drive)</h2>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Link Google Drive Bukti Dukung</label>
                        <input type="url" name="link_bukti_dukung" value="{{ old('link_bukti_dukung') }}"
                               placeholder="https://drive.google.com/drive/folders/..."
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-[#004282]">
                        <p class="mt-1 text-[11px] text-slate-400">Hanya menyimpan URL. Jangan mengunggah file besar ke server lokal.</p>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">Keterangan Dokumen</label>
                        <input type="text" name="keterangan_dokumen" value="{{ old('keterangan_dokumen') }}"
                               placeholder="mis: Folder materi paparan & daftar hadir"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-[#004282]">
                    </div>
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex flex-wrap items-center justify-between gap-3 bg-slate-50 px-5 py-4 sm:px-6 rounded-b-xl">
                <div class="flex flex-wrap items-center gap-2.5">
                    <button type="submit" name="action" value="draft"
                            class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                        Simpan sebagai Draft
                    </button>
                    <button type="submit" name="action" value="submit"
                            :disabled="pagu.tersedia && sisaSetelahEstimasi() < 0"
                            :class="(pagu.tersedia && sisaSetelahEstimasi() < 0) ? 'opacity-50 cursor-not-allowed' : 'hover:bg-[#003163]'"
                            class="rounded-xl bg-[#004282] px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition">
                        Simpan Rencana Kerja
                    </button>
                </div>
            </div>
        </form>

        {{-- Right Side Panel: Rencana Kerja Saya --}}
        <div class="space-y-4 lg:col-span-4">
            <div class="sim-card p-5">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900">Rencana Kerja Saya</h3>
                    <span class="rounded-full bg-[#004282]/10 px-2 py-0.5 text-[11px] font-bold text-[#004282]">Terbaru</span>
                </div>
                <div class="mt-4 space-y-3">
                    @forelse($riwayatSingkat as $rs)
                        <a href="{{ route('rencana-kerja.show', $rs) }}" class="block rounded-xl border border-slate-200 p-3 transition hover:border-[#004282]/40 hover:bg-slate-50">
                            <p class="text-xs font-bold text-slate-900 line-clamp-1">{{ $rs->nama_kegiatan }}</p>
                            <p class="mt-0.5 text-[11px] text-slate-500">{{ $rs->subKegiatan?->nama }}</p>
                            <div class="mt-2 flex items-center justify-between text-[11px]">
                                <span class="text-slate-500">{{ $rs->tanggal_mulai->format('d M Y') }}</span>
                                <span class="rounded-full border px-2 py-0.5 font-semibold {{ $rs->badge_status_classes }}">{{ $rs->label_status }}</span>
                            </div>
                        </a>
                    @empty
                        <p class="text-xs text-slate-500">Belum ada riwayat rencana kerja.</p>
                    @endforelse
                </div>
                <a href="{{ route('rencana-kerja.index') }}" class="mt-4 block w-full rounded-lg border border-slate-200 py-2 text-center text-xs font-semibold text-[#004282] hover:bg-slate-50">
                    Lihat Semua Riwayat
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function rencanaKerjaForm(config) {
    return {
        subKegiatanId: config.subKegiatanId,
        tahun: config.tahun,
        jenisPeriode: config.jenisPeriode,
        estimasi: config.estimasi,
        butuhDinas: config.butuhDinas,
        loadingPagu: false,
        pagu: { tersedia: false, pagu_awal: 0, dana_terikat: 0, realisasi: 0, sisa_pagu: 0 },
        init() {
            if (this.subKegiatanId) this.fetchPagu();
        },
        async fetchPagu() {
            if (!this.subKegiatanId) {
                this.pagu = { tersedia: false, pagu_awal: 0, dana_terikat: 0, realisasi: 0, sisa_pagu: 0 };
                return;
            }
            this.loadingPagu = true;
            try {
                const res = await fetch(`${config.paguUrl}?sub_kegiatan_id=${this.subKegiatanId}&tahun=${this.tahun}`);
                this.pagu = await res.json();
            } finally {
                this.loadingPagu = false;
                this.$nextTick(() => window.lucideRefresh && window.lucideRefresh());
            }
        },
        sisaSetelahEstimasi() {
            return (Number(this.pagu.sisa_pagu) || 0) - (Number(this.estimasi) || 0);
        },
        formatRp(n) {
            return 'Rp' + Math.round(Number(n) || 0).toLocaleString('id-ID');
        }
    }
}
</script>
@endpush
