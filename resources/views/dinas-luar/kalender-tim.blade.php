@extends('layouts.app')

@section('title', 'Kalender Dinas Tim')
@section('breadcrumb', 'Dinas Luar / Kalender Tim')

@section('content')
<div class="space-y-5" x-data="{ detail: null }" @cal-detail.window="detail = $event.detail">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900">Kalender Dinas Tim Infokom</h1>
            <p class="text-xs text-slate-500">Pantau ketersediaan seluruh personel Tim Infokom untuk menghindari bentrok penugasan. Rincian nominal biaya dibatasi sesuai hak akses.</p>
        </div>
        <div class="flex items-center gap-3 text-xs">
            <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-[#004282]"></span> Anda sebagai PIC</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-[#08A956]"></span> Personel Tim Lain</span>
        </div>
    </div>

    <div class="sim-card p-5">
        <div id="team-calendar"></div>
    </div>

    {{-- Modal Info Event --}}
    <div x-show="detail" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center p-4">
        <div @click="detail = null" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]"></div>
        <div class="relative z-10 w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-[11px] font-bold uppercase text-[#004282]">Jadwal Dinas Tim</p>
                    <h3 class="mt-0.5 text-base font-bold text-slate-900" x-text="detail?.kegiatan"></h3>
                </div>
                <button @click="detail = null" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100">×</button>
            </div>
            <div class="mt-4 space-y-2.5 rounded-xl bg-[#F5F7FA] p-4 text-xs">
                <div class="flex justify-between gap-2"><span class="text-slate-500">Tujuan</span><strong class="text-slate-900" x-text="detail?.tujuan"></strong></div>
                <div class="flex justify-between gap-2"><span class="text-slate-500">Tanggal</span><strong class="text-slate-900" x-text="detail?.tanggal"></strong></div>
                <div class="flex justify-between gap-2"><span class="text-slate-500">PIC</span><strong class="text-slate-900" x-text="detail?.pic"></strong></div>
                <div>
                    <span class="text-slate-500">Personel:</span>
                    <p class="mt-0.5 font-semibold text-slate-800" x-text="detail?.personel"></p>
                </div>
                <div class="flex justify-between gap-2"><span class="text-slate-500">Status</span><strong class="text-[#004282]" x-text="detail?.status"></strong></div>
            </div>
            <div class="mt-4 flex justify-end">
                <button @click="detail = null" class="rounded-lg bg-[#004282] px-4 py-2 text-xs font-semibold text-white">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('team-calendar');
    if (!el || !window.FullCalendarLib) return;
    const cal = new window.FullCalendarLib.Calendar(el, {
        plugins: [window.FullCalendarLib.dayGridPlugin, window.FullCalendarLib.interactionPlugin],
        initialView: 'dayGridMonth',
        locale: 'id',
        headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth' },
        buttonText: { today: 'Hari Ini' },
        events: @js($events),
        height: 'auto',
        eventClick(info) {
            info.jsEvent.preventDefault();
            window.dispatchEvent(new CustomEvent('cal-detail', { detail: info.event.extendedProps }));
        }
    });
    cal.render();
});
</script>
@endpush
