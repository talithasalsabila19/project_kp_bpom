<?php

namespace App\Http\Controllers;

use App\Models\AdminReferenceData;
use App\Models\AdminSystemSetting;
use App\Models\AuditLog;
use App\Models\DinasLuar;
use App\Models\KartuKendaliSpj;
use App\Models\PaguSubKegiatan;
use App\Models\RencanaKerja;
use App\Models\Role;
use App\Models\SubKegiatan;
use App\Models\User;
use App\Services\AuditService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminWorkspaceController extends Controller
{
    private const MASTER_TYPES = [
        'mak' => 'Master MAK',
        'sub_kegiatan' => 'Master Subkegiatan',
        'jenis_kegiatan' => 'Master Jenis Kegiatan',
        'jenis_dokumen_spj' => 'Master Jenis Dokumen SPJ',
        'jenis_transportasi' => 'Master Jenis Transportasi',
        'jenis_pengeluaran' => 'Master Jenis Pengeluaran',
    ];

    private const SECTIONS = [
        'users' => 'Manajemen Pengguna',
        'employees' => 'Master Pegawai',
        'master-data' => 'Master Data',
        'budgets' => 'Manajemen Anggaran',
        'activities' => 'Monitoring Kegiatan',
        'trips' => 'Perjalanan Dinas',
        'spj' => 'Monitoring SPJ',
        'reports' => 'Rekapitulasi Kegiatan',
        'settings' => 'Pengaturan Sistem',
    ];

    public function index(Request $request, string $section): View
    {
        abort_unless(isset(self::SECTIONS[$section]), 404);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'string', 'max:40'],
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'jenis' => ['nullable', Rule::in(array_keys(self::MASTER_TYPES))],
            'periode' => ['nullable', Rule::in(['harian', 'mingguan', 'bulanan', 'tahunan'])],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'sub_kegiatan_id' => ['nullable', 'integer', 'exists:sub_kegiatan,id'],
        ]);

        $settings = AdminSystemSetting::query()->first();
        $activeYear = $settings?->tahun_anggaran_aktif ?? (int) now()->year;
        $year = (int) ($filters['tahun'] ?? $activeYear);
        $search = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? '';
        $items = null;
        $selectedType = $filters['jenis'] ?? 'mak';
        $reportRange = null;
        $budgetChanges = collect();

        switch ($section) {
            case 'users':
            case 'employees':
                $query = User::query()->with(['role', 'subKegiatan']);
                $this->applyUserFilters($query, $search, $status);
                $items = $query->orderBy('name')->paginate(15)->withQueryString();
                break;

            case 'master-data':
                if ($selectedType === 'sub_kegiatan') {
                    $query = SubKegiatan::query();
                    $this->applySearch($query, $search, ['kode', 'nama', 'deskripsi']);
                } else {
                    $query = AdminReferenceData::query()->where('jenis', $selectedType);
                    $this->applySearch($query, $search, ['kode', 'nama', 'keterangan']);
                }
                if ($status === 'aktif' || $status === 'nonaktif') {
                    $query->where('is_active', $status === 'aktif');
                }
                $items = $query->orderBy('kode')->paginate(15)->withQueryString();
                break;

            case 'budgets':
                $query = PaguSubKegiatan::query()->with(['subKegiatan', 'updatedBy'])
                    ->where('tahun', $year);
                if ($search !== '') {
                    $query->whereHas('subKegiatan', function (Builder $subQuery) use ($search): void {
                        $this->applySearch($subQuery, $search, ['kode', 'nama']);
                    });
                }
                $items = $query->orderBy('sub_kegiatan_id')->paginate(15)->withQueryString();
                break;

            case 'activities':
                $query = RencanaKerja::query()->with(['user', 'subKegiatan'])->where('tahun', $year);
                $this->applySearch($query, $search, ['nama_kegiatan', 'deskripsi']);
                if ($status !== '') {
                    $query->where('status_progres', $status);
                }
                if (isset($filters['user_id'])) {
                    $query->where('user_id', $filters['user_id']);
                }
                if (isset($filters['sub_kegiatan_id'])) {
                    $query->where('sub_kegiatan_id', $filters['sub_kegiatan_id']);
                }
                $items = $query->latest('tanggal_mulai')->paginate(15)->withQueryString();
                break;

            case 'trips':
                $query = DinasLuar::query()->with(['pic', 'subKegiatan'])
                    ->whereYear('tanggal_berangkat', $year);
                $this->applySearch($query, $search, ['nama_kegiatan', 'tujuan', 'nomor_surat_tugas']);
                if ($status !== '') {
                    $query->where('status', $status);
                }
                $items = $query->latest('tanggal_berangkat')->paginate(15)->withQueryString();
                break;

            case 'spj':
                $query = KartuKendaliSpj::query()->with(['dinasLuar', 'pic'])
                    ->whereHas('dinasLuar', fn (Builder $dinasQuery) => $dinasQuery->whereYear('tanggal_berangkat', $year));
                $this->applySearch($query, $search, ['kode_spj', 'status']);
                if ($status !== '') {
                    $query->where('status', $status);
                }
                $items = $query->latest('created_at')->paginate(15)->withQueryString();
                break;

            case 'reports':
                [$startDate, $endDate] = $this->reportRange($filters);
                $reportRange = ['start' => $startDate, 'end' => $endDate];
                $query = $this->reportQuery($filters, $startDate, $endDate);
                $items = $query->paginate(20)->withQueryString();
                break;

            case 'settings':
                $settings ??= new AdminSystemSetting([
                    'nama_instansi' => 'BBPOM di Bandar Lampung',
                    'nama_aplikasi' => 'SIM-KENDALI INFOKOM',
                    'tahun_anggaran_aktif' => $activeYear,
                    'format_nomor_dokumen' => '{jenis}/{nomor}/{unit}/{tahun}',
                ]);
                break;
        }

        if ($section === 'budgets' && $items) {
            $budgetChanges = AuditLog::query()
                ->with('user:id,name')
                ->where('tabel', 'pagu_sub_kegiatan')
                ->whereIn('record_id', $items->getCollection()->pluck('id'))
                ->latest('created_at')
                ->limit(30)
                ->get();
        }

        return view('admin.workspace.index', [
            'section' => $section,
            'title' => self::SECTIONS[$section],
            'items' => $items,
            'filters' => $filters,
            'year' => $year,
            'activeYear' => $activeYear,
            'roles' => Role::query()->orderBy('display_name')->get(),
            'subKegiatanOptions' => SubKegiatan::query()->where('is_active', true)->orderBy('kode')->get(),
            'masterTypes' => self::MASTER_TYPES,
            'selectedType' => $selectedType,
            'reportRange' => $reportRange,
            'settings' => $settings,
            'budgetChanges' => $budgetChanges,
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request, string $section): RedirectResponse
    {
        abort_unless(in_array($section, ['users', 'employees', 'master-data', 'budgets'], true), 404);

        if (in_array($section, ['users', 'employees'], true)) {
            $user = $this->createUser($request, $section === 'employees');

            return $this->backToSection($section)->with('success', "Akun {$user->name} berhasil dibuat.");
        }

        if ($section === 'master-data') {
            $reference = $this->createMasterData($request);

            return $this->backToSection($section, ['jenis' => $reference['jenis']])
                ->with('success', 'Data master berhasil ditambahkan.');
        }

        $budget = $this->saveBudget($request);

        return $this->backToSection($section, ['tahun' => $budget->tahun])
            ->with('success', 'Pagu anggaran berhasil disimpan.');
    }

    public function update(Request $request, string $section, int $record): RedirectResponse
    {
        if (in_array($section, ['users', 'employees'], true)) {
            $user = User::query()->findOrFail($record);
            $this->updateUser($request, $user, $section === 'employees');

            return $this->backToSection($section)->with('success', 'Data pengguna berhasil diperbarui.');
        }

        if ($section === 'master-data') {
            $type = $request->string('jenis')->toString();
            $this->updateMasterData($request, $record, $type);

            return $this->backToSection($section, ['jenis' => $type])
                ->with('success', 'Data master berhasil diperbarui.');
        }

        if ($section === 'budgets') {
            $budget = PaguSubKegiatan::query()->findOrFail($record);
            $budget = $this->updateBudget($request, $budget);

            return $this->backToSection($section, ['tahun' => $budget->tahun])
                ->with('success', 'Pagu anggaran berhasil diperbarui.');
        }

        abort(404);
    }

    public function toggleStatus(string $section, int $record): RedirectResponse
    {
        abort_unless(in_array($section, ['users', 'master-data'], true), 404);

        if ($section === 'users') {
            $user = User::query()->with('role')->findOrFail($record);

            if ($user->id === auth()->id()) {
                throw ValidationException::withMessages([
                    'status' => 'Akun yang sedang digunakan tidak dapat dinonaktifkan.',
                ]);
            }

            if ($user->is_active && $user->hasRole('admin_sistem') && User::query()
                ->where('is_active', true)
                ->whereHas('role', fn (Builder $query) => $query->where('name', 'admin_sistem'))
                ->count() <= 1) {
                throw ValidationException::withMessages([
                    'status' => 'Admin Sistem aktif terakhir tidak dapat dinonaktifkan.',
                ]);
            }

            $old = ['is_active' => $user->is_active];
            $user->update(['is_active' => ! $user->is_active]);
            AuditService::log('ubah_status_pengguna', 'users', $user->id, $old, [
                'is_active' => $user->is_active,
            ]);

            return $this->backToSection($section)->with('success', 'Status akun berhasil diperbarui.');
        }

        $type = request()->string('jenis')->toString();
        $master = $this->findMasterData($type, $record);
        $old = ['is_active' => $master->is_active];
        $master->update(['is_active' => ! $master->is_active]);
        AuditService::log('ubah_status_master', $master->getTable(), $master->id, $old, [
            'is_active' => $master->is_active,
        ]);

        return $this->backToSection($section, ['jenis' => $type])
            ->with('success', 'Status data master berhasil diperbarui.');
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $user->update(['password' => $validated['password']]);
        AuditService::log('reset_password_pengguna', 'users', $user->id, null, null, 'Admin Sistem mereset kata sandi akun.');

        return $this->backToSection('users')->with('success', "Kata sandi {$user->name} berhasil direset.");
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_instansi' => ['required', 'string', 'max:200'],
            'nama_aplikasi' => ['required', 'string', 'max:150'],
            'logo_url' => ['nullable', 'url:http,https', 'max:500'],
            'tahun_anggaran_aktif' => ['required', 'integer', 'min:2000', 'max:2100'],
            'format_nomor_dokumen' => ['required', 'string', 'max:150'],
        ]);

        $settings = AdminSystemSetting::query()->first() ?? new AdminSystemSetting;
        $old = $settings->exists ? $settings->only(array_keys($validated)) : null;
        $settings->fill($validated);
        $settings->save();

        AuditService::log(
            'ubah_pengaturan_sistem',
            'admin_system_settings',
            $settings->id,
            $old,
            $settings->only(array_keys($validated)),
        );

        return $this->backToSection('settings')->with('success', 'Pengaturan sistem berhasil disimpan.');
    }

    public function exportReport(Request $request, string $format): Response|StreamedResponse
    {
        abort_unless(in_array($format, ['excel', 'pdf'], true), 404);

        $filters = $request->validate([
            'periode' => ['nullable', Rule::in(['harian', 'mingguan', 'bulanan', 'tahunan'])],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'q' => ['nullable', 'string', 'max:120'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'sub_kegiatan_id' => ['nullable', 'integer', 'exists:sub_kegiatan,id'],
        ]);
        [$startDate, $endDate] = $this->reportRange($filters);
        $activities = $this->reportQuery($filters, $startDate, $endDate)
            ->with(['user:id,name,nip', 'subKegiatan:id,kode,nama'])
            ->get();
        $filename = "rekap-kegiatan-{$startDate}-{$endDate}";

        if ($format === 'pdf') {
            return Pdf::loadView('admin.workspace.report-pdf', compact('activities', 'startDate', 'endDate'))
                ->setPaper('a4', 'landscape')
                ->download("{$filename}.pdf");
        }

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Kegiatan');
        $sheet->fromArray([
            ['SIM-KENDALI INFOKOM — REKAP KEGIATAN'],
            ["Periode {$startDate} s.d. {$endDate}"],
            ['Nama Kegiatan', 'Subkegiatan', 'Pegawai', 'Tanggal Mulai', 'Tanggal Selesai', 'Anggaran', 'Status'],
        ], null, 'A1');
        $row = 4;

        foreach ($activities as $activity) {
            $sheet->fromArray([
                $activity->nama_kegiatan,
                $activity->subKegiatan?->nama ?? '-',
                $activity->user?->name ?? '-',
                $activity->tanggal_mulai->format('d-m-Y'),
                $activity->tanggal_selesai->format('d-m-Y'),
                (float) $activity->estimasi_anggaran,
                $activity->label_status,
            ], null, "A{$row}");
            $row++;
        }

        foreach (range('A', 'G') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return response()->streamDownload(
            fn () => (new Xlsx($spreadsheet))->save('php://output'),
            "{$filename}.xlsx",
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    private function applyUserFilters(Builder $query, string $search, string $status): void
    {
        $this->applySearch($query, $search, ['name', 'nip', 'username', 'email']);

        if ($status === 'aktif' || $status === 'nonaktif') {
            $query->where('is_active', $status === 'aktif');
        }
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function applySearch(Builder $query, string $search, array $columns): void
    {
        if ($search === '' || $columns === []) {
            return;
        }

        $like = '%'.mb_strtolower($search).'%';

        $query->where(function (Builder $nestedQuery) use ($like, $columns): void {
            foreach ($columns as $column) {
                $nestedQuery->orWhereRaw("LOWER({$column}) LIKE ?", [$like]);
            }
        });
    }

    private function createUser(Request $request, bool $employee): User
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'nip' => ['required', 'string', 'max:30', 'unique:users,nip'],
            'kode_pegawai' => ['nullable', 'string', 'max:30', 'unique:users,kode_pegawai'],
            'username' => ['nullable', 'string', 'max:80', 'unique:users,username'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'jabatan' => ['nullable', 'string', 'max:150'],
            'unit_kerja' => ['required', 'string', 'max:150'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'sub_kegiatan_id' => ['nullable', 'integer', 'exists:sub_kegiatan,id'],
            'role_id' => [$employee ? 'nullable' : 'required', 'integer', 'exists:roles,id'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        if ($employee) {
            $validated['role_id'] = Role::query()->where('name', 'staff')->firstOrFail()->id;
        }

        $user = User::query()->create($validated);
        AuditService::log('buat_pengguna', 'users', $user->id, null, $user->only([
            'name', 'nip', 'kode_pegawai', 'username', 'email', 'jabatan', 'role_id', 'is_active',
        ]));

        return $user;
    }

    private function updateUser(Request $request, User $user, bool $employee): void
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'nip' => ['required', 'string', 'max:30', Rule::unique('users', 'nip')->ignore($user->id)],
            'kode_pegawai' => ['nullable', 'string', 'max:30', Rule::unique('users', 'kode_pegawai')->ignore($user->id)],
            'username' => ['nullable', 'string', 'max:80', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'jabatan' => ['nullable', 'string', 'max:150'],
            'unit_kerja' => ['required', 'string', 'max:150'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'sub_kegiatan_id' => ['nullable', 'integer', 'exists:sub_kegiatan,id'],
            'role_id' => [$employee ? 'nullable' : 'required', 'integer', 'exists:roles,id'],
            'password' => ['nullable', 'confirmed', 'min:8'],
        ]);

        if ($employee) {
            unset($validated['role_id'], $validated['password']);
        } elseif ($user->id === auth()->id() && (int) $validated['role_id'] !== $user->role_id) {
            throw ValidationException::withMessages([
                'role_id' => 'Role akun yang sedang digunakan tidak dapat diubah dari sesi ini.',
            ]);
        }

        if (! empty($validated['password'])) {
            // The User model hashes password values through its hashed cast.
        } else {
            unset($validated['password']);
        }

        $this->protectLastAdmin($user, $validated);
        $old = $user->only(array_keys($validated));
        $user->update($validated);
        AuditService::log('ubah_pengguna', 'users', $user->id, $old, $user->only(array_keys($validated)));
    }

    /**
     * @return array{jenis: string}
     */
    private function createMasterData(Request $request): array
    {
        $validated = $request->validate([
            'jenis' => ['required', Rule::in(array_keys(self::MASTER_TYPES))],
            'kode' => ['required', 'string', 'max:50'],
            'nama' => ['required', 'string', 'max:200'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
        ]);

        $type = $validated['jenis'];
        $model = $this->masterModel($type);
        $codeRule = Rule::unique($model, 'kode');
        if ($type !== 'sub_kegiatan') {
            $codeRule->where('jenis', $type);
        }
        $request->validate(['kode' => [$codeRule]]);

        $data = [
            'kode' => $validated['kode'],
            'nama' => $validated['nama'],
            ($type === 'sub_kegiatan' ? 'deskripsi' : 'keterangan') => $validated['keterangan'] ?? null,
            'is_active' => true,
        ];

        $created = $model::query()->create($type === 'sub_kegiatan'
            ? $data
            : ['jenis' => $type] + $data);
        AuditService::log('buat_master_data', $created->getTable(), $created->id, null, $created->toArray());

        return ['jenis' => $type];
    }

    private function updateMasterData(Request $request, int $record, string $type): void
    {
        abort_unless(isset(self::MASTER_TYPES[$type]), 404);

        $model = $this->findMasterData($type, $record);
        $codeRule = Rule::unique($model->getTable(), 'kode')->ignore($model->id);
        if ($type !== 'sub_kegiatan') {
            $codeRule->where('jenis', $type);
        }

        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:50', $codeRule],
            'nama' => ['required', 'string', 'max:200'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
        ]);
        $data = [
            'kode' => $validated['kode'],
            'nama' => $validated['nama'],
            ($type === 'sub_kegiatan' ? 'deskripsi' : 'keterangan') => $validated['keterangan'] ?? null,
        ];
        $old = $model->only(array_keys($data));
        $model->update($data);
        AuditService::log('ubah_master_data', $model->getTable(), $model->id, $old, $model->only(array_keys($data)));
    }

    private function findMasterData(string $type, int $record): AdminReferenceData|SubKegiatan
    {
        abort_unless(isset(self::MASTER_TYPES[$type]), 404);
        $query = $this->masterModel($type)::query();

        if ($type !== 'sub_kegiatan') {
            $query->where('jenis', $type);
        }

        return $query->findOrFail($record);
    }

    /**
     * @return class-string<AdminReferenceData|SubKegiatan>
     */
    private function masterModel(string $type): string
    {
        return $type === 'sub_kegiatan' ? SubKegiatan::class : AdminReferenceData::class;
    }

    private function saveBudget(Request $request, ?PaguSubKegiatan $budget = null): PaguSubKegiatan
    {
        $uniqueBudget = Rule::unique('pagu_sub_kegiatan', 'sub_kegiatan_id')
            ->where(fn ($query) => $query->where('tahun', $request->input('tahun')));
        if ($budget) {
            $uniqueBudget->ignore($budget->id);
        }

        $validated = $request->validate([
            'sub_kegiatan_id' => ['required', 'integer', 'exists:sub_kegiatan,id', $uniqueBudget],
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'pagu_awal' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
        ]);

        return DB::transaction(function () use ($validated, $budget): PaguSubKegiatan {
            $record = $budget
                ? PaguSubKegiatan::query()->lockForUpdate()->findOrFail($budget->id)
                : PaguSubKegiatan::query()
                    ->where('sub_kegiatan_id', $validated['sub_kegiatan_id'])
                    ->where('tahun', $validated['tahun'])
                    ->lockForUpdate()
                    ->first() ?? new PaguSubKegiatan;

            $lockedAmount = (float) $record->dana_terikat + (float) $record->realisasi;
            if ((float) $validated['pagu_awal'] < $lockedAmount) {
                throw ValidationException::withMessages([
                    'pagu_awal' => 'Pagu awal tidak boleh lebih kecil dari dana terikat dan realisasi yang sudah tercatat.',
                ]);
            }

            $old = $record->exists ? $record->only(['sub_kegiatan_id', 'tahun', 'pagu_awal', 'keterangan']) : null;
            $record->fill([
                'sub_kegiatan_id' => $validated['sub_kegiatan_id'],
                'tahun' => $validated['tahun'],
                'pagu_awal' => $validated['pagu_awal'],
                'keterangan' => $validated['keterangan'] ?? null,
                'updated_by' => auth()->id(),
            ]);
            $record->save();
            AuditService::log('simpan_pagu', 'pagu_sub_kegiatan', $record->id, $old, $record->only([
                'sub_kegiatan_id', 'tahun', 'pagu_awal', 'keterangan',
            ]));

            return $record;
        });
    }

    private function updateBudget(Request $request, PaguSubKegiatan $budget): PaguSubKegiatan
    {
        return $this->saveBudget($request, $budget);
    }

    private function protectLastAdmin(User $user, array $attributes): void
    {
        $newRoleId = (int) ($attributes['role_id'] ?? $user->role_id);
        $isDemoting = $user->hasRole('admin_sistem') && $newRoleId !== (int) $user->role_id;

        if ($isDemoting && $user->id === auth()->id()) {
            throw ValidationException::withMessages([
                'role_id' => 'Role Admin Sistem pada akun yang sedang digunakan tidak dapat diubah.',
            ]);
        }

        if ($isDemoting && User::query()
            ->where('is_active', true)
            ->whereHas('role', fn (Builder $query) => $query->where('name', 'admin_sistem'))
            ->count() <= 1) {
            throw ValidationException::withMessages([
                'role_id' => 'Role Admin Sistem terakhir tidak dapat dihapus dari akun ini.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: string, 1: string}
     */
    private function reportRange(array $filters): array
    {
        if (! empty($filters['dari']) || ! empty($filters['sampai'])) {
            return [
                $filters['dari'] ?? Carbon::parse($filters['sampai'])->startOfYear()->toDateString(),
                $filters['sampai'] ?? Carbon::parse($filters['dari'])->endOfYear()->toDateString(),
            ];
        }

        $today = now();
        $range = match ($filters['periode'] ?? 'tahunan') {
            'harian' => [$today->copy()->startOfDay(), $today->copy()->endOfDay()],
            'mingguan' => [$today->copy()->startOfWeek(), $today->copy()->endOfWeek()],
            'bulanan' => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()],
            default => [$today->copy()->startOfYear(), $today->copy()->endOfYear()],
        };

        return [$range[0]->toDateString(), $range[1]->toDateString()];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<RencanaKerja>
     */
    private function reportQuery(array $filters, string $startDate, string $endDate): Builder
    {
        $query = RencanaKerja::query()
            ->with(['user:id,name,nip', 'subKegiatan:id,kode,nama'])
            ->whereBetween('tanggal_mulai', [$startDate, $endDate]);
        $this->applySearch($query, trim($filters['q'] ?? ''), ['nama_kegiatan', 'deskripsi']);

        if (isset($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }
        if (isset($filters['sub_kegiatan_id'])) {
            $query->where('sub_kegiatan_id', $filters['sub_kegiatan_id']);
        }

        return $query->orderBy('tanggal_mulai')->orderBy('id');
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function backToSection(string $section, array $query = []): RedirectResponse
    {
        return redirect()->route('admin.workspace', ['section' => $section] + $query);
    }
}
