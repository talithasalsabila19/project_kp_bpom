@extends('layouts.app')

@section('title', 'Jadwal Dinas Saya')
@section('breadcrumb', 'Dinas Luar / Jadwal Saya')

@section('content')
<div class="space-y-5" x-data="{ view: 'daftar' }">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900">Jadwal Dinas Saya</h1>
            <p class="text-xs text-slate-500">Semua perjalanan dinas yang melibatkan Anda sebagai PIC maupun anggota tim.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex rounded-xl border border-slate-200 bg-white p-1">
                <button type="button" @click="view = 'daftar'"
                        :class="view === 'daftar' ? 'bg-[#004282] text-white' : 'text-slate-600 hover:text-slate-900'"
                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition">Daftar</button>
                <button type="button" @click="view = 'kalender'; $nextTick(() => initMyCalendar())"
                        :class="view === 'kalender' ? 'bg-[#004282] text-white' : 'text-slate-600 hover:text-slate-900'"
                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition">Kalender</button>
            </div>
            <a href="{{ route('dinas-luar.create') }}"
               class="inline-flex items-center gap-2 rounded-xl bg-[#004282] px-4 py-2 text-xs font-semibold text-white hover:bg-[#003163]">
                <i data-lucide="plus" class="h-4 w-4"></i>
                Tambah Dinas Luar
            </a>
        </div>
    </div>

    {{-- Filter bar --}}
    <form method="GET" action="{{ route('dinas-luar.jadwal-saya') }}" class="sim-card grid grid-cols-1 gap-3 p-4 sm:grid-cols-4">
        <select name="bulan" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <option value="">Semua Bulan</option>
            @foreach([1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'] as $m => $nm)
                <option value="{{ $m }}" @selected(request('bulan') == $m)>{{ $nm }}</option>
            @endforeach
        </select>
        <select name="tahun" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <option value="">Semua Tahun</option>
            @foreach([now()->year - 1, now()->year, now()->year + 1] as $th)
                <option value="{{ $th }}" @selected(request('tahun') == $th)>{{ $th }}</option>
            @endforeach
        </select>
        <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
            <option value="">Semua Status</option>
            <option value="draft" @selected(request('status') === 'draft')>Draft</option>
            <option value="menunggu_nomor_surat" @selected(request('status') === 'menunggu_nomor_surat')>Menunggu Nomor Surat</option>
            <option value="terjadwal" @selected(request('status') === 'terjadwal')>Terjadwal</option>
            <option value="selesai" @selected(request('status') === 'selesai')>Selesai</option>
        </select>
        <div class="flex gap-2">
            <button type="submit" class="flex-1 rounded-lg bg-[#004282] px-3 py-2 text-xs font-semibold text-white hover:bg-[#003163]">Filter</button>
            <a href="{{ route('dinas-luar.jadwal-saya') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
        </div>
    </form>

    {{-- Kalender View --}}
    <div x-show="view === 'kalender'" x-cloak class="sim-card p-5">
        <div id="my-calendar"></div>
    </div>

    {{-- Daftar View --}}
    <div x-show="view === 'daftar'" class="sim-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Kegiatan &amp; Tujuan</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">PIC</th>
                        <th class="px-4 py-3">Anggota Tim</th>
                        <th class="px-4 py-3">Nomor ST</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($jadwal as $dl)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-slate-900">{{ $dl->nama_kegiatan }}</p>
                                <p class="text-[11px] text-slate-500">{{ $dl->tujuan }}</p>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap text-slate-700">
                                {{ $dl->tanggal_berangkat->format('d M') }} – {{ $dl->tanggal_pulang->format('d M Y') }}
                            </td>
                            <td class="px-4 py-3.5 font-semibold text-slate-800">{{ $dl->pic?->name }}</td>
                            <td class="px-4 py-3.5 text-slate-600">{{ $dl->personel->pluck('name')->implode(', ') }}</td>
                            <td class="px-4 py-3.5">
                                <span class="{{ $dl->nomor_surat_tugas ? 'font-medium text-[#004282]' : 'text-amber-600 font-medium' }}">
                                    {{ $dl->nomor_surat_tugas ?? 'Menunggu Nomor' }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $dl->badge_status_classes }}">
                                    {{ $dl->label_status }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <a href="{{ route('dinas-luar.show', $dl) }}" class="rounded-lg bg-[#004282] px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-[#003163]">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-xs text-slate-500">
                                Belum ada jadwal perjalanan dinas yang melibatkan Anda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let myCalInstance = null;
function initMyCalendar() {
    if (myCalInstance || !window.FullCalendarLib) return;
    const el = document.getElementById('my-calendar');
    myCalInstance = new window.FullCalendarLib.Calendar(el, {
        plugins: [window.FullCalendarLib.dayGridPlugin, window.FullCalendarLib.interactionPlugin],
        initialView: 'dayGridMonth',
        locale: 'id',
        headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth' },
        buttonText: { today: 'Hari Ini' },
        events: @js($events),
        height: 'auto',
    });
    myCalInstance.render();
}
</script>
@endpush
