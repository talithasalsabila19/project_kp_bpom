@extends('layouts.app')

@section('title', 'Kartu Kendali SPJ')
@section('breadcrumb', 'Kartu Kendali SPJ')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900">Kartu Kendali SPJ &amp; Bukti Pengeluaran</h1>
            <p class="text-xs text-slate-500">Kartu kendali dibuat otomatis pada H+1 setelah tanggal kepulangan. Lengkapi 6 dokumen wajib maksimal 5 hari kerja.</p>
        </div>
    </div>

    {{-- Summary Legend --}}
    <div class="flex flex-wrap items-center gap-3 text-[11.5px]">
        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 font-semibold text-emerald-700">
            <span class="h-2 w-2 rounded-full bg-[#08A956]"></span> Normal (≤ 3 hari kerja)
        </span>
        <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-3 py-1 font-semibold text-amber-800">
            <span class="h-2 w-2 rounded-full bg-amber-500"></span> Peringatan (&gt; 3 hari kerja)
        </span>
        <span class="inline-flex items-center gap-1.5 rounded-full border border-red-200 bg-red-50 px-3 py-1 font-semibold text-red-700">
            <span class="h-2 w-2 rounded-full bg-red-600"></span> Overdue (&gt; 5 hari kerja)
        </span>
    </div>

    <div class="sim-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[880px] text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Nama Kegiatan &amp; Tujuan</th>
                        <th class="px-4 py-3">Tanggal Perjalanan</th>
                        <th class="px-4 py-3">PIC</th>
                        <th class="px-4 py-3">Progress Checklist</th>
                        <th class="px-4 py-3">Tenggat SPJ</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($list as $spj)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-slate-900">{{ $spj->dinasLuar?->nama_kegiatan }}</p>
                                <p class="text-[11px] text-slate-500">{{ $spj->dinasLuar?->tujuan }} • <span class="font-mono">{{ $spj->kode_spj }}</span></p>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap text-slate-600">
                                {{ $spj->dinasLuar?->tanggal_berangkat?->format('d M') }} – {{ $spj->dinasLuar?->tanggal_pulang?->format('d M Y') }}
                            </td>
                            <td class="px-4 py-3.5 font-semibold text-slate-800">{{ $spj->pic?->name }}</td>
                            <td class="px-4 py-3.5 w-44">
                                <div class="flex items-center gap-2">
                                    <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-200">
                                        <div class="h-full rounded-full {{ $spj->checklist_completed_count === 6 ? 'bg-[#08A956]' : ($spj->level_keterlambatan === 'overdue' ? 'bg-red-500' : ($spj->level_keterlambatan === 'peringatan' ? 'bg-amber-500' : 'bg-[#004282]')) }}"
                                             style="width: {{ $spj->checklist_percent }}%"></div>
                                    </div>
                                    <span class="font-bold text-slate-700">{{ $spj->checklist_completed_count }}/6</span>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <p class="font-bold {{ $spj->level_keterlambatan === 'overdue' ? 'text-red-600' : ($spj->level_keterlambatan === 'peringatan' ? 'text-amber-700' : 'text-slate-700') }}">
                                    {{ $spj->tenggat_spj->format('d M Y') }}
                                </p>
                                @if($spj->level_keterlambatan === 'overdue')
                                    <p class="text-[10.5px] font-bold text-red-600">Overdue ({{ $spj->hari_kerja_sejak_pulang }} hari kerja)</p>
                                @elseif($spj->level_keterlambatan === 'peringatan')
                                    <p class="text-[10.5px] font-semibold text-amber-700">H+{{ $spj->hari_kerja_sejak_pulang }} hari kerja</p>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold whitespace-nowrap {{ $spj->badge_status_classes }}">
                                    {{ $spj->label_status }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <a href="{{ route('spj.show', $spj) }}"
                                   class="inline-flex items-center gap-1 rounded-lg {{ $spj->status === 'selesai_tu' ? 'bg-[#08A956] hover:bg-[#068A45]' : 'bg-[#004282] hover:bg-[#003163]' }} px-3.5 py-1.5 text-[11px] font-semibold text-white">
                                    {{ $spj->status === 'selesai_tu' ? 'Lihat Detail' : 'Lengkapi SPJ' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center">
                                <i data-lucide="file-check-2" class="mx-auto h-10 w-10 text-slate-300"></i>
                                <p class="mt-2 text-sm font-semibold text-slate-700">Belum ada Kartu Kendali SPJ</p>
                                <p class="mt-0.5 text-xs text-slate-500">Kartu Kendali SPJ akan dibuat otomatis H+1 setelah perjalanan dinas selesai.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
