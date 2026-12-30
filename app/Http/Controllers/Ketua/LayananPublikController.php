<?php

namespace App\Http\Controllers\Ketua;

use App\Http\Controllers\Controller;
use App\Models\JadwalLayananPublik;
use App\Models\JadwalLayananRiwayat;
use App\Models\User;
use App\Services\AuditService;
use App\Services\LayananSyncService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LayananPublikController extends Controller
{
    public function index(Request $request, string $jenis, LayananSyncService $syncService): View
    {
        $jenisLayanan = $this->normalizeJenis($jenis);

        $filters = $request->validate([
            'periode' => ['nullable', 'string', 'max:80'],
            'lokasi_mpp' => ['nullable', Rule::in(JadwalLayananPublik::LOKASI_MPP)],
        ]);

        $baseQuery = JadwalLayananPublik::query()->where('jenis_layanan', $jenisLayanan);

        $query = JadwalLayananPublik::query()
            ->with(['petugasUtama:id,name,nip,jabatan', 'petugasCadangan:id,name,nip,jabatan'])
            ->where('jenis_layanan', $jenisLayanan);

        if (! empty($filters['periode'])) {
            $query->where('periode_label', $filters['periode']);
        }
        if ($jenisLayanan === 'mpp' && ! empty($filters['lokasi_mpp'])) {
            $query->where('lokasi_mpp', $filters['lokasi_mpp']);
        }

        $schedules = $query->orderBy('tanggal')->orderBy('id')->get();

        // Deteksi bentrok aktif pada jadwal yang tampil
        $conflictsBySchedule = [];
        $allConflictAlerts = [];
        foreach ($schedules as $sch) {
            if ($sch->status === 'dibatalkan') {
                continue;
            }
            $utamaIds = $sch->petugasUtama->pluck('id')->all();
            $msgs = $syncService->detectConflicts($utamaIds, $sch->tanggal->toDateString(), $sch->id);
            if (! empty($msgs)) {
                $conflictsBySchedule[$sch->id] = $msgs;
                foreach ($msgs as $m) {
                    $allConflictAlerts[] = [
                        'jadwal_id' => $sch->id,
                        'message' => $m,
                        'cadangan' => $sch->petugasCadangan->first(),
                    ];
                }
            }
        }

        $periodeOptions = (clone $baseQuery)
            ->whereNotNull('periode_label')
            ->distinct()
            ->orderBy('periode_label')
            ->pluck('periode_label');

        $riwayat = JadwalLayananRiwayat::query()
            ->with(['changer:id,name', 'jadwal'])
            ->where('jenis_layanan', $jenisLayanan)
            ->latest('created_at')
            ->take(10)
            ->get();

        $pegawaiOptions = User::query()
            ->where('is_active', true)
            ->whereHas('role', fn (Builder $q) => $q->whereIn('name', ['staff', 'ketua_tim']))
            ->orderBy('name')
            ->get(['id', 'name', 'nip', 'jabatan']);

        if ($jenisLayanan === 'mpp') {
            $mppDetails = [
                'MPP Kota Bandar Lampung' => ['frekuensi' => '2 kali dalam seminggu', 'hari' => 'Setiap hari Rabu & Kamis', 'jam' => '09.00–15.00 WIB', 'alamat' => 'Jl. Dr. Susilo, No. 02, Kel. Sumur Batu, Kec. Teluk Betung Utara, Kota Bandar Lampung'],
                'MPP Kota Metro' => ['frekuensi' => '2 kali dalam sebulan', 'hari' => 'Setiap hari Rabu', 'jam' => '09.00–15.00 WIB', 'alamat' => 'Jl. AH Nasution No. 7, Imopuro, Kec. Metro Pusat, Kota Metro, Lampung 34124'],
                'MPP Kab. Lampung Selatan' => ['frekuensi' => '2 kali dalam sebulan', 'hari' => 'Setiap hari Kamis', 'jam' => '08.00–15.00 WIB', 'alamat' => 'Jl. Lintas Sumatra, Simpang Fajar, Kedaton, Kec. Kalianda, Kabupaten Lampung Selatan'],
                'MPP Kab. Lampung Tengah' => ['frekuensi' => '1 kali dalam sebulan', 'hari' => 'Setiap hari Selasa', 'jam' => '09.00–15.00 WIB', 'alamat' => 'Jl. Raya Padang Ratu No. 999, Gn. Sugih, Kec. Gn. Sugih, Kabupaten Lampung Tengah, Lampung'],
            ];

            return view('ketua.layanan.mpp', compact(
                'jenis',
                'jenisLayanan',
                'schedules',
                'conflictsBySchedule',
                'allConflictAlerts',
                'periodeOptions',
                'riwayat',
                'pegawaiOptions',
                'mppDetails',
            ));
        }

        return view('ketua.layanan.index', compact(
            'jenis',
            'jenisLayanan',
            'schedules',
            'conflictsBySchedule',
            'allConflictAlerts',
            'periodeOptions',
            'riwayat',
            'pegawaiOptions',
        ));
    }

    public function create(Request $request, LayananSyncService $syncService): View
    {
        $jenis = $request->get('jenis', 'tatap-muka');
        $jenisLayanan = $this->normalizeJenis($jenis);

        $pegawaiOptions = User::query()
            ->where('is_active', true)
            ->whereHas('role', fn (Builder $q) => $q->whereIn('name', ['staff', 'ketua_tim']))
            ->orderBy('name')
            ->get(['id', 'name', 'nip', 'jabatan']);

        $defaultDate = Carbon::today()->addDay()->toDateString();
        $initialConflicts = [];

        return view('ketua.layanan.create', compact(
            'jenis',
            'jenisLayanan',
            'pegawaiOptions',
            'defaultDate',
            'initialConflicts',
        ));
    }

    public function checkConflict(Request $request, LayananSyncService $syncService): JsonResponse
    {
        $tanggal = $request->get('tanggal');
        $userIds = array_filter([
            $request->integer('petugas_utama_id'),
            $request->integer('petugas_cadangan_id'),
        ]);

        if (! $tanggal || empty($userIds)) {
            return response()->json(['conflicts' => []]);
        }

        return response()->json([
            'conflicts' => $syncService->detectConflicts($userIds, $tanggal),
        ]);
    }

    public function store(Request $request, LayananSyncService $syncService): RedirectResponse
    {
        $jenis = $request->input('jenis', 'tatap-muka');
        $jenisLayanan = $this->normalizeJenis($jenis);

        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'periode_tipe' => ['required', Rule::in(['mingguan', 'bulanan'])],
            'periode_label' => ['nullable', 'string', 'max:80'],
            'lokasi_mpp' => [$jenisLayanan === 'mpp' ? 'required' : 'nullable', Rule::in(JadwalLayananPublik::LOKASI_MPP)],
            'lokasi_detail' => ['nullable', 'string', 'max:255'],
            'petugas_utama_id' => ['required', 'exists:users,id'],
            'petugas_cadangan_id' => ['nullable', 'exists:users,id', 'different:petugas_utama_id'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $utamaId = (int) $validated['petugas_utama_id'];
        $cadanganId = ! empty($validated['petugas_cadangan_id']) ? (int) $validated['petugas_cadangan_id'] : null;

        $conflicts = $syncService->detectConflicts([$utamaId], $validated['tanggal']);
        if (! empty($conflicts)) {
            throw ValidationException::withMessages(['petugas_utama_id' => $conflicts]);
        }

        $tanggalCarbon = Carbon::parse($validated['tanggal']);
        $periodeLabel = ! empty($validated['periode_label'])
            ? trim($validated['periode_label'])
            : ($validated['periode_tipe'] === 'mingguan'
                ? 'Minggu ke-' . $tanggalCarbon->weekOfMonth . ' ' . $tanggalCarbon->translatedFormat('M Y')
                : $tanggalCarbon->translatedFormat('F Y'));

        DB::transaction(function () use ($request, $jenisLayanan, $validated, $utamaId, $cadanganId, $periodeLabel, $syncService): void {
            $jadwal = JadwalLayananPublik::query()->create([
                'jenis_layanan' => $jenisLayanan,
                'lokasi_mpp' => $jenisLayanan === 'mpp' ? $validated['lokasi_mpp'] : null,
                'lokasi_detail' => $validated['lokasi_detail'] ?? null,
                'tanggal' => $validated['tanggal'],
                'jam_mulai' => $validated['jam_mulai'],
                'jam_selesai' => $validated['jam_selesai'],
                'periode_tipe' => $validated['periode_tipe'],
                'periode_label' => $periodeLabel,
                'status' => 'terjadwal',
                'sync_to_kalender' => true,
                'sync_status' => 'belum_sinkron',
                'keterangan' => $validated['keterangan'] ?? null,
                'created_by' => $request->user()->id,
                'updated_by' => $request->user()->id,
            ]);

            $jadwal->petugasLinks()->create(['user_id' => $utamaId, 'peran_petugas' => 'utama']);
            if ($cadanganId) {
                $jadwal->petugasLinks()->create(['user_id' => $cadanganId, 'peran_petugas' => 'cadangan']);
            }

            $syncService->syncToKalender($jadwal);

            $utamaName = User::whereKey($utamaId)->value('name');
            JadwalLayananRiwayat::query()->create([
                'jadwal_layanan_id' => $jadwal->id,
                'jenis_layanan' => $jenisLayanan,
                'aksi' => 'buat_jadwal',
                'petugas_baru' => $utamaName,
                'alasan' => 'Penjadwalan baru oleh Ketua Tim' . (! empty($validated['keterangan']) ? ': ' . $validated['keterangan'] : ''),
                'changed_by' => $request->user()->id,
            ]);

            AuditService::log('ketua_buat_jadwal_layanan', 'jadwal_layanan_publik', $jadwal->id, null, $jadwal->toArray(), "Ketua Tim membuat jadwal {$jadwal->jenis_label}.");
        });

        return redirect()
            ->route('ketua.layanan.index', $jenis)
            ->with('success', 'Jadwal layanan publik berhasil ditambahkan dan disinkronkan ke kalender tim.');
    }

    public function replaceOfficers(Request $request, string $jenis, JadwalLayananPublik $jadwal, LayananSyncService $syncService): RedirectResponse
    {
        $jenisLayanan = $this->normalizeJenis($jenis);

        $validated = $request->validate([
            'petugas_utama_id' => ['required', 'exists:users,id'],
            'petugas_cadangan_id' => ['nullable', 'exists:users,id', 'different:petugas_utama_id'],
            'alasan' => ['required', 'string', 'max:300'],
        ]);

        $utamaId = (int) $validated['petugas_utama_id'];
        $cadanganId = ! empty($validated['petugas_cadangan_id']) ? (int) $validated['petugas_cadangan_id'] : null;

        $conflicts = $syncService->detectConflicts([$utamaId], $jadwal->tanggal->toDateString(), $jadwal->id);
        if (! empty($conflicts)) {
            throw ValidationException::withMessages(['petugas_utama_id' => $conflicts]);
        }

        DB::transaction(function () use ($request, $jadwal, $jenisLayanan, $utamaId, $cadanganId, $validated, $syncService): void {
            $oldUtama = $jadwal->petugasUtama->pluck('name')->implode(', ') ?: '-';

            $jadwal->petugasLinks()->delete();
            $jadwal->petugasLinks()->create(['user_id' => $utamaId, 'peran_petugas' => 'utama']);
            if ($cadanganId) {
                $jadwal->petugasLinks()->create(['user_id' => $cadanganId, 'peran_petugas' => 'cadangan']);
            }
            $jadwal->update(['status' => 'terjadwal', 'updated_by' => $request->user()->id]);

            $syncService->syncToKalender($jadwal);

            $newUtama = User::whereKey($utamaId)->value('name');
            JadwalLayananRiwayat::query()->create([
                'jadwal_layanan_id' => $jadwal->id,
                'jenis_layanan' => $jenisLayanan,
                'aksi' => 'ganti_petugas',
                'petugas_lama' => $oldUtama,
                'petugas_baru' => $newUtama,
                'alasan' => $validated['alasan'],
                'changed_by' => $request->user()->id,
            ]);

            AuditService::log('ketua_ganti_petugas_layanan', 'jadwal_layanan_publik', $jadwal->id, ['petugas' => $oldUtama], ['petugas' => $newUtama], $validated['alasan']);
        });

        return back()->with('success', 'Petugas layanan berhasil diganti dan riwayat perubahan tercatat.');
    }

    public function destroy(string $jenis, JadwalLayananPublik $jadwal, LayananSyncService $syncService): RedirectResponse
    {
        $jenisLayanan = $this->normalizeJenis($jenis);

        DB::transaction(function () use ($jadwal, $jenisLayanan, $syncService): void {
            $oldUtama = $jadwal->petugasUtama->pluck('name')->implode(', ') ?: '-';
            $jadwal->update(['status' => 'dibatalkan', 'sync_to_kalender' => false]);
            $syncService->syncToKalender($jadwal);

            JadwalLayananRiwayat::query()->create([
                'jadwal_layanan_id' => $jadwal->id,
                'jenis_layanan' => $jenisLayanan,
                'aksi' => 'hapus_jadwal',
                'petugas_lama' => $oldUtama,
                'alasan' => 'Jadwal dibatalkan oleh Ketua Tim.',
                'changed_by' => auth()->id(),
            ]);

            $jadwal->delete();
        });

        return back()->with('success', 'Jadwal layanan publik berhasil dihapus.');
    }

    private function normalizeJenis(string $slug): string
    {
        return match ($slug) {
            'tatap-muka' => 'tatap_muka',
            'cmb' => 'cmb',
            'mpp' => 'mpp',
            default => abort(404),
        };
    }
}
