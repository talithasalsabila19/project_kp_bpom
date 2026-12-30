@extends('layouts.ketua')

@section('title', 'Petugas Layanan MPP')

@section('breadcrumb')
    <a href="{{ route('ketua.layanan.index', 'tatap-muka') }}" class="hover:underline">Ruang Kerja Ketua Tim</a>
    <span>/</span>
    <span>Layanan Publik</span>
    <span>/</span>
    <span class="text-white">Petugas Layanan MPP</span>
@endsection

@section('topbar_right')
    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded bg-white/15 text-white text-[12px] font-semibold">
        <span class="material-symbols-outlined text-[15px]">location_city</span>
        <span>4 Lokasi MPP Aktif</span>
    </span>
@endsection

@section('sidebar_card')
    <div class="p-3 rounded-xl bg-[#C4FFCC]/40 border border-[#006D35]/30 flex flex-col gap-2">
        <span class="text-[11px] font-bold tracking-wide text-[#006D35] uppercase">PENGAWASAN JADWAL MPP</span>
        <p class="text-[13px] leading-snug text-[#424750]">Pastikan petugas MPP di 4 kabupaten/kota tidak bentrok dengan surat tugas dinas luar.</p>
        <a href="{{ route('ketua.dinas-luar.index') }}"
           class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-[#08A956] text-white text-xs font-semibold shadow-sm hover:bg-[#068A45] transition-colors">
            <span class="material-symbols-outlined text-[15px]">event_available</span>
            <span>Cek Jadwal Dinas Luar</span>
        </a>
    </div>
@endsection

@section('content')
    <div x-data="{
        replaceModal: false,
        replaceAction: '',
        replaceLabel: '',
        replaceUtamaId: '',
        replaceCadanganId: '',
        openReplace(action, label, utamaId, cadanganId) {
            this.replaceAction = action;
            this.replaceLabel = label;
            this.replaceUtamaId = utamaId || '';
            this.replaceCadanganId = cadanganId || '';
            this.replaceModal = true;
        }
    }" class="flex flex-col gap-6">
        <section class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-col">
                <span class="text-[12px] font-semibold tracking-wide text-[#006D35] uppercase">MAL PELAYANAN PUBLIK (MPP) BBPOM DI BANDAR LAMPUNG</span>
                <h1 class="font-headline text-[24px] font-bold text-[#1A1C20]">Petugas Layanan MPP</h1>
                <p class="text-[14px] text-[#424750]">Kelola penugasan petugas di 4 lokasi MPP Provinsi Lampung sesuai jadwal resmi mingguan dan bulanan.</p>
            </div>
        </section>

        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('ketua.layanan.create', ['jenis' => 'mpp']) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-[#08A956] text-white text-xs font-semibold shadow-sm hover:bg-[#068A45] transition-colors">
                <span class="material-symbols-outlined text-[18px]">add_circle</span>
                <span>Tambah Jadwal</span>
            </a>
        </div>

        {{-- 4 Lokasi MPP Cards --}}
        <section class="bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-4">
            <div>
                <span class="text-[11px] font-bold tracking-wide text-[#006D35] uppercase">JADWAL TETAP RESMI BBPOM DI BANDAR LAMPUNG</span>
                <h2 class="font-headline text-[18px] font-bold text-[#1A1C20]">4 Lokasi Mal Pelayanan Publik (MPP)</h2>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('ketua.layanan.index', 'mpp') }}"
                   class="px-3.5 py-1.5 rounded-lg text-[12px] font-semibold {{ !request('lokasi_mpp') ? 'bg-[#004282] text-white' : 'bg-[#F5F7FA] text-[#424750] hover:bg-[#E2E2E8]' }}">
                    Semua MPP (4)
                </a>
                @foreach($mppDetails as $lokName => $detail)
                    <a href="{{ route('ketua.layanan.index', ['jenis' => 'mpp', 'lokasi_mpp' => $lokName]) }}"
                       class="px-3.5 py-1.5 rounded-lg text-[12px] font-semibold {{ request('lokasi_mpp') === $lokName ? 'bg-[#004282] text-white' : 'bg-[#F5F7FA] text-[#424750] hover:bg-[#E2E2E8]' }}">
                        {{ $lokName }}
                    </a>
                @endforeach
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($mppDetails as $lokName => $detail)
                    <div class="p-4 rounded-xl border border-[#C3C6D2] bg-[#FDFBFF] flex flex-col gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2.5 py-0.5 rounded-full bg-[#C4FFCC] text-[#00210C] text-[11px] font-semibold">{{ $detail['frekuensi'] }}</span>
                            <span class="font-mono text-[12px] font-semibold text-[#006D35]">{{ $detail['jam'] }}</span>
                        </div>
                        <h3 class="font-headline text-[16px] font-bold text-[#004282]">{{ $lokName }}</h3>
                        <p class="text-[13px] font-semibold text-[#1A1C20]">{{ $detail['hari'] }}</p>
                        <p class="text-[12px] text-[#424750]">{{ $detail['alamat'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Tabel Jadwal & Penugasan Petugas MPP --}}
        <section class="bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="font-headline text-[18px] font-bold text-[#1A1C20]">Jadwal &amp; Penugasan Petugas MPP</h2>
                    <p class="text-[13px] text-[#424750]">Gunakan ikon Edit untuk mengganti petugas yang berhalangan atau ikon Hapus untuk menghapus slot jadwal.</p>
                </div>
            </div>

            <div class="overflow-x-auto border border-[#C3C6D2] rounded-lg">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-[#F5F7FA] border-b border-[#C3C6D2]">
                        <tr>
                            <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Lokasi MPP</th>
                            <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Tanggal</th>
                            <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Jam Layanan</th>
                            <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Petugas Utama</th>
                            <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Petugas Cadangan</th>
                            <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Status</th>
                            <th class="px-4 py-3 text-[12px] font-semibold text-[#424750] text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#C3C6D2]">
                        @forelse($schedules as $sch)
                            @php
                                $utama = $sch->petugasUtama->first();
                                $cadangan = $sch->petugasCadangan->first();
                                $hasConflict = isset($conflictsBySchedule[$sch->id]);
                            @endphp
                            <tr class="hover:bg-[#F5F7FA]/50">
                                <td class="px-4 py-3.5 text-[14px] font-semibold text-[#004282]">{{ $sch->lokasi_mpp ?? 'MPP' }}</td>
                                <td class="px-4 py-3.5 text-[13px] text-[#1A1C20] whitespace-nowrap">{{ $sch->tanggal->translatedFormat('l, d M Y') }}</td>
                                <td class="px-4 py-3.5 font-mono text-[13px] text-[#1A1C20] tabular-nums whitespace-nowrap">
                                    {{ substr((string) $sch->jam_mulai, 0, 5) }}–{{ substr((string) $sch->jam_selesai, 0, 5) }} WIB
                                </td>
                                <td class="px-4 py-3.5 text-[13px] font-semibold text-[#1A1C20]">{{ $utama?->name ?? '-' }}</td>
                                <td class="px-4 py-3.5 text-[13px] text-[#424750]">{{ $cadangan?->name ?? '-' }}</td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[12px] font-semibold {{ $hasConflict ? 'bg-[#FFDCC3] text-[#2F1500]' : 'bg-[#C4FFCC] text-[#00210C]' }}">
                                        {{ $hasConflict ? 'Bentrok' : $sch->status_label }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button"
                                                @click="openReplace('{{ route('ketua.layanan.replace', ['mpp', $sch->id]) }}', '{{ $sch->lokasi_mpp }} — {{ $sch->tanggal->translatedFormat('d M Y') }}', '{{ $utama?->id }}', '{{ $cadangan?->id }}')"
                                                class="p-1.5 rounded text-[#004282] hover:bg-[#D5E3FF]">
                                            <span class="material-symbols-outlined text-[18px]">edit</span>
                                        </button>
                                        <form method="POST" action="{{ route('ketua.layanan.destroy', ['mpp', $sch->id]) }}"
                                              onsubmit="return confirm('Hapus jadwal MPP ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1.5 rounded text-[#BA1A1A] hover:bg-[#FFDAD6]">
                                                <span class="material-symbols-outlined text-[18px]">delete</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-[13px] text-[#424750]">Belum ada jadwal MPP tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Modal Ganti Petugas --}}
        <div x-show="replaceModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div @click="replaceModal = false" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
            <div class="relative z-10 w-full max-w-md rounded-2xl border border-[#C3C6D2] bg-white p-6 shadow-2xl">
                <h3 class="font-headline text-[18px] font-bold text-[#1A1C20]">Ganti Petugas MPP</h3>
                <p class="text-[13px] text-[#424750] mt-0.5" x-text="replaceLabel"></p>
                <form method="POST" :action="replaceAction" class="mt-4 flex flex-col gap-3.5">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Petugas Utama <span class="text-[#BA1A1A]">*</span></label>
                        <select name="petugas_utama_id" x-model="replaceUtamaId" required class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                            @foreach($pegawaiOptions as $peg)
                                <option value="{{ $peg->id }}">{{ $peg->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Petugas Cadangan</label>
                        <select name="petugas_cadangan_id" x-model="replaceCadanganId" class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                            <option value="">-- Tidak ada --</option>
                            @foreach($pegawaiOptions as $peg)
                                <option value="{{ $peg->id }}">{{ $peg->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[13px] font-semibold text-[#1A1C20] mb-1">Alasan Pergantian <span class="text-[#BA1A1A]">*</span></label>
                        <input type="text" name="alasan" required placeholder="Penyesuaian jadwal dinas luar"
                               class="w-full rounded-lg border border-[#C3C6D2] bg-white px-3 py-2 text-[13px]">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="replaceModal = false" class="px-4 py-2 rounded-lg border border-[#C3C6D2] text-[13px] font-semibold">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-[#004282] text-white text-xs font-semibold shadow-sm hover:bg-[#003163]">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
