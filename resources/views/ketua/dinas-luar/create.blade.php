@extends('layouts.ketua')

@section('title', 'Tambah Jadwal Dinas Luar')

@section('breadcrumb')
    <a href="{{ route('ketua.dinas-luar.index') }}" class="hover:underline">Dinas Luar</a>
    <span>/</span>
    <span class="text-white">Tambah Dinas Luar</span>
@endsection

@section('content')
    <section class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-col">
            <span class="text-[12px] font-semibold tracking-wide text-[#004282] uppercase">PENGAJUAN JADWAL &amp; ESTIMASI DINAS LUAR</span>
            <h1 class="font-headline text-[24px] font-bold text-[#1A1C20]">Tambah Jadwal Dinas Luar</h1>
            <p class="text-[14px] text-[#424750]">Ketua Tim dapat mencatat jadwal dinas luar untuk dirinya sendiri maupun menugaskan anggota tim.</p>
        </div>
        <a href="{{ route('ketua.dinas-luar.index') }}"
           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">
            <span class="material-symbols-outlined text-[16px]">arrow_back</span>
            <span>Kembali</span>
        </a>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start"
         x-data="{
            perOrang: {{ (int) old('estimasi_per_orang', 2000000) }},
            selectedIds: @json(old('personel_ids', [$user->id])),
            statusSt: '{{ old('status_surat_tugas', 'menyusul') }}',
            get totalEstimasi() {
                return (this.perOrang || 0) * Math.max(1, this.selectedIds.length);
            },
            formatRp(val) {
                return 'Rp' + new Intl.NumberFormat('id-ID').format(val || 0);
            }
         }">
        <form method="POST" action="{{ route('ketua.dinas-luar.store') }}"
              class="lg:col-span-2 bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-5">
            @csrf

            <div class="flex items-center justify-between gap-2">
                <h2 class="font-headline text-[18px] font-bold text-[#1A1C20]">Formulir Jadwal &amp; Estimasi Biaya</h2>
                <span class="px-2.5 py-1 rounded-full bg-[#C4FFCC] text-[#00210C] text-[11px] font-semibold">Otorisasi Ketua Tim</span>
            </div>

            <div class="grid grid-cols-1 gap-4">
                <div>
                    <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Tautkan ke Rencana Kerja (Opsional)</label>
                    <select name="rencana_kerja_id" class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                        <option value="">-- Tanpa Tautan / Input Mandiri --</option>
                        @foreach($rencanaKerjaList as $rk)
                            <option value="{{ $rk->id }}" @selected(old('rencana_kerja_id', request('rencana_kerja_id')) == $rk->id)>
                                {{ $rk->nama_kegiatan }} (#RK-{{ $rk->id }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Nama Kegiatan Dinas Luar <span class="text-[#BA1A1A]">*</span></label>
                    <input type="text" name="nama_kegiatan" required value="{{ old('nama_kegiatan') }}"
                           placeholder="Contoh: Koordinasi & Monitoring KIE Kab. Pesawaran"
                           class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3.5 py-2 text-[13px]">
                </div>

                <div>
                    <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Sub-Kegiatan Anggaran (Rujukan Pagu) <span class="text-[#BA1A1A]">*</span></label>
                    <select name="sub_kegiatan_id" required class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                        @foreach($subKegiatanList as $sub)
                            <option value="{{ $sub->id }}" @selected(old('sub_kegiatan_id') == $sub->id)>{{ $sub->kode }} — {{ $sub->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="p-4 rounded-lg bg-[#D5E3FF]/45 border border-[#004282]/20 grid grid-cols-3 gap-3 text-[13px]">
                    <div>
                        <span class="text-[11px] text-[#424750]">Sisa Pagu Saat Ini</span>
                        <p class="font-mono font-bold text-[#1A1C20]">Rp{{ number_format($defaultPagu['sisa_pagu'] ?? 0, 0, ',', '.') }}</p>
                    </div>
                    <div>
                        <span class="text-[11px] text-[#424750]">Estimasi Pengajuan Ini</span>
                        <p class="font-mono font-bold text-[#904D00]" x-text="'− ' + formatRp(totalEstimasi)"></p>
                    </div>
                    <div>
                        <span class="text-[11px] text-[#424750]">Proyeksi Sisa Pagu</span>
                        <p class="font-mono font-bold text-[#006D35]" x-text="formatRp(Math.max(0, {{ (float) ($defaultPagu['sisa_pagu'] ?? 0) }} - totalEstimasi))"></p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                    <div>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Kabupaten / Kota Tujuan <span class="text-[#BA1A1A]">*</span></label>
                        <input type="text" name="tujuan" required value="{{ old('tujuan') }}" placeholder="Kabupaten Pesawaran"
                               class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3.5 py-2 text-[13px]">
                    </div>
                    <div>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Tanggal Berangkat <span class="text-[#BA1A1A]">*</span></label>
                        <input type="date" name="tanggal_berangkat" required value="{{ old('tanggal_berangkat', $defaultStart) }}"
                               class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                    </div>
                    <div>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Tanggal Pulang <span class="text-[#BA1A1A]">*</span></label>
                        <input type="date" name="tanggal_pulang" required value="{{ old('tanggal_pulang', $defaultEnd) }}"
                               class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-[13px] font-semibold text-[#1A1C20]">Personel yang Bertugas (Ketua &amp; Staf) <span class="text-[#BA1A1A]">*</span></label>
                        <span class="text-[12px] font-semibold text-[#004282]" x-text="selectedIds.length + ' dipilih'"></span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 p-3 rounded-lg border border-[#C3C6D2] bg-[#FDFBFF] max-h-48 overflow-y-auto">
                        @foreach($pegawaiList as $peg)
                            @php $conflictMsg = $availability[$peg->id] ?? null; @endphp
                            <label class="flex items-center justify-between gap-2 p-2 rounded-lg border {{ $conflictMsg ? 'border-[#FFDCC3] bg-[#FFDCC3]/30' : 'border-[#C3C6D2]/60 bg-white' }} cursor-pointer text-[12.5px]">
                                <span class="flex items-center gap-2 min-w-0">
                                    <input type="checkbox" name="personel_ids[]" value="{{ $peg->id }}"
                                           x-model="selectedIds"
                                           @checked(in_array($peg->id, (array) old('personel_ids', [$user->id])))>
                                    <span class="font-semibold text-[#1A1C20] truncate">{{ $peg->name }}</span>
                                </span>
                                @if($conflictMsg)
                                    <span class="text-[11px] font-semibold text-[#904D00] shrink-0">Bentrok</span>
                                @endif
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Estimasi Biaya per Orang (Rp) <span class="text-[#BA1A1A]">*</span></label>
                        <input type="number" name="estimasi_per_orang" min="0" step="50000" required x-model.number="perOrang"
                               class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3.5 py-2 text-[13px] font-mono">
                    </div>
                    <div>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Total Estimasi Kebutuhan</label>
                        <div class="w-full rounded-lg border border-[#C3C6D2] bg-[#F5F7FA] px-3.5 py-2 text-[13px] font-mono font-bold text-[#004282]"
                             x-text="formatRp(totalEstimasi)"></div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Status Surat Tugas (ST)</label>
                        <select name="status_surat_tugas" x-model="statusSt" class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                            <option value="menyusul">Menyusul (Proses Tanda Tangan Kepala)</option>
                            <option value="terbit">Sudah Terbit (Masukkan Nomor ST)</option>
                        </select>
                        <p class="text-[11px] text-[#424750] mt-1">Kegiatan tetap dapat dicatat dan dijalankan meskipun ST menyusul.</p>
                    </div>
                    <div x-show="statusSt === 'terbit'" x-cloak>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Nomor Surat Tugas</label>
                        <input type="text" name="nomor_surat_tugas" value="{{ old('nomor_surat_tugas') }}" placeholder="ST-001/2027"
                               class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3.5 py-2 text-[13px] font-mono">
                    </div>
                </div>

                <div>
                    <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Dasar Penugasan / Catatan Kegiatan</label>
                    <textarea name="dasar_penugasan" rows="2" placeholder="Koordinasi & monitoring langsung pelaksanaan kegiatan..."
                              class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3.5 py-2 text-[13px]">{{ old('dasar_penugasan') }}</textarea>
                </div>
            </div>

            <div class="p-3.5 rounded-lg bg-[#D5E3FF]/50 border border-[#004282]/20 text-[12.5px] text-[#001B3C]">
                <strong>Aturan Penugasan &amp; Bentrok:</strong> Sistem memeriksa jadwal bentrok personel secara otomatis. Jika staf sudah memiliki dinas luar bersurat tugas di hari yang sama, sistem mencegah bentrok agar Ketua dapat mengganti atau menyesuaikan personel.
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('ketua.dinas-luar.index') }}"
                   class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#004282] text-white text-xs font-semibold shadow-sm hover:bg-[#003163] transition-colors">
                    <span class="material-symbols-outlined text-[18px]">publish</span>
                    <span>Simpan &amp; Terbitkan Jadwal Dinas</span>
                </button>
            </div>
        </form>

        {{-- Right 1/3: Jadwal Dinas Saya --}}
        <aside class="bg-white border border-[#C3C6D2] rounded-xl p-5 flex flex-col gap-4">
            <div class="flex items-center justify-between">
                <h2 class="font-headline text-[17px] font-bold text-[#1A1C20]">Jadwal Dinas Saya</h2>
                <span class="text-[12px] text-[#424750]">Ketua Tim</span>
            </div>
            <div class="flex flex-col gap-3">
                @forelse($jadwalSaya as $dl)
                    <a href="{{ route('ketua.dinas-luar.show', $dl) }}"
                       class="p-3.5 rounded-lg bg-[#F5F7FA] hover:bg-[#E2E2E8] transition-colors flex flex-col gap-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-semibold text-[#424750] tabular-nums">
                                {{ $dl->tanggal_berangkat->format('d') }}–{{ $dl->tanggal_pulang->translatedFormat('d M Y') }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full bg-[#C4FFCC] text-[#00210C] text-[11px] font-semibold">{{ $dl->label_status }}</span>
                        </div>
                        <p class="text-[13px] font-bold text-[#1A1C20]">{{ $dl->nama_kegiatan }}</p>
                        <p class="text-[11px] text-[#424750]">{{ $dl->personel->count() }} personel Estimasi Rp{{ number_format((float) $dl->estimasi_biaya, 0, ',', '.') }}</p>
                    </a>
                @empty
                    <p class="text-[13px] text-[#424750]">Belum ada jadwal dinas pribadi.</p>
                @endforelse
            </div>
        </aside>
    </div>
@endsection
