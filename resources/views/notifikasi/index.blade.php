@extends('layouts.app')

@section('title', 'Notifikasi')
@section('breadcrumb', 'Notifikasi')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900">Pusat Notifikasi</h1>
            <p class="text-xs text-slate-500">Pengingat jadwal dinas, ketersediaan Surat Tugas, perubahan jadwal, dan tenggat SPJ.</p>
        </div>
        @if($unreadCount > 0)
            <form method="POST" action="{{ route('notifikasi.read-all') }}">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-[#004282] px-4 py-2 text-xs font-semibold text-white hover:bg-[#003163]">
                    <i data-lucide="check-check" class="h-4 w-4"></i>
                    <span>Tandai Semua Sudah Dibaca ({{ $unreadCount }})</span>
                </button>
            </form>
        @endif
    </div>

    <div class="sim-card overflow-hidden">
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 px-5 py-3">
            @foreach(['semua' => 'Semua', 'belum_dibaca' => 'Belum Dibaca', 'sudah_dibaca' => 'Sudah Dibaca'] as $key => $label)
                <a href="{{ route('notifikasi.index', ['filter' => $key]) }}"
                   class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition {{ $filter === $key ? 'bg-[#004282] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($notifikasi as $item)
                <div class="flex flex-col gap-3 p-5 sm:flex-row sm:items-start sm:justify-between {{ $item->is_read ? 'bg-white' : 'bg-blue-50/40' }}">
                    <div class="flex items-start gap-3">
                        <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $item->level === 'danger' ? 'bg-red-100 text-red-600' : ($item->level === 'warning' ? 'bg-amber-100 text-amber-700' : ($item->level === 'success' ? 'bg-emerald-100 text-[#08A956]' : 'bg-sky-100 text-[#004282]')) }}">
                            <i data-lucide="{{ $item->level === 'danger' ? 'alert-octagon' : ($item->level === 'warning' ? 'clock' : ($item->level === 'success' ? 'calendar-check' : 'file-text')) }}" class="h-4 w-4"></i>
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-sm font-bold text-slate-900">{{ $item->judul }}</h3>
                                @if(!$item->is_read)
                                    <span class="rounded-full bg-[#08A956] px-2 py-0.5 text-[10px] font-bold text-white">Baru</span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs leading-relaxed text-slate-600">{{ $item->pesan }}</p>
                            <p class="mt-1.5 text-[11px] text-slate-400">{{ $item->created_at->translatedFormat('d F Y, H:i') }} • {{ $item->created_at->diffForHumans() }}</p>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        @if($item->tautan)
                            <form method="POST" action="{{ route('notifikasi.read', $item) }}">
                                @csrf
                                <input type="hidden" name="redirect" value="1">
                                <button type="submit" class="rounded-lg bg-[#004282] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#003163]">
                                    Buka Detail
                                </button>
                            </form>
                        @endif
                        @if(!$item->is_read)
                            <form method="POST" action="{{ route('notifikasi.read', $item) }}">
                                @csrf
                                <button type="submit" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                    Tandai Dibaca
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="px-5 py-12 text-center">
                    <i data-lucide="bell-off" class="mx-auto h-10 w-10 text-slate-300"></i>
                    <p class="mt-3 text-sm font-semibold text-slate-700">Belum ada notifikasi pada kategori ini</p>
                </div>
            @endforelse
        </div>

        @if($notifikasi->hasPages())
            <div class="border-t border-slate-100 px-5 py-3">
                {{ $notifikasi->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
