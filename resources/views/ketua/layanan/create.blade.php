@extends('layouts.ketua')

@section('title', 'Tambah Jadwal Layanan Publik')

@section('breadcrumb')
    <a href="{{ route('ketua.layanan.index', $jenis) }}" class="hover:underline">Ruang Kerja Ketua Tim</a>
    <span>/</span>
    <span>Layanan Publik</span>
    <span>/</span>
    <span class="text-white">Tambah Jadwal</span>
@endsection

@section('topbar_right')
    <a href="{{ route('ketua.layanan.index', $jenis) }}"
       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded bg-white/15 text-white text-[12px] font-semibold hover:bg-white/25 transition-colors">
        <span class="material-symbols-outlined text-[15px]">arrow_back</span>
        <span>Kembali ke Layanan Publik</span>
    </a>
@endsection

@section('sidebar_card')
    <div class="p-3 rounded-xl bg-[#D5E3FF]/50 border border-[#004282]/25 flex flex-col gap-1.5">
        <span class="text-[11px] font-bold tracking-wide text-[#004282] uppercase">VALIDASI OTOMATIS</span>
        <p class="text-[13px] leading-snug text-[#424750]">Sistem memeriksa jadwal dinas luar pegawai sebelum jadwal piket disimpan.</p>
    </div>
@endsection

@section('content')
    <section class="flex flex-col">
        <span class="text-[12px] font-semibold tracking-wide text-[#006D35] uppercase">PENJADWALAN MINGGUAN &amp; BULANAN</span>
        <h1 class="font-headline text-[24px] font-bold text-[#1A1C20]">Tambah Jadwal Layanan Publik</h1>
        <p class="text-[14px] text-[#424750]">Buat slot jadwal baru untuk Petugas Layanan Tatap Muka, CMB, atau salah satu dari 4 lokasi MPP.</p>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start"
         x-data="{
            jenis: '{{ old('jenis', $jenis) }}',
            tanggal: '{{ old('tanggal', $defaultDate) }}',
            jamMulai: '{{ old('jam_mulai', '08:00') }}',
            jamSelesai: '{{ old('jam_selesai', '16:00') }}',
            utamaId: '{{ old('petugas_utama_id', $pegawaiOptions->first()?->id) }}',
            cadanganId: '{{ old('petugas_cadangan_id', '') }}',
            conflicts: [],
            async checkConflicts() {
                if (!this.tanggal || !this.utamaId) return;
                const res = await fetch('{{ route('ketua.layanan.check-conflict') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        tanggal: this.tanggal,
                        petugas_utama_id: this.utamaId,
                        petugas_cadangan_id: this.cadanganId || null
                    })
                });
                const data = await res.json();
                this.conflicts = data.conflicts || [];
            }
         }"
         x-init="checkConflicts()">
        <form method="POST" action="{{ route('ketua.layanan.store') }}"
              class="lg:col-span-2 bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-5">
            @csrf

            <div class="flex flex-col gap-3.5">
                <span class="text-[12px] font-bold tracking-wide text-[#004282] uppercase">1. DETAIL LAYANAN &amp; WAKTU</span>
                <h2 class="font-headline text-[18px] font-bold text-[#1A1C20] -mt-2">Jenis Layanan &amp; Lokasi</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Kategori Layanan <span class="text-[#BA1A1A]">*</span></label>
                        <select name="jenis" x-model="jenis" required class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                            <option value="tatap-muka">Petugas Layanan Tatap Muka</option>
                            <option value="cmb">Petugas Layanan CMB</option>
                            <option value="mpp">Petugas Layanan MPP</option>
                        </select>
                    </div>
                    <div x-show="jenis === 'mpp'" x-cloak>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Lokasi MPP <span class="text-[#BA1A1A]">*</span></label>
                        <select name="lokasi_mpp" class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                            @foreach(\App\Models\JadwalLayananPublik::LOKASI_MPP as $lok)
                                <option value="{{ $lok }}" @selected(old('lokasi_mpp') === $lok)>{{ $lok }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Periode Jadwal <span class="text-[#BA1A1A]">*</span></label>
                        <select name="periode_tipe" required class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                            <option value="mingguan" @selected(old('periode_tipe', 'mingguan') === 'mingguan')>Mingguan</option>
                            <option value="bulanan" @selected(old('periode_tipe') === 'bulanan')>Bulanan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Hari &amp; Tanggal Tugas <span class="text-[#BA1A1A]">*</span></label>
                        <input type="date" name="tanggal" x-model="tanggal" @change="checkConflicts()" required
                               class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                    <div>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Jam Mulai <span class="text-[#BA1A1A]">*</span></label>
                        <input type="time" name="jam_mulai" x-model="jamMulai" required class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                    </div>
                    <div>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Jam Selesai <span class="text-[#BA1A1A]">*</span></label>
                        <input type="time" name="jam_selesai" x-model="jamSelesai" required class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                    </div>
                    <div>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Alamat / Loket Tugas</label>
                        <input type="text" name="lokasi_detail" value="{{ old('lokasi_detail', 'Loket Pelayanan Informasi BBPOM Bandar Lampung') }}"
                               class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                    </div>
                </div>
            </div>

            <div class="flex flex-col gap-3.5 pt-3 border-t border-[#C3C6D2]">
                <span class="text-[12px] font-bold tracking-wide text-[#004282] uppercase">2. PENUGASAN PETUGAS (MASTER PEGAWAI)</span>
                <h2 class="font-headline text-[18px] font-bold text-[#1A1C20] -mt-2">Pilih Petugas Utama &amp; Cadangan</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Petugas Utama <span class="text-[#BA1A1A]">*</span></label>
                        <select name="petugas_utama_id" x-model="utamaId" @change="checkConflicts()" required
                                class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                            @foreach($pegawaiOptions as $peg)
                                <option value="{{ $peg->id }}">{{ $peg->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Petugas Cadangan</label>
                        <select name="petugas_cadangan_id" x-model="cadanganId" @change="checkConflicts()"
                                class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                            <option value="">-- Opsional: Pilih Cadangan --</option>
                            @foreach($pegawaiOptions as $peg)
                                <option value="{{ $peg->id }}">{{ $peg->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Catatan Penugasan untuk Petugas (Opsional)</label>
                    <textarea name="keterangan" rows="2" placeholder="Harap hadir 15 menit sebelum jam layanan dimulai dan lapor jika ada perubahan mendadak."
                              class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">{{ old('keterangan') }}</textarea>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('ketua.layanan.index', $jenis) }}"
                   class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#08A956] text-white text-xs font-semibold shadow-sm hover:bg-[#068A45] transition-colors">
                    <span class="material-symbols-outlined text-[18px]">check_circle</span>
                    <span>Simpan Jadwal Baru</span>
                </button>
            </div>
        </form>

        {{-- Right 1/3: Cek Bentrok & Ringkasan --}}
        <aside class="flex flex-col gap-4">
            <div x-show="conflicts.length === 0" class="p-5 rounded-xl bg-[#C4FFCC]/60 border border-[#006D35]/40 flex flex-col gap-2">
                <div class="flex items-center gap-2 text-[#006D35] font-bold text-[14px]">
                    <span class="material-symbols-outlined text-[18px]">check_circle</span>
                    <span>CEK BENTROK OTOMATIS</span>
                </div>
                <p class="font-headline text-[16px] font-bold text-[#00210C]">Tidak Ada Bentrok Jadwal</p>
                <p class="text-[13px] text-[#00210C]">Petugas yang dipilih tersedia dan tidak memiliki jadwal dinas luar pada tanggal terpilih.</p>
            </div>

            <div x-show="conflicts.length > 0" x-cloak class="p-5 rounded-xl bg-[#FFDAD6] border border-[#BA1A1A]/40 flex flex-col gap-2">
                <div class="flex items-center gap-2 text-[#BA1A1A] font-bold text-[14px]">
                    <span class="material-symbols-outlined text-[18px]">warning</span>
                    <span>POTENSI BENTROK TERDETEKSI</span>
                </div>
                <ul class="list-disc list-inside text-[12.5px] text-[#410002] space-y-1">
                    <template x-for="(msg, i) in conflicts" :key="i">
                        <li x-text="msg"></li>
                    </template>
                </ul>
            </div>

            <div class="bg-white border border-[#C3C6D2] rounded-xl p-5 flex flex-col gap-3">
                <h3 class="text-[13px] font-bold text-[#424750] uppercase">RINGKASAN JADWAL BARU</h3>
                <div class="flex justify-between text-[13px]">
                    <span class="text-[#424750]">Layanan:</span>
                    <span class="font-semibold text-[#1A1C20]" x-text="jenis === 'mpp' ? 'MPP' : (jenis === 'cmb' ? 'CMB' : 'Tatap Muka')"></span>
                </div>
                <div class="flex justify-between text-[13px]">
                    <span class="text-[#424750]">Tanggal:</span>
                    <span class="font-semibold text-[#1A1C20] tabular-nums" x-text="tanggal"></span>
                </div>
                <div class="flex justify-between text-[13px]">
                    <span class="text-[#424750]">Jam:</span>
                    <span class="font-mono font-semibold text-[#1A1C20] tabular-nums" x-text="jamMulai + '–' + jamSelesai + ' WIB'"></span>
                </div>
            </div>
        </aside>
    </div>
@endsection
