@extends('layouts.ketua')

@section('title', 'Manajemen Jadwal Layanan Publik')

@section('breadcrumb')
    <span>Ruang Kerja Ketua Tim</span>
    <span>/</span>
    <span class="text-white">Layanan Publik</span>
@endsection

@section('sidebar_card')
    <div class="p-3 rounded-xl bg-[#D5E3FF]/50 border border-[#004282]/25 flex flex-col gap-2">
        <span class="text-[11px] font-bold tracking-wide text-[#004282] uppercase">PENGAWASAN JADWAL</span>
        <p class="text-[13px] leading-snug text-[#424750]">Pastikan petugas piket tidak bentrok dengan jadwal dinas luar atau rapat tim.</p>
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
                <span class="text-[12px] font-semibold tracking-wide text-[#006D35] uppercase">PENJADWALAN &amp; PENUGASAN PETUGAS</span>
                <h1 class="font-headline text-[24px] font-bold text-[#1A1C20]">Manajemen Jadwal Layanan Publik</h1>
                <p class="text-[14px] text-[#424750]">Atur jadwal mingguan, tambah jadwal baru, ganti petugas saat bentrok, dan pantau 4 lokasi MPP sesuai jadwal resmi.</p>
            </div>
        </section>

        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('ketua.layanan.create', ['jenis' => $jenis]) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-[#08A956] text-white text-xs font-semibold shadow-sm hover:bg-[#068A45] transition-colors">
                <span class="material-symbols-outlined text-[18px]">add_circle</span>
                <span>Tambah Jadwal</span>
            </a>
        </div>

        {{-- Conflict Alert Banner --}}
        @if(!empty($allConflictAlerts))
            @php $firstAlert = $allConflictAlerts[0]; @endphp
            <div class="p-4 rounded-xl bg-[#FFDCC3]/70 border border-[#904D00]/40 flex flex-col gap-2.5">
                <div class="flex items-start gap-2.5 text-[#2F1500]">
                    <span class="material-symbols-outlined text-[#904D00] text-[20px] mt-0.5">warning</span>
                    <div>
                        <p class="text-[14px] font-bold">{{ count($allConflictAlerts) }} Potensi Bentrok Jadwal Petugas Terdeteksi</p>
                        <p class="text-[13px] mt-0.5">{{ $firstAlert['message'] }}</p>
                    </div>
                </div>
                @if($firstAlert['cadangan'])
                    <div>
                        <button type="button"
                                @click="openReplace('{{ route('ketua.layanan.replace', [$jenis, $firstAlert['jadwal_id']]) }}', 'Ganti ke Petugas Cadangan ({{ $firstAlert['cadangan']->name }})', '{{ $firstAlert['cadangan']->id }}', '')"
                                class="px-3.5 py-1.5 rounded-lg bg-[#904D00] text-white text-[12px] font-semibold hover:bg-[#004282] transition-colors">
                            Ganti ke Petugas Cadangan ({{ $firstAlert['cadangan']->name }})
                        </button>
                    </div>
                @endif
            </div>
        @endif

        {{-- Jadwal Petugas Layanan + Periode Filter --}}
        <section class="bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="font-headline text-[18px] font-bold text-[#1A1C20]">
                        {{ $jenisLayanan === 'cmb' ? 'Jadwal Petugas Layanan CMB' : 'Jadwal Petugas Layanan Tatap Muka' }}
                    </h2>
                    <p class="text-[13px] text-[#424750]">
                        {{ $jenisLayanan === 'cmb' ? 'Layanan Chatting Messaging Broadcast (CMB) — BBPOM di Bandar Lampung.' : 'Loket Pelayanan Informasi & Pengaduan Masyarakat — Kantor BBPOM di Bandar Lampung.' }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if($periodeOptions->isNotEmpty())
                        <form method="GET" action="{{ route('ketua.layanan.index', $jenis) }}" class="flex items-center gap-2">
                            <span class="text-[12px] text-[#424750]">Periode:</span>
                            <select name="periode" onchange="this.form.submit()" class="rounded-lg border border-[#C3C6D2] bg-white px-3 py-1.5 text-[12px]">
                                <option value="">Semua Periode</option>
                                @foreach($periodeOptions as $opt)
                                    <option value="{{ $opt }}" @selected(request('periode') === $opt)>{{ $opt }}</option>
                                @endforeach
                            </select>
                        </form>
                    @endif
                    <span class="px-3 py-1 rounded-full bg-[#D5E3FF] text-[#001B3C] text-[12px] font-semibold">5 Hari Kerja Terintegrasi Admin</span>
                </div>
            </div>

            <div class="overflow-x-auto border border-[#C3C6D2] rounded-lg">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-[#F5F7FA] border-b border-[#C3C6D2]">
                        <tr>
                            <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Hari &amp; Tanggal</th>
                            <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Waktu Piket</th>
                            <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Petugas Utama</th>
                            <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Petugas Cadangan</th>
                            <th class="px-4 py-3 text-[12px] font-semibold text-[#424750]">Status Jadwal</th>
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
                                <td class="px-4 py-3.5 text-[14px] font-semibold text-[#1A1C20] whitespace-nowrap">
                                    {{ $sch->tanggal->translatedFormat('l, d M Y') }}
                                </td>
                                <td class="px-4 py-3.5 font-mono text-[13px] text-[#1A1C20] tabular-nums whitespace-nowrap">
                                    {{ substr((string) $sch->jam_mulai, 0, 5) }}–{{ substr((string) $sch->jam_selesai, 0, 5) }} WIB
                                </td>
                                <td class="px-4 py-3.5 text-[13px] font-semibold text-[#1A1C20]">{{ $utama?->name ?? '-' }}</td>
                                <td class="px-4 py-3.5 text-[13px] text-[#424750]">{{ $cadangan?->name ?? '-' }}</td>
                                <td class="px-4 py-3.5">
                                    @if($hasConflict)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#FFDCC3] text-[#2F1500] text-[12px] font-semibold">
                                            Bentrok Dinas Luar
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#C4FFCC] text-[#00210C] text-[12px] font-semibold">
                                            {{ $sch->status_label }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button"
                                                @click="openReplace('{{ route('ketua.layanan.replace', [$jenis, $sch->id]) }}', '{{ $sch->tanggal->translatedFormat('l, d M Y') }}', '{{ $utama?->id }}', '{{ $cadangan?->id }}')"
                                                title="Ganti Petugas"
                                                class="p-1.5 rounded text-[#004282] hover:bg-[#D5E3FF] transition-colors">
                                            <span class="material-symbols-outlined text-[18px]">edit</span>
                                        </button>
                                        <form method="POST" action="{{ route('ketua.layanan.destroy', [$jenis, $sch->id]) }}"
                                              onsubmit="return confirm('Hapus jadwal layanan ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Hapus Jadwal"
                                                    class="p-1.5 rounded text-[#BA1A1A] hover:bg-[#FFDAD6] transition-colors">
                                                <span class="material-symbols-outlined text-[18px]">delete</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-[13px] text-[#424750]">
                                    Belum ada jadwal petugas untuk layanan ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Riwayat Jadwal & Perubahan Petugas --}}
        <section class="bg-white border border-[#C3C6D2] rounded-xl p-6 flex flex-col gap-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <span class="text-[11px] font-bold tracking-wide text-[#004282] uppercase">JEJAK AUDIT PENUGASAN</span>
                    <h2 class="font-headline text-[18px] font-bold text-[#1A1C20]">Riwayat Jadwal &amp; Perubahan Petugas</h2>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-[#F5F7FA] text-[#424750] text-[12px] font-semibold">Tersimpan Otomatis</span>
            </div>

            <div class="overflow-x-auto border border-[#C3C6D2] rounded-lg">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-[#F5F7FA] border-b border-[#C3C6D2]">
                        <tr>
                            <th class="px-4 py-2.5 text-[12px] font-semibold text-[#424750]">Tanggal Perubahan</th>
                            <th class="px-4 py-2.5 text-[12px] font-semibold text-[#424750]">Layanan &amp; Slot Jadwal</th>
                            <th class="px-4 py-2.5 text-[12px] font-semibold text-[#424750]">Petugas Sebelumnya</th>
                            <th class="px-4 py-2.5 text-[12px] font-semibold text-[#424750]">Petugas Pengganti</th>
                            <th class="px-4 py-2.5 text-[12px] font-semibold text-[#424750]">Alasan Penggantian</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#C3C6D2]">
                        @forelse($riwayat as $rw)
                            <tr>
                                <td class="px-4 py-3 font-mono text-[12px] text-[#424750] whitespace-nowrap">{{ $rw->created_at?->translatedFormat('d M Y') }}</td>
                                <td class="px-4 py-3 text-[13px] font-semibold text-[#1A1C20]">{{ $rw->jadwal?->lokasi_ringkas ?? strtoupper($rw->jenis_layanan) }}</td>
                                <td class="px-4 py-3 text-[13px] text-[#424750]">{{ $rw->petugas_lama ?: '-' }}</td>
                                <td class="px-4 py-3 text-[13px] font-semibold text-[#006D35]">{{ $rw->petugas_baru ?: '-' }}</td>
                                <td class="px-4 py-3 text-[13px] text-[#424750]">{{ $rw->alasan ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-[13px] text-[#424750]">Belum ada riwayat perubahan petugas.</td>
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
                <h3 class="font-headline text-[18px] font-bold text-[#1A1C20]">Atur / Ganti Petugas Layanan</h3>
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
                        <input type="text" name="alasan" required placeholder="Contoh: Penyesuaian jadwal dinas luar"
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
