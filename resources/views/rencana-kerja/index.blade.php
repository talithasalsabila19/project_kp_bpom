@extends('layouts.app')

@section('title', 'Riwayat Rencana Kerja')
@section('breadcrumb', 'Rencana Kerja / Riwayat')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900">Riwayat Rencana Kerja Saya</h1>
            <p class="text-xs text-slate-500">Pantau seluruh rencana kerja pribadi, estimasi anggaran, status pelaksanaan, dan tautan bukti dukung Google Drive.</p>
        </div>
        <a href="{{ route('rencana-kerja.create') }}"
           class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-[#004282] px-4 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-[#003163]">
            <i data-lucide="plus" class="h-4 w-4"></i>
            <span>Tambah Rencana Kerja</span>
        </a>
    </div>

    {{-- 5 Summary KPI Cards --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        <div class="sim-card p-4">
            <p class="text-[11px] font-bold uppercase text-slate-500">Total Kegiatan</p>
            <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ $stats['total'] }}</p>
        </div>
        <div class="sim-card p-4">
            <p class="text-[11px] font-bold uppercase text-slate-500">Belum Dimulai</p>
            <p class="mt-1.5 text-2xl font-extrabold text-slate-600">{{ $stats['belum_mulai'] }}</p>
        </div>
        <div class="sim-card p-4">
            <p class="text-[11px] font-bold uppercase text-[#004282]">Sedang Berjalan</p>
            <p class="mt-1.5 text-2xl font-extrabold text-[#004282]">{{ $stats['berjalan'] }}</p>
        </div>
        <div class="sim-card p-4">
            <p class="text-[11px] font-bold uppercase text-[#08A956]">Selesai</p>
            <p class="mt-1.5 text-2xl font-extrabold text-[#08A956]">{{ $stats['selesai'] }}</p>
        </div>
        <div class="sim-card p-4">
            <p class="text-[11px] font-bold uppercase text-amber-600">Tertunda</p>
            <p class="mt-1.5 text-2xl font-extrabold text-amber-600">{{ $stats['tertunda'] }}</p>
        </div>
    </div>

    {{-- Filter & Table Card --}}
    <div class="sim-card overflow-hidden">
        <form method="GET" action="{{ route('rencana-kerja.index') }}" class="grid grid-cols-1 gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-6">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama kegiatan..."
                   class="rounded-lg border border-slate-300 px-3 py-2 text-xs outline-none focus:border-[#004282] lg:col-span-2">

            <select name="tahun" class="rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs outline-none focus:border-[#004282]">
                <option value="">Semua Tahun</option>
                @foreach($tahunList as $th)
                    <option value="{{ $th }}" @selected(request('tahun') == $th)>{{ $th }}</option>
                @endforeach
            </select>

            <select name="triwulan" class="rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs outline-none focus:border-[#004282]">
                <option value="">Semua Triwulan</option>
                <option value="1" @selected(request('triwulan') == '1')>TW I</option>
                <option value="2" @selected(request('triwulan') == '2')>TW II</option>
                <option value="3" @selected(request('triwulan') == '3')>TW III</option>
                <option value="4" @selected(request('triwulan') == '4')>TW IV</option>
            </select>

            <select name="bulan" class="rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs outline-none focus:border-[#004282]">
                <option value="">Semua Bulan</option>
                @foreach([1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'] as $m => $nm)
                    <option value="{{ $m }}" @selected(request('bulan') == $m)>{{ $nm }}</option>
                @endforeach
            </select>

            <select name="status" class="rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs outline-none focus:border-[#004282]">
                <option value="">Semua Status</option>
                <option value="belum_mulai" @selected(request('status') == 'belum_mulai')>Belum Mulai</option>
                <option value="berjalan" @selected(request('status') == 'berjalan')>Berjalan</option>
                <option value="selesai" @selected(request('status') == 'selesai')>Selesai</option>
                <option value="tertunda" @selected(request('status') == 'tertunda')>Tertunda</option>
            </select>

            <select name="sub_kegiatan_id" class="rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs outline-none focus:border-[#004282] lg:col-span-3">
                <option value="">Semua Sub-Kegiatan</option>
                @foreach($subKegiatanList as $sub)
                    <option value="{{ $sub->id }}" @selected(request('sub_kegiatan_id') == $sub->id)>{{ $sub->kode }} — {{ $sub->nama }}</option>
                @endforeach
            </select>

            <div class="flex items-center gap-2 lg:col-span-3 lg:justify-end">
                <a href="{{ route('rencana-kerja.index') }}" class="rounded-lg border border-slate-300 px-3.5 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-[#004282] px-4 py-2 text-xs font-semibold text-white hover:bg-[#003163]">
                    <i data-lucide="filter" class="h-3.5 w-3.5"></i>
                    <span>Terapkan Filter</span>
                </button>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[960px] text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Nama Kegiatan</th>
                        <th class="px-4 py-3">Sub-Kegiatan</th>
                        <th class="px-4 py-3">Periode</th>
                        <th class="px-4 py-3">Mulai / Target</th>
                        <th class="px-4 py-3 text-right">Estimasi Anggaran</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Bukti Dukung</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($items as $rk)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-slate-900">{{ $rk->nama_kegiatan }}</p>
                                <div class="mt-0.5 flex items-center gap-2 text-[11px] text-slate-500">
                                    @if($rk->status_dokumen === 'draft')
                                        <span class="rounded bg-slate-200 px-1.5 py-0.5 text-[10px] font-bold text-slate-700">DRAFT</span>
                                    @endif
                                    @if($rk->butuh_dinas_luar)
                                        <span class="rounded bg-sky-100 px-1.5 py-0.5 text-[10px] font-semibold text-[#004282]">Perlu Dinas</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-slate-600">{{ $rk->subKegiatan?->nama ?? '-' }}</td>
                            <td class="px-4 py-3.5 text-slate-600">{{ $rk->label_periode }}</td>
                            <td class="px-4 py-3.5 text-slate-600 whitespace-nowrap">
                                {{ $rk->tanggal_mulai->format('d M Y') }}<br>
                                <span class="text-[11px] text-slate-400">s.d. {{ $rk->tanggal_selesai->format('d M Y') }}</span>
                            </td>
                            <td class="px-4 py-3.5 text-right font-semibold text-slate-800 whitespace-nowrap">
                                Rp{{ number_format((float)$rk->estimasi_anggaran, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold whitespace-nowrap {{ $rk->badge_status_classes }}">
                                    {{ $rk->label_status }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                @if($rk->link_bukti_dukung)
                                    <a href="{{ $rk->link_bukti_dukung }}" target="_blank" rel="noopener"
                                       class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 border border-emerald-200 px-2.5 py-1 text-[11px] font-semibold text-[#08A956] hover:bg-emerald-100">
                                        <i data-lucide="external-link" class="h-3 w-3"></i>
                                        <span>Drive</span>
                                    </a>
                                @else
                                    <span class="text-slate-400">Belum ada</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('rencana-kerja.show', $rk) }}" title="Lihat Detail"
                                       class="rounded-lg border border-slate-200 p-1.5 text-slate-600 hover:bg-slate-100">
                                        <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                    </a>
                                    @if($rk->canBeEditedBy(auth()->user()))
                                        <a href="{{ route('rencana-kerja.edit', $rk) }}" title="Edit"
                                           class="rounded-lg border border-sky-200 p-1.5 text-[#004282] hover:bg-sky-50">
                                            <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                        </a>
                                    @endif
                                    @if($rk->canBeDeletedBy(auth()->user()))
                                        <button type="button" title="Hapus"
                                                @click="openConfirm('Hapus Rencana Kerja?', 'Rencana kerja {{ addslashes($rk->nama_kegiatan) }} akan dihapus dan komitmen dana terikat akan dilepas.', '{{ route('rencana-kerja.destroy', $rk) }}', 'DELETE')"
                                                class="rounded-lg border border-red-200 p-1.5 text-red-600 hover:bg-red-50">
                                            <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center">
                                <i data-lucide="clipboard-x" class="mx-auto h-10 w-10 text-slate-300"></i>
                                <p class="mt-2 text-sm font-semibold text-slate-700">Tidak ada rencana kerja yang cocok</p>
                                <p class="mt-0.5 text-xs text-slate-500">Coba ubah filter pencarian atau tambahkan rencana kerja baru.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($items->hasPages())
            <div class="border-t border-slate-100 px-5 py-3">
                {{ $items->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
