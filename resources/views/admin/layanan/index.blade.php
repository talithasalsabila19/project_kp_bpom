@extends('layouts.admin')

@section('title', $meta['title'])
@section('breadcrumb')
    <span class="font-medium text-blue-100">SIKOM</span>
    <span class="mx-1.5 text-white/60">/</span>
    <span class="font-medium text-blue-100">Layanan Publik</span>
    <span class="mx-1.5 text-white/60">/</span>
    <span class="font-bold text-white">{{ $meta['breadcrumb'] }}</span>
@endsection
@section('header_badge')
    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[11px] font-semibold text-white">
        <i data-lucide="{{ $jenisLayanan === 'mpp' ? 'map-pin' : 'calendar-check' }}" class="h-3.5 w-3.5"></i>
        @if($jenisLayanan === 'mpp')
            4 Lokasi Mal Pelayanan Publik
        @else
            {{ $totalAktif > 0 ? "{$totalSynced}/{$totalAktif} Tersinkron ke Kalender SIKOM" : 'Kalender Internal SIKOM Siap' }}
        @endif
    </span>
@endsection

@section('content')
<div class="space-y-5" x-data="layananManager({
    tab: '{{ $activeTab }}',
    events: @js($calendarEvents),
})">
    <div>
        <h1 class="text-xl font-extrabold tracking-tight text-slate-900 sm:text-[23px]">{{ $meta['title'] }}</h1>
        <p class="mt-0.5 text-xs text-slate-500 sm:text-[13px]">{{ $meta['desc'] }}</p>
        <div class="mt-3">
            <button type="button" @click="openCreate()"
                    class="inline-flex items-center gap-2 rounded-lg bg-[#004282] px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-[#003163]">
                <i data-lucide="plus" class="h-4 w-4"></i>
                <span>{{ $meta['add_label'] }}</span>
            </button>
        </div>
    </div>

    {{-- Top Cards: 4 MPP location cards OR 3 summary cards --}}
    @if($jenisLayanan === 'mpp')
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach(\App\Models\JadwalLayananPublik::LOKASI_MPP as $i => $lok)
                <a href="{{ route('admin.layanan.index', ['jenis' => 'mpp', 'lokasi_mpp' => $lok]) }}"
                   class="sim-card p-4 transition {{ ($filters['lokasi_mpp'] ?? '') === $lok ? 'border-[#004282] ring-1 ring-[#004282]/30' : 'hover:border-[#004282]/40' }}">
                    <div class="flex items-start justify-between">
                        <span class="text-[10.5px] font-bold uppercase tracking-wider text-[#004282]">Lokasi {{ $i + 1 }}</span>
                        <i data-lucide="building-2" class="h-4 w-4 text-[#004282]"></i>
                    </div>
                    <p class="mt-1.5 text-sm font-extrabold text-slate-900">{{ $lok }}</p>
                    <p class="mt-0.5 text-xs text-slate-500">{{ $lokasiCounts[$lok] ?? 0 }} jadwal aktif</p>
                </a>
            @endforeach
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="sim-card p-4">
                <div class="flex items-start justify-between">
                    <p class="text-[10.5px] font-bold uppercase tracking-wider text-slate-400">{{ $meta['card_label'] }}</p>
                    <i data-lucide="calendar" class="h-4 w-4 text-[#004282]"></i>
                </div>
                <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ $totalAktif }}</p>
                <p class="mt-0.5 text-xs text-slate-500">{{ $totalSynced }} tersinkron ke kalender SIKOM</p>
            </div>
            <div class="sim-card p-4">
                <div class="flex items-start justify-between">
                    <p class="text-[10.5px] font-bold uppercase tracking-wider text-slate-400">Akses &amp; Sumber Petugas</p>
                    <i data-lucide="users" class="h-4 w-4 text-[#08A956]"></i>
                </div>
                <p class="mt-2 text-base font-extrabold text-slate-900">Master Pegawai Infokom</p>
                <p class="mt-0.5 text-xs text-slate-500">Admin kelola, Staf lihat jadwal &amp; bentrok</p>
            </div>
            <div class="sim-card p-4">
                <div class="flex items-start justify-between">
                    <p class="text-[10.5px] font-bold uppercase tracking-wider text-slate-400">Riwayat Pergantian</p>
                    <i data-lucide="arrow-left-right" class="h-4 w-4 text-amber-600"></i>
                </div>
                <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ $totalPergantian }}</p>
                <p class="mt-0.5 text-xs text-slate-500">{{ $meta['riwayat_label'] }}</p>
            </div>
        </div>
    @endif

    {{-- Filter & View Switcher Bar --}}
    <div class="sim-card flex flex-wrap items-center gap-3 p-3.5">
        <form method="GET" action="{{ route('admin.layanan.index', $meta['slug']) }}" class="flex flex-1 flex-wrap items-center gap-2.5">
            <input type="hidden" name="tab" :value="tab">
            <div class="relative min-w-[180px] flex-1">
                <i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama petugas..."
                       class="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-xs outline-none focus:border-[#004282]">
            </div>
            @if($jenisLayanan === 'mpp')
                <select name="lokasi_mpp" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                    <option value="">Semua Lokasi MPP</option>
                    @foreach(\App\Models\JadwalLayananPublik::LOKASI_MPP as $lok)
                        <option value="{{ $lok }}" @selected(($filters['lokasi_mpp'] ?? '') === $lok)>{{ $lok }}</option>
                    @endforeach
                </select>
            @endif
            <select name="periode" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                <option value="">Semua Periode</option>
                @foreach($periodeOptions as $per)
                    <option value="{{ $per }}" @selected(($filters['periode'] ?? '') === $per)>{{ $per }}</option>
                @endforeach
            </select>
            <select name="status" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                <option value="">Semua Status</option>
                @foreach(\App\Models\JadwalLayananPublik::STATUS_LABELS as $stKey => $stLabel)
                    <option value="{{ $stKey }}" @selected(($filters['status'] ?? '') === $stKey)>{{ $stLabel }}</option>
                @endforeach
            </select>
        </form>

        <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5 text-[11.5px] font-semibold">
            @foreach(['daftar' => 'Daftar', 'mingguan' => 'Mingguan', 'bulanan' => 'Bulanan', 'riwayat' => 'Riwayat'] as $tk => $tl)
                <button type="button" @click="switchTab('{{ $tk }}')"
                        :class="tab === '{{ $tk }}' ? 'bg-[#004282] text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                        class="rounded-md px-3 py-1.5 transition">{{ $tl }}</button>
            @endforeach
        </div>
    </div>

    {{-- TAB 1: DAFTAR --}}
    <div x-show="tab === 'daftar'" class="sim-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[920px] text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        @if($jenisLayanan === 'mpp')
                            <th class="px-5 py-3">Lokasi MPP</th>
                        @endif
                        <th class="px-5 py-3">Tanggal &amp; Periode</th>
                        <th class="px-4 py-3">Petugas (Master Pegawai)</th>
                        @if($jenisLayanan !== 'mpp')
                            <th class="px-4 py-3">Keterangan</th>
                        @endif
                        <th class="px-4 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($schedules as $s)
                        @php
                            $payload = [
                                'id' => $s->id,
                                'lokasi_mpp' => $s->lokasi_mpp ?? '',
                                'lokasi_ringkas' => $s->lokasi_ringkas,
                                'tanggal' => $s->tanggal->toDateString(),
                                'tanggal_display' => $s->tanggal->translatedFormat('l, d M Y'),
                                'periode_label' => $s->periode_label,
                                'shift_label' => $s->shift_label,
                                'keterangan' => $s->keterangan ?? '',
                                'status' => $s->status,
                                'status_label' => $s->status_label,
                                'sync_to_kalender' => $s->sync_to_kalender,
                                'sync_status' => $s->sync_status,
                                'sync_message' => $s->sync_message ?? 'Belum disinkronkan.',
                                'utama_ids' => $s->petugasUtama->pluck('id')->all(),
                                'cadangan_ids' => $s->petugasCadangan->pluck('id')->all(),
                                'utama_names' => $s->petugasUtama->pluck('name')->all(),
                                'cadangan_names' => $s->petugasCadangan->pluck('name')->all(),
                                'update_url' => route('admin.layanan.update', [$meta['slug'], $s]),
                                'replace_url' => route('admin.layanan.replace', [$meta['slug'], $s]),
                                'riwayat' => $s->riwayat->take(5)->map(fn ($r) => [
                                    'aksi' => str($r->aksi)->replace('_', ' ')->title()->toString(),
                                    'catatan' => $r->catatan,
                                    'by' => $r->changer?->name ?? 'Sistem',
                                    'at' => $r->created_at?->format('d M Y, H:i'),
                                ])->all(),
                            ];
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            @if($jenisLayanan === 'mpp')
                                <td class="px-5 py-3.5">
                                    <p class="font-bold text-slate-900">{{ $s->lokasi_mpp }}</p>
                                    <p class="mt-0.5 text-[11px] text-slate-500">{{ $s->keterangan ?: 'Layanan informasi & konsultasi BBPOM' }}</p>
                                </td>
                            @endif
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <p class="font-bold text-slate-900">{{ $s->tanggal->translatedFormat('l, d M Y') }}</p>
                                <p class="mt-0.5 text-[11px] text-slate-500">{{ $s->periode_label }} | {{ $s->shift_label }}</p>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex flex-wrap gap-1">
                                    @foreach($s->petugasUtama as $u)
                                        <span class="rounded-full bg-[#EBF3FB] border border-sky-200 px-2.5 py-0.5 text-[10.5px] font-bold text-[#004282]">
                                            {{ $u->name }}
                                        </span>
                                    @endforeach
                                </div>
                                @if($s->petugasCadangan->isNotEmpty())
                                    <div class="mt-1.5 flex flex-wrap items-center gap-1">
                                        <span class="text-[10.5px] text-slate-400">Cadangan:</span>
                                        @foreach($s->petugasCadangan as $c)
                                            <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[10.5px] font-semibold text-[#067A4D]">
                                                {{ $c->name }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            @if($jenisLayanan !== 'mpp')
                                <td class="px-4 py-3.5 text-slate-600 max-w-[260px]">{{ $s->keterangan ?: '-' }}</td>
                            @endif
                            <td class="px-4 py-3.5">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[10.5px] font-bold {{ $s->status_badge_classes }}">
                                    {{ $s->status_label }}
                                </span>
                                @if($s->sync_status === 'tersinkron')
                                    <p class="mt-1 text-[10px] font-medium text-[#08A956]">Tersinkron SIKOM</p>
                                @elseif($s->sync_status === 'gagal')
                                    <p class="mt-1 text-[10px] font-medium text-red-600">Gagal Sinkron</p>
                                @else
                                    <p class="mt-1 text-[10px] text-slate-400">Belum Sinkron</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" @click="detailItem = {{ Js::from($payload) }}"
                                            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-50">
                                        Detail
                                    </button>
                                    <button type="button" @click="openReplace({{ Js::from($payload) }})"
                                            class="rounded-lg border border-emerald-300 bg-emerald-50 px-2.5 py-1.5 text-[11px] font-semibold text-[#067A4D] hover:bg-emerald-100">
                                        Ganti Petugas
                                    </button>
                                    <button type="button" @click="openEdit({{ Js::from($payload) }})"
                                            title="Edit Jadwal"
                                            class="rounded-lg border border-slate-300 bg-white p-1.5 text-slate-600 hover:border-[#004282] hover:text-[#004282]">
                                        <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                    </button>
                                    <button type="button"
                                            @click="openConfirm('Konfirmasi Penghapusan', 'Apakah Anda yakin ingin menghapus jadwal {{ $s->lokasi_ringkas }} tanggal {{ $s->tanggal->format('d/m/Y') }}? Riwayat perubahan tetap tersimpan.', '{{ route('admin.layanan.destroy', [$meta['slug'], $s]) }}')"
                                            title="Hapus Jadwal"
                                            class="rounded-lg border border-red-200 bg-white p-1.5 text-red-600 hover:bg-red-50">
                                        <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center">
                                <i data-lucide="calendar-x" class="mx-auto h-9 w-9 text-slate-300"></i>
                                <p class="mt-2 text-sm font-semibold text-slate-700">Belum ada jadwal {{ $meta['title'] }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">Klik tombol <strong>{{ $meta['add_label'] }}</strong> untuk menambahkan penugasan petugas utama dan cadangan.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 px-5 py-3 text-xs">
            <span class="text-slate-500">Menampilkan {{ $schedules->count() }} jadwal</span>
            <span class="font-semibold {{ $totalAktif > 0 && $totalSynced === $totalAktif ? 'text-[#08A956]' : 'text-slate-500' }}">
                @if($totalAktif === 0)
                    Sinkronisasi Kalender Internal SIKOM Siap (belum ada jadwal)
                @else
                    Sinkronisasi Kalender Internal SIKOM: {{ $totalSynced }}/{{ $totalAktif }} jadwal tersinkron
                @endif
            </span>
        </div>
    </div>

    {{-- TAB 2: MINGGUAN --}}
    <div x-show="tab === 'mingguan'" x-cloak class="space-y-4">
        @forelse($weeklyGroups as $weekLabel => $weekItems)
            <div class="sim-card overflow-hidden">
                <div class="border-b border-slate-100 bg-slate-50 px-5 py-3 flex items-center justify-between">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#004282]">{{ $weekLabel }}</h3>
                    <span class="text-[11px] font-semibold text-slate-500">{{ $weekItems->count() }} jadwal</span>
                </div>
                <div class="divide-y divide-slate-100">
                    @foreach($weekItems as $wi)
                        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 text-xs">
                            <div>
                                <p class="font-bold text-slate-900">{{ $wi->tanggal->translatedFormat('l, d M Y') }} @if($wi->jenis_layanan === 'mpp') — <span class="text-[#004282]">{{ $wi->lokasi_mpp }}</span>@endif</p>
                                <p class="text-[11px] text-slate-500">{{ $wi->shift_label }} | {{ $wi->keterangan ?: '-' }}</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                @foreach($wi->petugasUtama as $u)
                                    <span class="rounded-full bg-[#EBF3FB] px-2.5 py-0.5 text-[10.5px] font-bold text-[#004282]">{{ $u->name }}</span>
                                @endforeach
                                @foreach($wi->petugasCadangan as $c)
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[10.5px] font-semibold text-[#067A4D]">Cad: {{ $c->name }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="sim-card p-10 text-center text-xs text-slate-500">Belum ada jadwal mingguan yang tercatat.</div>
        @endforelse
    </div>

    {{-- TAB 3: BULANAN (FullCalendar) --}}
    <div x-show="tab === 'bulanan'" x-cloak class="sim-card p-5">
        <div id="layanan-calendar"></div>
    </div>

    {{-- TAB 4: RIWAYAT PERUBAHAN --}}
    <div x-show="tab === 'riwayat'" x-cloak class="sim-card overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="text-sm font-bold text-slate-900">Riwayat Perubahan &amp; Pergantian Petugas</h2>
            <p class="text-xs text-slate-500">Seluruh riwayat tersimpan permanen dan tidak terhapus saat jadwal diperbarui.</p>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($riwayat as $r)
                <div class="flex flex-col gap-2 px-5 py-3.5 text-xs sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $r->aksi === 'ganti_petugas' ? 'bg-amber-100 text-amber-800' : ($r->aksi === 'dihapus' ? 'bg-red-100 text-red-700' : 'bg-[#EBF3FB] text-[#004282]') }}">
                                {{ str($r->aksi)->replace('_', ' ')->title() }}
                            </span>
                            <span class="font-bold text-slate-900">{{ $r->data_baru['lokasi'] ?? $r->data_lama['lokasi'] ?? $meta['title'] }}</span>
                            <span class="text-slate-500">({{ $r->data_baru['tanggal'] ?? $r->data_lama['tanggal'] ?? '-' }})</span>
                        </div>
                        <p class="mt-1 text-slate-600">{{ $r->catatan ?: '-' }}</p>
                        @if(!empty($r->data_lama['petugas_utama']) || !empty($r->data_baru['petugas_utama']))
                            <p class="mt-1 text-[11px] text-slate-500">
                                Utama:
                                <span class="line-through">{{ implode(', ', $r->data_lama['petugas_utama'] ?? []) ?: '-' }}</span>
                                → <strong>{{ implode(', ', $r->data_baru['petugas_utama'] ?? []) ?: '-' }}</strong>
                            </p>
                        @endif
                    </div>
                    <div class="shrink-0 text-right text-[11px] text-slate-400">
                        <p class="font-semibold text-slate-700">{{ $r->changer?->name ?? 'Sistem' }}</p>
                        <p>{{ $r->created_at?->format('d M Y, H:i') }} WIB</p>
                    </div>
                </div>
            @empty
                <div class="px-5 py-10 text-center text-xs text-slate-500">Belum ada riwayat perubahan jadwal.</div>
            @endforelse
        </div>
        @if($riwayat->hasPages())
            <div class="border-t border-slate-100 px-5 py-3">{{ $riwayat->links() }}</div>
        @endif
    </div>

    {{-- MODAL TAMBAH / EDIT JADWAL --}}
    <div x-show="formOpen" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div @click="formOpen = false" class="fixed inset-0 bg-slate-900/45 backdrop-blur-[1px]"></div>
        <div class="relative z-10 max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h2 class="text-base font-bold text-slate-900" x-text="formMode === 'create' ? '{{ $meta['add_label'] }}' : 'Edit {{ $meta['title'] }}'"></h2>
                <button type="button" @click="formOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>
            <form :action="formAction" method="POST" class="p-6 space-y-4">
                @csrf
                <input type="hidden" name="_method" :value="formMode === 'edit' ? 'PUT' : 'POST'">

                @if($jenisLayanan === 'mpp')
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Lokasi Mal Pelayanan Publik (MPP) <span class="text-red-500">*</span></label>
                        <select name="lokasi_mpp" x-model="form.lokasi_mpp" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs">
                            <option value="">-- Pilih Lokasi MPP --</option>
                            @foreach(\App\Models\JadwalLayananPublik::LOKASI_MPP as $lok)
                                <option value="{{ $lok }}">{{ $lok }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Tanggal Penugasan <span class="text-red-500">*</span></label>
                        <input type="date" name="tanggal" x-model="form.tanggal" @change="syncPeriodeOptions(true)" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs outline-none focus:border-[#004282]">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Periode <span class="text-red-500">*</span></label>
                        <select name="periode_label" x-model="form.periode_label" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#004282]">
                            <option value="">-- Pilih Periode --</option>
                            <template x-for="opt in periodeChoices" :key="opt">
                                <option :value="opt" x-text="opt" :selected="form.periode_label === opt"></option>
                            </template>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Shift / Jam Layanan</label>
                    <select name="shift_label" x-model="form.shift_label" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs outline-none focus:border-[#004282]">
                        <option value="08:00–16:00 WIB">08:00–16:00 WIB (Penuh)</option>
                        <option value="08:00–12:00 WIB">08:00–12:00 WIB (Pagi)</option>
                        <option value="13:00–16:00 WIB">13:00–16:00 WIB (Siang)</option>
                        <option value="07:30–16:00 WIB">07:30–16:00 WIB (Senin–Kamis)</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <p class="mb-1.5 text-xs font-semibold text-slate-700">Petugas Utama (bisa &gt; 1) <span class="text-red-500">*</span></p>
                        <div class="max-h-48 space-y-1 overflow-y-auto rounded-xl border border-slate-200 p-2.5">
                            @foreach($pegawaiOptions as $pg)
                                <label class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-xs hover:bg-slate-50">
                                    <input type="checkbox" name="petugas_utama_ids[]" value="{{ $pg->id }}" x-model="form.utama_ids"
                                           class="h-4 w-4 rounded border-slate-300 text-[#004282]">
                                    <span class="min-w-0">
                                        <span class="block truncate font-semibold text-slate-800">{{ $pg->name }}</span>
                                        <span class="block truncate text-[10.5px] text-slate-400">{{ $pg->nip }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <p class="mb-1.5 text-xs font-semibold text-slate-700">Petugas Cadangan / Pengganti</p>
                        <div class="max-h-48 space-y-1 overflow-y-auto rounded-xl border border-slate-200 p-2.5">
                            @foreach($pegawaiOptions as $pg)
                                <label class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-xs hover:bg-slate-50">
                                    <input type="checkbox" name="petugas_cadangan_ids[]" value="{{ $pg->id }}" x-model="form.cadangan_ids"
                                           class="h-4 w-4 rounded border-slate-300 text-[#08A956]">
                                    <span class="min-w-0">
                                        <span class="block truncate font-semibold text-slate-800">{{ $pg->name }}</span>
                                        <span class="block truncate text-[10.5px] text-slate-400">{{ $pg->nip }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Keterangan Jadwal (Opsional)</label>
                    <textarea name="keterangan" rows="2" x-model="form.keterangan" placeholder="Contoh: Piket loket informasi & pengaduan masyarakat"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"></textarea>
                </div>

                <label class="flex cursor-pointer items-center gap-2 text-xs font-medium text-slate-700">
                    <input type="checkbox" name="sync_to_kalender" value="1" x-model="form.sync_to_kalender"
                           class="h-4 w-4 rounded border-slate-300 text-[#004282]">
                    <span>Sinkronkan otomatis ke Kalender Internal SIKOM (cek bentrok dinas luar)</span>
                </label>

                <div class="flex justify-end gap-2.5 border-t border-slate-100 pt-4">
                    <button type="button" @click="formOpen = false" class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#004282] px-5 py-2 text-xs font-semibold text-white hover:bg-[#003163]">Simpan Jadwal</button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL GANTI PETUGAS --}}
    <div x-show="replaceItem" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div @click="replaceItem = null" class="fixed inset-0 bg-slate-900/45 backdrop-blur-[1px]"></div>
        <div class="relative z-10 max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Ganti Petugas</h2>
                    <p class="text-[11px] text-slate-500" x-text="(replaceItem?.lokasi_ringkas ?? '') + ' — ' + (replaceItem?.tanggal_display ?? '')"></p>
                </div>
                <button type="button" @click="replaceItem = null" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>
            <form :action="replaceItem?.replace_url" method="POST" class="p-6 space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <p class="mb-1.5 text-xs font-semibold text-slate-700">Petugas Utama Baru <span class="text-red-500">*</span></p>
                        <div class="max-h-44 space-y-1 overflow-y-auto rounded-xl border border-slate-200 p-2">
                            @foreach($pegawaiOptions as $pg)
                                <label class="flex cursor-pointer items-center gap-2 rounded px-2 py-1 text-xs hover:bg-slate-50">
                                    <input type="checkbox" name="petugas_utama_ids[]" value="{{ $pg->id }}" x-model="replaceUtama"
                                           class="h-4 w-4 rounded border-slate-300 text-[#004282]">
                                    <span class="truncate">{{ $pg->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <p class="mb-1.5 text-xs font-semibold text-slate-700">Petugas Cadangan Baru</p>
                        <div class="max-h-44 space-y-1 overflow-y-auto rounded-xl border border-slate-200 p-2">
                            @foreach($pegawaiOptions as $pg)
                                <label class="flex cursor-pointer items-center gap-2 rounded px-2 py-1 text-xs hover:bg-slate-50">
                                    <input type="checkbox" name="petugas_cadangan_ids[]" value="{{ $pg->id }}" x-model="replaceCadangan"
                                           class="h-4 w-4 rounded border-slate-300 text-[#08A956]">
                                    <span class="truncate">{{ $pg->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Alasan Pergantian <span class="text-red-500">*</span></label>
                    <textarea name="alasan_pergantian" rows="2" required placeholder="Contoh: Petugas utama mendapat penugasan dinas luar mendadak..."
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"></textarea>
                </div>
                <div class="flex justify-end gap-2.5 border-t border-slate-100 pt-4">
                    <button type="button" @click="replaceItem = null" class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#08A956] px-5 py-2 text-xs font-semibold text-white hover:bg-[#067A4D]">Simpan Pergantian</button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL DETAIL JADWAL --}}
    <div x-show="detailItem" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div @click="detailItem = null" class="fixed inset-0 bg-slate-900/45 backdrop-blur-[1px]"></div>
        <div class="relative z-10 max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Detail Jadwal Petugas</h2>
                    <p class="text-[11px] text-slate-500" x-text="detailItem?.lokasi_ringkas"></p>
                </div>
                <button type="button" @click="detailItem = null" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>
            <div class="p-6 space-y-4 text-xs">
                <div class="grid grid-cols-2 gap-3 rounded-xl bg-[#F5F7FA] p-4">
                    <div><p class="text-[10.5px] font-semibold uppercase text-slate-400">Tanggal</p><p class="mt-0.5 font-bold text-slate-900" x-text="detailItem?.tanggal_display"></p></div>
                    <div><p class="text-[10.5px] font-semibold uppercase text-slate-400">Periode &amp; Shift</p><p class="mt-0.5 font-bold text-slate-900" x-text="(detailItem?.periode_label ?? '') + ' | ' + (detailItem?.shift_label ?? '')"></p></div>
                    <div><p class="text-[10.5px] font-semibold uppercase text-slate-400">Petugas Utama</p><p class="mt-0.5 font-bold text-[#004282]" x-text="(detailItem?.utama_names || []).join(', ') || '-'"></p></div>
                    <div><p class="text-[10.5px] font-semibold uppercase text-slate-400">Petugas Cadangan</p><p class="mt-0.5 font-bold text-[#067A4D]" x-text="(detailItem?.cadangan_names || []).join(', ') || '-'"></p></div>
                </div>
                <div class="rounded-lg border border-slate-200 p-3">
                    <p class="font-bold text-slate-700">Status Sinkronisasi Kalender SIKOM</p>
                    <p class="mt-0.5 text-slate-600" x-text="detailItem?.sync_message"></p>
                </div>
                <div>
                    <p class="font-bold text-slate-800">Riwayat Jadwal Terakhir</p>
                    <div class="mt-2 space-y-2">
                        <template x-for="(rw, i) in (detailItem?.riwayat || [])" :key="i">
                            <div class="rounded-lg border border-slate-100 bg-slate-50 px-3 py-2">
                                <div class="flex justify-between">
                                    <span class="font-bold text-[#004282]" x-text="rw.aksi"></span>
                                    <span class="text-[10.5px] text-slate-400" x-text="rw.at"></span>
                                </div>
                                <p class="mt-0.5 text-slate-600" x-text="rw.catatan"></p>
                                <p class="text-[10.5px] text-slate-400" x-text="'Oleh: ' + rw.by"></p>
                            </div>
                        </template>
                    </div>
                </div>
                <div class="flex justify-end border-t border-slate-100 pt-3">
                    <button type="button" @click="detailItem = null" class="rounded-lg bg-[#004282] px-4 py-2 text-xs font-semibold text-white">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let layananCalendar = null;
function layananManager(cfg) {
    return {
        tab: cfg.tab || 'daftar',
        events: cfg.events || [],
        formOpen: false,
        formMode: 'create',
        formAction: '{{ route('admin.layanan.store', $meta['slug']) }}',
        form: {
            lokasi_mpp: '',
            tanggal: '{{ now()->toDateString() }}',
            periode_label: '',
            shift_label: '08:00–16:00 WIB',
            keterangan: '',
            sync_to_kalender: true,
            utama_ids: [],
            cadangan_ids: [],
        },
        periodeChoices: [],
        buildPeriodeChoices(dateStr, extraValue = '') {
            const bulanShort = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            const d = dateStr ? new Date(dateStr + 'T00:00:00') : new Date();
            const year = isNaN(d.getTime()) ? new Date().getFullYear() : d.getFullYear();
            const monthIdx = isNaN(d.getTime()) ? new Date().getMonth() : d.getMonth();
            const monthName = bulanShort[monthIdx];
            const lastDay = new Date(year, monthIdx + 1, 0).getDate();

            const list = [
                `Minggu 1 (1–7 ${monthName} ${year})`,
                `Minggu 2 (8–14 ${monthName} ${year})`,
                `Minggu 3 (15–21 ${monthName} ${year})`,
                `Minggu 4 (22–28 ${monthName} ${year})`,
            ];
            if (lastDay > 28) {
                list.push(`Minggu 5 (29–${lastDay} ${monthName} ${year})`);
            }
            list.push(`Harian / Insidental (${monthName} ${year})`);
            if (extraValue && !list.includes(extraValue)) {
                list.unshift(extraValue);
            }
            return list;
        },
        syncPeriodeOptions(autoSelectFromDate = false) {
            const d = this.form.tanggal ? new Date(this.form.tanggal + 'T00:00:00') : new Date();
            this.periodeChoices = this.buildPeriodeChoices(this.form.tanggal, autoSelectFromDate ? '' : this.form.periode_label);
            if (autoSelectFromDate || !this.form.periode_label || !this.periodeChoices.includes(this.form.periode_label)) {
                const day = isNaN(d.getTime()) ? 1 : d.getDate();
                const weekIdx = Math.min(4, Math.floor((day - 1) / 7));
                this.form.periode_label = this.periodeChoices[weekIdx] || this.periodeChoices[0];
            }
        },
        detailItem: null,
        replaceItem: null,
        replaceUtama: [],
        replaceCadangan: [],
        switchTab(t) {
            this.tab = t;
            if (t === 'bulanan') {
                this.$nextTick(() => this.initCalendar());
            }
        },
        initCalendar() {
            const el = document.getElementById('layanan-calendar');
            if (!el || !window.FullCalendarLib || layananCalendar) return;
            layananCalendar = new window.FullCalendarLib.Calendar(el, {
                plugins: [window.FullCalendarLib.dayGridPlugin, window.FullCalendarLib.interactionPlugin],
                initialView: 'dayGridMonth',
                locale: 'id',
                headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth' },
                buttonText: { today: 'Hari Ini' },
                events: this.events,
                height: 'auto',
            });
            layananCalendar.render();
        },
        openCreate() {
            this.formMode = 'create';
            this.formAction = '{{ route('admin.layanan.store', $meta['slug']) }}';
            this.form = {
                lokasi_mpp: '',
                tanggal: '{{ now()->toDateString() }}',
                periode_label: '',
                shift_label: '08:00–16:00 WIB',
                keterangan: '',
                sync_to_kalender: true,
                utama_ids: [],
                cadangan_ids: [],
            };
            this.syncPeriodeOptions(true);
            this.formOpen = true;
            this.$nextTick(() => window.lucideRefresh && window.lucideRefresh());
        },
        openEdit(item) {
            this.formMode = 'edit';
            this.formAction = item.update_url;
            this.form = {
                lokasi_mpp: item.lokasi_mpp || '',
                tanggal: item.tanggal,
                periode_label: item.periode_label || '',
                shift_label: item.shift_label || '08:00–16:00 WIB',
                keterangan: item.keterangan || '',
                sync_to_kalender: !!item.sync_to_kalender,
                utama_ids: (item.utama_ids || []).map(String),
                cadangan_ids: (item.cadangan_ids || []).map(String),
            };
            this.syncPeriodeOptions(false);
            this.formOpen = true;
            this.$nextTick(() => window.lucideRefresh && window.lucideRefresh());
        },
        openReplace(item) {
            this.replaceItem = item;
            this.replaceUtama = (item.utama_ids || []).map(String);
            this.replaceCadangan = (item.cadangan_ids || []).map(String);
            this.$nextTick(() => window.lucideRefresh && window.lucideRefresh());
        },
        init() {
            this.syncPeriodeOptions(true);
            if (this.tab === 'bulanan') {
                this.$nextTick(() => this.initCalendar());
            }
        }
    };
}
</script>
@endpush
