@extends('layouts.app')

@section('title', 'Edit Rencana Kerja')
@section('breadcrumb', 'Rencana Kerja / Edit')

@section('content')
<div class="mx-auto max-w-4xl space-y-5">
    <div class="flex items-start gap-3">
        <a href="{{ route('rencana-kerja.index') }}" title="Kembali" aria-label="Kembali"
           class="mt-0.5 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-[#004282] shadow-sm transition hover:border-[#004282] hover:bg-blue-50">
            <i data-lucide="arrow-left" class="h-4.5 w-4.5"></i>
        </a>
        <div>
            <h1 class="text-xl font-extrabold text-slate-900">Edit Rencana Kerja</h1>
        </div>
    </div>

    <form method="POST" action="{{ route('rencana-kerja.update', $rencanaKerja) }}" class="sim-card divide-y divide-slate-100">
        @csrf
        @method('PUT')

        <div class="p-6 space-y-4">
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-700">Nama Kegiatan</label>
                <input type="text" name="nama_kegiatan" value="{{ old('nama_kegiatan', $rencanaKerja->nama_kegiatan) }}" required
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-[#004282]">
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-700">Deskripsi</label>
                <textarea name="deskripsi" rows="3" class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm outline-none focus:border-[#004282]">{{ old('deskripsi', $rencanaKerja->deskripsi) }}</textarea>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Sub-Kegiatan</label>
                    <select name="sub_kegiatan_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach($subKegiatanList as $sub)
                            <option value="{{ $sub->id }}" @selected(old('sub_kegiatan_id', $rencanaKerja->sub_kegiatan_id) == $sub->id)>{{ $sub->kode }} — {{ $sub->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Indikator PK</label>
                    <select name="indikator_pk_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">-- Pilih Indikator PK --</option>
                        @foreach($indikatorPkList as $pk)
                            <option value="{{ $pk->id }}" @selected(old('indikator_pk_id', $rencanaKerja->indikator_pk_id) == $pk->id)>{{ $pk->kode }} — {{ $pk->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Klasifikasi Arsip</label>
                    <select name="klasifikasi_arsip_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">-- Pilih --</option>
                        @foreach($arsipList as $ar)
                            <option value="{{ $ar->id }}" @selected(old('klasifikasi_arsip_id', $rencanaKerja->klasifikasi_arsip_id) == $ar->id)>{{ $ar->kode }} — {{ $ar->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Jenis Periode</label>
                    <select name="jenis_periode" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="mingguan" @selected(old('jenis_periode', $rencanaKerja->jenis_periode) === 'mingguan')>Mingguan</option>
                        <option value="bulanan" @selected(old('jenis_periode', $rencanaKerja->jenis_periode) === 'bulanan')>Bulanan</option>
                        <option value="triwulanan" @selected(old('jenis_periode', $rencanaKerja->jenis_periode) === 'triwulanan')>Triwulanan</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Tahun</label>
                    <input type="number" name="tahun" value="{{ old('tahun', $rencanaKerja->tahun) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Tanggal Mulai</label>
                    <input type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', $rencanaKerja->tanggal_mulai->toDateString()) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Tanggal Selesai</label>
                    <input type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai', $rencanaKerja->tanggal_selesai->toDateString()) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Estimasi Anggaran (Rp)</label>
                    <input type="number" name="estimasi_anggaran" value="{{ old('estimasi_anggaran', (float)$rencanaKerja->estimasi_anggaran) }}" min="0" step="1000" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Keterangan Anggaran</label>
                    <input type="text" name="keterangan_anggaran" value="{{ old('keterangan_anggaran', $rencanaKerja->keterangan_anggaran) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Status Progres</label>
                    <select name="status_progres" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="belum_mulai" @selected(old('status_progres', $rencanaKerja->status_progres) === 'belum_mulai')>Belum Mulai</option>
                        <option value="berjalan" @selected(old('status_progres', $rencanaKerja->status_progres) === 'berjalan')>Berjalan</option>
                        <option value="selesai" @selected(old('status_progres', $rencanaKerja->status_progres) === 'selesai')>Selesai</option>
                        <option value="tertunda" @selected(old('status_progres', $rencanaKerja->status_progres) === 'tertunda')>Tertunda</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Progres (%)</label>
                    <input type="number" name="progres_persen" min="0" max="100" value="{{ old('progres_persen', $rencanaKerja->progres_persen) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Butuh Dinas Luar?</label>
                    <select name="butuh_dinas_luar" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="0" @selected(!old('butuh_dinas_luar', $rencanaKerja->butuh_dinas_luar))>Tidak</option>
                        <option value="1" @selected(old('butuh_dinas_luar', $rencanaKerja->butuh_dinas_luar))>Ya</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Link Google Drive Bukti Dukung</label>
                    <input type="url" name="link_bukti_dukung" value="{{ old('link_bukti_dukung', $rencanaKerja->link_bukti_dukung) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">Keterangan Dokumen</label>
                    <input type="text" name="keterangan_dokumen" value="{{ old('keterangan_dokumen', $rencanaKerja->keterangan_dokumen) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2.5 bg-slate-50 px-6 py-4 rounded-b-xl">
            <button type="submit" name="action" value="draft" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100">Simpan Draft</button>
            <button type="submit" name="action" value="submit" class="rounded-xl bg-[#004282] px-5 py-2 text-xs font-semibold text-white hover:bg-[#003163]">Simpan Perubahan</button>
        </div>
    </form>
</div>
@endsection
