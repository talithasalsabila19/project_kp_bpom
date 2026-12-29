<?php

namespace App\Http\Controllers;

use App\Models\JadwalLayananPublik;
use App\Models\JadwalLayananRiwayat;
use App\Models\User;
use App\Services\AuditService;
use App\Services\LayananSyncService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminJadwalLayananController extends Controller
{
    public function index(Request $request, string $jenis, LayananSyncService $syncService): View
    {
        $jenisLayanan = $this->normalizeJenis($jenis);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'periode' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', Rule::in(array_keys(JadwalLayananPublik::STATUS_LABELS))],
            'lokasi_mpp' => ['nullable', Rule::in(JadwalLayananPublik::LOKASI_MPP)],
            'tab' => ['nullable', Rule::in(['daftar', 'mingguan', 'bulanan', 'riwayat'])],
        ]);

        $activeTab = $filters['tab'] ?? 'daftar';

        $baseQuery = JadwalLayananPublik::query()
            ->where('jenis_layanan', $jenisLayanan);

        $totalAktif = (clone $baseQuery)->whereNotIn('status', ['dibatalkan'])->count();
        $totalSynced = (clone $baseQuery)->whereNotIn('status', ['dibatalkan'])->where('sync_status', 'tersinkron')->count();
        $totalPergantian = JadwalLayananRiwayat::query()
            ->where('jenis_layanan', $jenisLayanan)
            ->where('aksi', 'ganti_petugas')
            ->count();

        $lokasiCounts = [];
        if ($jenisLayanan === 'mpp') {
            foreach (JadwalLayananPublik::LOKASI_MPP as $lok) {
                $lokasiCounts[$lok] = (clone $baseQuery)
                    ->where('lokasi_mpp', $lok)
                    ->whereNotIn('status', ['dibatalkan'])
                    ->count();
            }
        }

        $query = JadwalLayananPublik::query()
            ->with(['petugasUtama:id,name,nip,jabatan', 'petugasCadangan:id,name,nip,jabatan', 'riwayat.changer:id,name'])
            ->where('jenis_layanan', $jenisLayanan);

        if (! empty($filters['q'])) {
            $like = '%' . mb_strtolower(trim($filters['q'])) . '%';
            $query->where(function (Builder $q) use ($like): void {
                $q->whereRaw("LOWER(COALESCE(keterangan, '')) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(COALESCE(lokasi_mpp, '')) LIKE ?", [$like])
                    ->orWhereHas('petugasUtama', fn (Builder $u) => $u->whereRaw('LOWER(name) LIKE ?', [$like]))
                    ->orWhereHas('petugasCadangan', fn (Builder $u) => $u->whereRaw('LOWER(name) LIKE ?', [$like]));
            });
        }

        if (! empty($filters['periode'])) {
            $query->where('periode_label', $filters['periode']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if ($jenisLayanan === 'mpp' && ! empty($filters['lokasi_mpp'])) {
            $query->where('lokasi_mpp', $filters['lokasi_mpp']);
        }

        $schedules = $query->orderBy('tanggal')->orderBy('id')->get();

        $periodeOptions = (clone $baseQuery)
            ->whereNotNull('periode_label')
            ->distinct()
            ->orderBy('periode_label')
            ->pluck('periode_label');

        $riwayat = JadwalLayananRiwayat::query()
            ->with(['changer:id,name', 'jadwal'])
            ->where('jenis_layanan', $jenisLayanan)
            ->latest('created_at')
            ->paginate(15, ['*'], 'riwayat_page')
            ->withQueryString();

        $pegawaiOptions = User::query()
            ->where('is_active', true)
            ->whereHas('role', fn (Builder $q) => $q->whereIn('name', ['staff', 'ketua_tim', 'admin_keuangan']))
            ->orderBy('name')
            ->get(['id', 'name', 'nip', 'jabatan']);

        // Events untuk tampilan kalender bulanan (FullCalendar)
        $calendarEvents = $schedules->map(function (JadwalLayananPublik $s): array {
            $utama = $s->petugasUtama->pluck('name')->implode(', ');

            return [
                'id' => $s->id,
                'title' => ($s->jenis_layanan === 'mpp' ? "[{$s->lokasi_mpp}] " : '') . ($utama ?: 'Belum ada petugas'),
                'start' => $s->tanggal->toDateString(),
                'backgroundColor' => $s->status === 'diganti_petugas' ? '#D97706' : ($s->status === 'dibatalkan' ? '#DC2626' : '#004282'),
                'borderColor' => 'transparent',
                'extendedProps' => [
                    'lokasi' => $s->lokasi_ringkas,
                    'shift' => $s->shift_label,
                    'utama' => $utama,
                    'cadangan' => $s->petugasCadangan->pluck('name')->implode(', ') ?: '-',
                    'status' => $s->status_label,
                    'keterangan' => $s->keterangan ?: '-',
                ],
            ];
        })->values();

        // Grouping untuk tampilan mingguan
        $weeklyGroups = $schedules->groupBy(fn (JadwalLayananPublik $s) => $s->periode_label ?: 'Minggu ke-' . $s->tanggal->weekOfMonth . ' (' . $s->tanggal->translatedFormat('F Y') . ')');

        $meta = $this->serviceMeta($jenisLayanan);

        return view('admin.layanan.index', compact(
            'jenisLayanan',
            'meta',
            'activeTab',
            'filters',
            'schedules',
            'weeklyGroups',
            'calendarEvents',
            'riwayat',
            'pegawaiOptions',
            'periodeOptions',
            'totalAktif',
            'totalSynced',
            'totalPergantian',
            'lokasiCounts',
        ));
    }

    public function store(Request $request, string $jenis, LayananSyncService $syncService): RedirectResponse
    {
        $jenisLayanan = $this->normalizeJenis($jenis);

        $validated = $request->validate([
            'lokasi_mpp' => [$jenisLayanan === 'mpp' ? 'required' : 'nullable', Rule::in(JadwalLayananPublik::LOKASI_MPP)],
            'tanggal' => ['required', 'date'],
            'periode_label' => ['required', 'string', 'max:80'],
            'shift_label' => ['nullable', 'string', 'max:60'],
            'petugas_utama_ids' => ['required', 'array', 'min:1'],
            'petugas_utama_ids.*' => ['integer', 'exists:users,id'],
            'petugas_cadangan_ids' => ['nullable', 'array'],
            'petugas_cadangan_ids.*' => ['integer', 'exists:users,id'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'sync_to_kalender' => ['nullable', 'boolean'],
        ], [
            'lokasi_mpp.required' => 'Lokasi Mal Pelayanan Publik wajib dipilih.',
            'tanggal.required' => 'Tanggal penugasan wajib diisi.',
            'petugas_utama_ids.required' => 'Pilih minimal 1 petugas utama.',
        ]);

        $utamaIds = array_values(array_unique(array_map('intval', $validated['petugas_utama_ids'])));
        $cadanganIds = array_values(array_unique(array_map('intval', $validated['petugas_cadangan_ids'] ?? [])));

        if (! empty(array_intersect($utamaIds, $cadanganIds))) {
            throw ValidationException::withMessages([
                'petugas_cadangan_ids' => 'Petugas utama dan petugas cadangan tidak boleh orang yang sama.',
            ]);
        }

        $conflicts = $syncService->detectConflicts($utamaIds, $validated['tanggal']);
        if (! empty($conflicts)) {
            throw ValidationException::withMessages([
                'petugas_utama_ids' => 'Terdeteksi bentrok jadwal: ' . implode(' ', $conflicts),
            ]);
        }

        $jadwal = DB::transaction(function () use ($jenisLayanan, $validated, $utamaIds, $cadanganIds, $request, $syncService): JadwalLayananPublik {
            $created = JadwalLayananPublik::query()->create([
                'jenis_layanan' => $jenisLayanan,
                'lokasi_mpp' => $jenisLayanan === 'mpp' ? $validated['lokasi_mpp'] : null,
                'tanggal' => $validated['tanggal'],
                'periode_label' => $validated['periode_label'],
                'shift_label' => $validated['shift_label'] ?: '08:00–16:00 WIB',
                'keterangan' => $validated['keterangan'] ?? null,
                'status' => 'terjadwal',
                'sync_to_kalender' => $request->boolean('sync_to_kalender', true),
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);

            $this->syncOfficers($created, $utamaIds, $cadanganIds);
            $syncService->syncToKalender($created);

            $snapshot = $this->snapshot($created);
            JadwalLayananRiwayat::query()->create([
                'jadwal_layanan_id' => $created->id,
                'jenis_layanan' => $jenisLayanan,
                'aksi' => 'dibuat',
                'data_lama' => null,
                'data_baru' => $snapshot,
                'catatan' => 'Jadwal baru dibuat oleh Admin Sistem.',
                'changed_by' => auth()->id(),
                'created_at' => now(),
            ]);

            AuditService::log(
                'tambah_jadwal_layanan',
                'jadwal_layanan_publik',
                $created->id,
                null,
                $snapshot,
                "Menambahkan jadwal {$created->jenis_label} ({$created->lokasi_ringkas}) tanggal {$created->tanggal->format('d/m/Y')}"
            );

            return $created;
        });

        return redirect()->route('admin.layanan.index', $this->routeSlug($jenisLayanan))
            ->with('success', "Jadwal {$jadwal->jenis_label} tanggal {$jadwal->tanggal->format('d/m/Y')} berhasil disimpan.");
    }

    public function update(Request $request, string $jenis, JadwalLayananPublik $jadwal, LayananSyncService $syncService): RedirectResponse
    {
        $jenisLayanan = $this->normalizeJenis($jenis);
        abort_unless($jadwal->jenis_layanan === $jenisLayanan, 404);

        $validated = $request->validate([
            'lokasi_mpp' => [$jenisLayanan === 'mpp' ? 'required' : 'nullable', Rule::in(JadwalLayananPublik::LOKASI_MPP)],
            'tanggal' => ['required', 'date'],
            'periode_label' => ['required', 'string', 'max:80'],
            'shift_label' => ['nullable', 'string', 'max:60'],
            'petugas_utama_ids' => ['required', 'array', 'min:1'],
            'petugas_utama_ids.*' => ['integer', 'exists:users,id'],
            'petugas_cadangan_ids' => ['nullable', 'array'],
            'petugas_cadangan_ids.*' => ['integer', 'exists:users,id'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', Rule::in(array_keys(JadwalLayananPublik::STATUS_LABELS))],
            'sync_to_kalender' => ['nullable', 'boolean'],
        ]);

        $utamaIds = array_values(array_unique(array_map('intval', $validated['petugas_utama_ids'])));
        $cadanganIds = array_values(array_unique(array_map('intval', $validated['petugas_cadangan_ids'] ?? [])));

        if (! empty(array_intersect($utamaIds, $cadanganIds))) {
            throw ValidationException::withMessages([
                'petugas_cadangan_ids' => 'Petugas utama dan petugas cadangan tidak boleh orang yang sama.',
            ]);
        }

        $conflicts = $syncService->detectConflicts($utamaIds, $validated['tanggal'], $jadwal->id);
        if (! empty($conflicts)) {
            throw ValidationException::withMessages([
                'petugas_utama_ids' => 'Terdeteksi bentrok jadwal: ' . implode(' ', $conflicts),
            ]);
        }

        DB::transaction(function () use ($jadwal, $jenisLayanan, $validated, $utamaIds, $cadanganIds, $request, $syncService): void {
            $oldSnapshot = $this->snapshot($jadwal);

            $jadwal->update([
                'lokasi_mpp' => $jenisLayanan === 'mpp' ? $validated['lokasi_mpp'] : null,
                'tanggal' => $validated['tanggal'],
                'periode_label' => $validated['periode_label'],
                'shift_label' => $validated['shift_label'] ?: $jadwal->shift_label,
                'keterangan' => $validated['keterangan'] ?? null,
                'status' => $validated['status'] ?? $jadwal->status,
                'sync_to_kalender' => $request->boolean('sync_to_kalender'),
                'updated_by' => auth()->id(),
            ]);

            $this->syncOfficers($jadwal, $utamaIds, $cadanganIds);
            $syncService->syncToKalender($jadwal);

            $newSnapshot = $this->snapshot($jadwal);
            JadwalLayananRiwayat::query()->create([
                'jadwal_layanan_id' => $jadwal->id,
                'jenis_layanan' => $jenisLayanan,
                'aksi' => 'diubah',
                'data_lama' => $oldSnapshot,
                'data_baru' => $newSnapshot,
                'catatan' => 'Jadwal diperbarui oleh Admin Sistem.',
                'changed_by' => auth()->id(),
                'created_at' => now(),
            ]);

            AuditService::log(
                'edit_jadwal_layanan',
                'jadwal_layanan_publik',
                $jadwal->id,
                $oldSnapshot,
                $newSnapshot,
                "Memperbarui jadwal {$jadwal->jenis_label} tanggal {$jadwal->tanggal->format('d/m/Y')}"
            );
        });

        return redirect()->route('admin.layanan.index', $this->routeSlug($jenisLayanan))
            ->with('success', 'Perubahan jadwal berhasil disimpan.');
    }

    public function replaceOfficers(Request $request, string $jenis, JadwalLayananPublik $jadwal, LayananSyncService $syncService): RedirectResponse
    {
        $jenisLayanan = $this->normalizeJenis($jenis);
        abort_unless($jadwal->jenis_layanan === $jenisLayanan, 404);

        $validated = $request->validate([
            'petugas_utama_ids' => ['required', 'array', 'min:1'],
            'petugas_utama_ids.*' => ['integer', 'exists:users,id'],
            'petugas_cadangan_ids' => ['nullable', 'array'],
            'petugas_cadangan_ids.*' => ['integer', 'exists:users,id'],
            'alasan_pergantian' => ['required', 'string', 'max:500'],
        ], [
            'alasan_pergantian.required' => 'Alasan pergantian petugas wajib dicatat untuk riwayat.',
        ]);

        $utamaIds = array_values(array_unique(array_map('intval', $validated['petugas_utama_ids'])));
        $cadanganIds = array_values(array_unique(array_map('intval', $validated['petugas_cadangan_ids'] ?? [])));

        if (! empty(array_intersect($utamaIds, $cadanganIds))) {
            throw ValidationException::withMessages([
                'petugas_cadangan_ids' => 'Petugas utama dan cadangan tidak boleh orang yang sama.',
            ]);
        }

        $conflicts = $syncService->detectConflicts($utamaIds, $jadwal->tanggal->toDateString(), $jadwal->id);
        if (! empty($conflicts)) {
            throw ValidationException::withMessages([
                'petugas_utama_ids' => 'Terdeteksi bentrok jadwal: ' . implode(' ', $conflicts),
            ]);
        }

        DB::transaction(function () use ($jadwal, $jenisLayanan, $utamaIds, $cadanganIds, $validated, $syncService): void {
            $oldSnapshot = $this->snapshot($jadwal);

            $this->syncOfficers($jadwal, $utamaIds, $cadanganIds);
            $jadwal->update([
                'status' => 'diganti_petugas',
                'updated_by' => auth()->id(),
            ]);
            $syncService->syncToKalender($jadwal);

            $newSnapshot = $this->snapshot($jadwal);
            JadwalLayananRiwayat::query()->create([
                'jadwal_layanan_id' => $jadwal->id,
                'jenis_layanan' => $jenisLayanan,
                'aksi' => 'ganti_petugas',
                'data_lama' => $oldSnapshot,
                'data_baru' => $newSnapshot,
                'catatan' => $validated['alasan_pergantian'],
                'changed_by' => auth()->id(),
                'created_at' => now(),
            ]);

            AuditService::log(
                'ganti_petugas_layanan',
                'jadwal_layanan_publik',
                $jadwal->id,
                $oldSnapshot,
                $newSnapshot,
                "Pergantian petugas {$jadwal->jenis_label}: {$validated['alasan_pergantian']}"
            );
        });

        return redirect()->route('admin.layanan.index', $this->routeSlug($jenisLayanan))
            ->with('success', 'Pergantian petugas berhasil disimpan dan tercatat pada riwayat.');
    }

    public function destroy(string $jenis, JadwalLayananPublik $jadwal, LayananSyncService $syncService): RedirectResponse
    {
        $jenisLayanan = $this->normalizeJenis($jenis);
        abort_unless($jadwal->jenis_layanan === $jenisLayanan, 404);

        DB::transaction(function () use ($jadwal, $jenisLayanan, $syncService): void {
            $oldSnapshot = $this->snapshot($jadwal);
            $syncService->removeFromKalender($jadwal);

            JadwalLayananRiwayat::query()->create([
                'jadwal_layanan_id' => $jadwal->id,
                'jenis_layanan' => $jenisLayanan,
                'aksi' => 'dihapus',
                'data_lama' => $oldSnapshot,
                'data_baru' => null,
                'catatan' => 'Jadwal dihapus (soft delete; riwayat tetap tersimpan).',
                'changed_by' => auth()->id(),
                'created_at' => now(),
            ]);

            $jadwal->delete();

            AuditService::log(
                'hapus_jadwal_layanan',
                'jadwal_layanan_publik',
                $jadwal->id,
                $oldSnapshot,
                null,
                "Menghapus jadwal {$jadwal->jenis_label} tanggal {$jadwal->tanggal->format('d/m/Y')}"
            );
        });

        return redirect()->route('admin.layanan.index', $this->routeSlug($jenisLayanan))
            ->with('success', 'Jadwal berhasil dihapus. Riwayat perubahan tetap tersimpan.');
    }

    /**
     * @param  array<int>  $utamaIds
     * @param  array<int>  $cadanganIds
     */
    private function syncOfficers(JadwalLayananPublik $jadwal, array $utamaIds, array $cadanganIds): void
    {
        $jadwal->petugasLinks()->delete();

        foreach ($utamaIds as $uid) {
            $jadwal->petugasLinks()->create([
                'user_id' => $uid,
                'peran_petugas' => 'utama',
                'is_aktif' => true,
            ]);
        }

        foreach ($cadanganIds as $uid) {
            $jadwal->petugasLinks()->create([
                'user_id' => $uid,
                'peran_petugas' => 'cadangan',
                'is_aktif' => true,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(JadwalLayananPublik $jadwal): array
    {
        $jadwal->load(['petugasUtama:id,name', 'petugasCadangan:id,name']);

        return [
            'tanggal' => $jadwal->tanggal->toDateString(),
            'lokasi' => $jadwal->lokasi_ringkas,
            'periode' => $jadwal->periode_label,
            'shift' => $jadwal->shift_label,
            'status' => $jadwal->status,
            'petugas_utama' => $jadwal->petugasUtama->pluck('name')->values()->all(),
            'petugas_cadangan' => $jadwal->petugasCadangan->pluck('name')->values()->all(),
            'keterangan' => $jadwal->keterangan,
        ];
    }

    private function normalizeJenis(string $slug): string
    {
        return match ($slug) {
            'tatap-muka', 'tatap_muka' => 'tatap_muka',
            'cmb' => 'cmb',
            'mpp' => 'mpp',
            default => abort(404),
        };
    }

    private function routeSlug(string $jenis): string
    {
        return str_replace('_', '-', $jenis);
    }

    /**
     * @return array<string, string>
     */
    private function serviceMeta(string $jenis): array
    {
        return match ($jenis) {
            'tatap_muka' => [
                'slug' => 'tatap-muka',
                'title' => 'Petugas Layanan Tatap Muka',
                'breadcrumb' => 'Petugas Layanan Tatap Muka',
                'desc' => 'Atur jadwal petugas layanan langsung kepada masyarakat di BBPOM Bandar Lampung. Petugas dipilih dari Master Pegawai dan tersinkron ke kalender internal SIKOM.',
                'add_label' => 'Tambah Jadwal',
                'card_label' => 'JADWAL TATAP MUKA AKTIF',
                'riwayat_label' => 'Pergantian petugas tercatat',
            ],
            'cmb' => [
                'slug' => 'cmb',
                'title' => 'Petugas Layanan CMB',
                'breadcrumb' => 'Petugas Layanan CMB',
                'desc' => 'Kelola jadwal petugas yang menangani layanan CMB (Contoh Masalah / Pengujian & Informasi Publik). Pilihan petugas diambil langsung dari Master Pegawai.',
                'add_label' => 'Tambah Jadwal CMB',
                'card_label' => 'JADWAL CMB AKTIF',
                'riwayat_label' => 'Pergantian petugas CMB tercatat',
            ],
            'mpp' => [
                'slug' => 'mpp',
                'title' => 'Petugas Layanan MPP',
                'breadcrumb' => 'Petugas Layanan MPP',
                'desc' => 'Kelola jadwal petugas Infokom pada 4 lokasi Mal Pelayanan Publik (MPP Bandar Lampung, MPP Metro, MPP Lampung Selatan, dan MPP Lampung Tengah).',
                'add_label' => 'Tambah Jadwal MPP',
                'card_label' => 'JADWAL MPP AKTIF',
                'riwayat_label' => 'Pergantian petugas MPP tercatat',
            ],
            default => abort(404),
        };
    }
}
