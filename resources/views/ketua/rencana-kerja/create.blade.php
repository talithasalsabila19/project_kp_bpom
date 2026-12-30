@extends('layouts.ketua')

@section('title', 'Tambah Rencana Kerja Baru')

@section('breadcrumb')
    <a href="{{ route('ketua.rencana-kerja.index') }}" class="hover:underline">Rencana Kerja</a>
    <span>/</span>
    <span class="text-white">Tambah Rencana Kerja</span>
@endsection

@section('topbar_right')
    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded bg-white/15 text-white text-[12px] font-semibold">
        <span class="material-symbols-outlined text-[15px]">verified</span>
        <span>Otomatis Disetujui Ketua Tim</span>
    </span>
@endsection

@section('sidebar_card')
    <div class="p-3 rounded-xl bg-[#C4FFCC]/40 border border-[#006D35]/30 flex flex-col gap-2">
        <span class="text-[11px] font-bold tracking-wide text-[#006D35] uppercase">SINKRONISASI PERAN</span>
        <p class="text-[13px] leading-snug text-[#424750]">Ketua Tim dapat membuat rencana kerja pribadi maupun menugaskan staf.</p>
        <a href="{{ route('ketua.dinas-luar.create') }}"
           class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-[#08A956] text-white text-xs font-semibold shadow-sm hover:bg-[#068A45] transition-colors">
            <span class="material-symbols-outlined text-[15px]">add</span>
            <span>Tambah Dinas Luar</span>
        </a>
    </div>
@endsection

@section('content')
    <section class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-col">
            <span class="text-[12px] font-semibold tracking-wide text-[#006D35] uppercase">INPUT RENCANA KERJA &amp; PENUGASAN TIM</span>
            <h1 class="font-headline text-[24px] font-bold text-[#1A1C20]">Tambah Rencana Kerja Baru</h1>
            <p class="text-[14px] text-[#424750]">Catat rencana kegiatan mingguan/bulanan/triwulanan untuk Ketua Tim maupun penugasan anggota tim.</p>
        </div>
        <a href="{{ route('ketua.rencana-kerja.index') }}"
           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">
            <span class="material-symbols-outlined text-[16px]">arrow_back</span>
            <span>Kembali</span>
        </a>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <form method="POST" action="{{ route('ketua.rencana-kerja.store') }}"
              class="lg:col-span-2 bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-5">
            @csrf

            <div>
                <h2 class="font-headline text-[18px] font-bold text-[#1A1C20]">Formulir Rencana Kerja Baru</h2>
                <p class="text-[13px] text-[#424750]">Lengkapi informasi kegiatan yang akan direncanakan.</p>
            </div>

            {{-- A. Informasi Kegiatan --}}
            <div class="flex flex-col gap-3.5 pt-2 border-t border-[#C3C6D2]">
                <h3 class="text-[14px] font-bold text-[#004282] flex items-center gap-2">
                    <span class="w-5 h-5 rounded bg-[#D5E3FF] text-[#004282] text-[12px] flex items-center justify-center font-bold">A</span>
                    <span>Informasi Kegiatan</span>
                </h3>

                <div>
                    <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Nama Kegiatan <span class="text-[#BA1A1A]">*</span></label>
                    <input type="text" name="nama_kegiatan" required value="{{ old('nama_kegiatan') }}"
                           placeholder="Contoh: Supervisi & Monitoring KIE Kab. Pringsewu"
                           class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3.5 py-2 text-[13px]">
                </div>

                <div>
                    <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Deskripsi Kegiatan</label>
                    <textarea name="deskripsi" rows="3"
                              placeholder="Monitoring langsung pelaksanaan KIE masyarakat & koordinasi dinas kesehatan kabupaten."
                              class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3.5 py-2 text-[13px]">{{ old('deskripsi') }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Sub-Kegiatan (Master Data) <span class="text-[#BA1A1A]">*</span></label>
                        <select name="sub_kegiatan_id" required class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                            <option value="">-- Pilih Sub-Kegiatan --</option>
                            @foreach($subKegiatanList as $sub)
                                <option value="{{ $sub->id }}" @selected(old('sub_kegiatan_id') == $sub->id)>{{ $sub->kode }} — {{ $sub->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Indikator PK</label>
                        <select name="indikator_pk_id" class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                            <option value="">-- Opsional: Pilih Indikator PK --</option>
                            @foreach($indikatorPkList as $ind)
                                <option value="{{ $ind->id }}" @selected(old('indikator_pk_id') == $ind->id)>{{ $ind->kode }} — {{ $ind->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Penanggung Jawab (PIC) Kegiatan <span class="text-[#BA1A1A]">*</span></label>
                    <select name="pic_user_id" class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                        @foreach($pegawaiList as $peg)
                            <option value="{{ $peg->id }}" @selected(old('pic_user_id', $user->id) == $peg->id)>
                                {{ $peg->name }} ({{ $peg->jabatan ?? $peg->role?->display_name }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- B. Periode Pelaksanaan --}}
            <div class="flex flex-col gap-3.5 pt-3 border-t border-[#C3C6D2]">
                <h3 class="text-[14px] font-bold text-[#004282] flex items-center gap-2">
                    <span class="w-5 h-5 rounded bg-[#D5E3FF] text-[#004282] text-[12px] flex items-center justify-center font-bold">B</span>
                    <span>Periode Pelaksanaan</span>
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                    <div>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Jenis Periode <span class="text-[#BA1A1A]">*</span></label>
                        <select name="jenis_periode" required class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                            <option value="bulanan" @selected(old('jenis_periode', 'bulanan') === 'bulanan')>Bulanan</option>
                            <option value="mingguan" @selected(old('jenis_periode') === 'mingguan')>Mingguan</option>
                            <option value="triwulanan" @selected(old('jenis_periode') === 'triwulanan')>Triwulanan</option>
                            <option value="harian" @selected(old('jenis_periode') === 'harian')>Harian</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Tahun <span class="text-[#BA1A1A]">*</span></label>
                        <input type="number" name="tahun" required value="{{ old('tahun', $tahunDefault) }}" min="2024" max="2035"
                               class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                    </div>
                    <div>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Bulan</label>
                        <select name="bulan_ke" class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                            @foreach([1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'] as $m => $mLabel)
                                <option value="{{ $m }}" @selected((int) old('bulan_ke', now()->month) === $m)>{{ $mLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Tanggal Mulai <span class="text-[#BA1A1A]">*</span></label>
                        <input type="date" name="tanggal_mulai" required value="{{ old('tanggal_mulai', now()->toDateString()) }}"
                               class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                    </div>
                    <div>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Tanggal Selesai <span class="text-[#BA1A1A]">*</span></label>
                        <input type="date" name="tanggal_selesai" required value="{{ old('tanggal_selesai', now()->addDays(1)->toDateString()) }}"
                               class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                    </div>
                </div>
            </div>

            {{-- C. Arsip --}}
            <div class="flex flex-col gap-3 pt-3 border-t border-[#C3C6D2]">
                <h3 class="text-[14px] font-bold text-[#004282] flex items-center gap-2">
                    <span class="w-5 h-5 rounded bg-[#D5E3FF] text-[#004282] text-[12px] flex items-center justify-center font-bold">C</span>
                    <span>Arsip</span>
                </h3>
                <div>
                    <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Kode Klasifikasi Arsip BPOM</label>
                    <select name="klasifikasi_arsip_id" class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                        <option value="">-- Opsional: Pilih Klasifikasi Arsip --</option>
                        @foreach($arsipList as $arsip)
                            <option value="{{ $arsip->id }}" @selected(old('klasifikasi_arsip_id') == $arsip->id)>{{ $arsip->kode }} — {{ $arsip->nama }}</option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-[#424750] mt-1">Opsional Diambil dari master klasifikasi arsip BPOM</p>
                </div>
            </div>

            {{-- D. Anggaran dan Jenis Kegiatan --}}
            <div class="flex flex-col gap-3 pt-3 border-t border-[#C3C6D2]">
                <h3 class="text-[14px] font-bold text-[#004282] flex items-center gap-2">
                    <span class="w-5 h-5 rounded bg-[#D5E3FF] text-[#004282] text-[12px] flex items-center justify-center font-bold">D</span>
                    <span>Anggaran dan Jenis Kegiatan</span>
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 items-center">
                    <div>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Estimasi Anggaran (Rp)</label>
                        <input type="number" name="estimasi_anggaran" min="0" step="1000" value="{{ old('estimasi_anggaran', 0) }}"
                               class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px] font-mono">
                    </div>
                    <div>
                        <span class="block text-[13px] font-semibold text-[#1A1C20] mb-1.5">Apakah kegiatan ini termasuk dinas luar? <span class="text-[#BA1A1A]">*</span></span>
                        <div class="flex items-center gap-4">
                            <label class="inline-flex items-center gap-2 text-[13px] font-semibold cursor-pointer">
                                <input type="radio" name="butuh_dinas_luar" value="1" @checked(old('butuh_dinas_luar', '1') == '1')>
                                <span>Ya</span>
                            </label>
                            <label class="inline-flex items-center gap-2 text-[13px] font-semibold cursor-pointer">
                                <input type="radio" name="butuh_dinas_luar" value="0" @checked(old('butuh_dinas_luar') == '0')>
                                <span>Tidak</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            {{-- E. Progres dan Bukti Dukung --}}
            <div class="flex flex-col gap-3 pt-3 border-t border-[#C3C6D2]">
                <h3 class="text-[14px] font-bold text-[#004282] flex items-center gap-2">
                    <span class="w-5 h-5 rounded bg-[#D5E3FF] text-[#004282] text-[12px] flex items-center justify-center font-bold">E</span>
                    <span>Progres dan Bukti Dukung</span>
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Status Progres</label>
                        <select name="status_progres" class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                            <option value="belum_mulai" @selected(old('status_progres', 'belum_mulai') === 'belum_mulai')>Belum Mulai</option>
                            <option value="berjalan" @selected(old('status_progres') === 'berjalan')>Berjalan</option>
                            <option value="selesai" @selected(old('status_progres') === 'selesai')>Selesai</option>
                            <option value="tertunda" @selected(old('status_progres') === 'tertunda')>Tertunda</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Tautan Bukti Dukung (Google Drive)</label>
                        <input type="url" name="link_bukti_dukung" value="{{ old('link_bukti_dukung') }}"
                               placeholder="https://drive.google.com/drive/folders/..."
                               class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                    </div>
                </div>
            </div>

            <div class="p-3.5 rounded-lg bg-[#C4FFCC]/45 border border-[#006D35]/30 text-[13px] text-[#00210C] flex items-center gap-2">
                <span class="material-symbols-outlined text-[#006D35] text-[18px]">check_circle</span>
                <span>Rencana yang ditambahkan oleh Ketua Tim langsung berstatus <strong>Disetujui</strong> dan siap ditautkan ke pengajuan Dinas Luar maupun Google Drive.</span>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('ketua.rencana-kerja.index') }}"
                   class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#004282] text-white text-xs font-semibold shadow-sm hover:bg-[#003163] transition-colors">
                    <span class="material-symbols-outlined text-[18px]">save</span>
                    <span>Simpan Rencana Kerja</span>
                </button>
            </div>
        </form>

        {{-- Right 1/3: Rencana Kerja Saya --}}
        <aside class="bg-white border border-[#C3C6D2] rounded-xl p-5 flex flex-col gap-4">
            <div class="flex items-center justify-between">
                <h2 class="font-headline text-[17px] font-bold text-[#1A1C20]">Rencana Kerja Saya</h2>
                <span class="text-[12px] text-[#424750]">{{ $riwayatSingkat->count() }} terbaru</span>
            </div>

            <div class="flex flex-col gap-2.5">
                @forelse($riwayatSingkat as $item)
                    <a href="{{ route('ketua.rencana-kerja.show', $item) }}"
                       class="p-3 rounded-lg bg-[#F5F7FA] hover:bg-[#E2E2E8] transition-colors flex flex-col gap-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-[11px] font-semibold text-[#424750]">{{ $item->klasifikasiArsip?->kode ?? 'RK' }}</span>
                            <span class="px-2 py-0.5 rounded-full bg-[#D5E3FF] text-[#001B3C] text-[11px] font-semibold">{{ $item->label_status }}</span>
                        </div>
                        <p class="text-[13px] font-bold text-[#1A1C20]">{{ $item->nama_kegiatan }}</p>
                        <p class="text-[11px] text-[#424750]">{{ $item->label_periode }}</p>
                    </a>
                @empty
                    <p class="text-[13px] text-[#424750]">Belum ada rencana kerja pribadi.</p>
                @endforelse
            </div>

            <a href="{{ route('ketua.rencana-kerja.index') }}"
               class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg border border-[#C3C6D2] text-[12px] font-semibold text-[#1A1C20] hover:bg-[#F5F7FA]">
                <span class="material-symbols-outlined text-[16px]">visibility</span>
                <span>Lihat Semua Rencana Kerja</span>
            </a>
        </aside>
    </div>
@endsection
