<?php

namespace App\Http\Controllers;

use App\Models\DinasLuar;
use App\Models\JadwalLayananPetugas;
use App\Models\KartuKendaliSpj;
use App\Models\RencanaKerja;
use App\Models\Role;
use App\Models\SubKegiatan;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminPegawaiController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'unit_kerja' => ['nullable', 'string', 'max:150'],
            'role_id' => ['nullable', 'integer', 'exists:roles,id'],
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
        ]);

        $query = User::query()->with(['role', 'subKegiatan']);

        if (! empty($filters['q'])) {
            $like = '%' . mb_strtolower(trim($filters['q'])) . '%';
            $query->where(function (Builder $q) use ($like): void {
                $q->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(nip) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$like])
                    ->orWhereRaw("LOWER(COALESCE(username, '')) LIKE ?", [$like])
                    ->orWhereRaw("LOWER(COALESCE(jabatan, '')) LIKE ?", [$like]);
            });
        }

        if (! empty($filters['unit_kerja'])) {
            $query->where('unit_kerja', $filters['unit_kerja']);
        }

        if (! empty($filters['role_id'])) {
            $query->where('role_id', (int) $filters['role_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('is_active', $filters['status'] === 'aktif');
        }

        $pegawai = $query->orderBy('name')->paginate(10)->withQueryString();
        $roles = Role::query()->orderBy('id')->get();
        $subKegiatanList = SubKegiatan::query()->where('is_active', true)->orderBy('kode')->get();
        $unitKerjaList = User::query()
            ->select('unit_kerja')
            ->whereNotNull('unit_kerja')
            ->distinct()
            ->orderBy('unit_kerja')
            ->pluck('unit_kerja');

        return view('admin.pegawai.index', compact(
            'pegawai',
            'roles',
            'subKegiatanList',
            'unitKerjaList',
            'filters',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'nip' => ['required', 'string', 'max:30', 'unique:users,nip'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'username' => ['nullable', 'string', 'max:80', 'unique:users,username'],
            'jabatan' => ['nullable', 'string', 'max:150'],
            'unit_kerja' => ['required', 'string', 'max:150'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'sub_kegiatan_id' => ['nullable', 'integer', 'exists:sub_kegiatan,id'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'is_active' => ['required', 'boolean'],
            'password' => ['required', 'confirmed', 'min:8'],
        ], [
            'name.required' => 'Nama pegawai wajib diisi.',
            'nip.required' => 'NIP wajib diisi.',
            'nip.unique' => 'NIP sudah terdaftar pada akun lain.',
            'email.required' => 'Email dinas wajib diisi.',
            'email.unique' => 'Email dinas sudah digunakan.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $validated['username'] = ! empty($validated['username'])
            ? trim($validated['username'])
            : $validated['email'];

        if (User::query()->where('username', $validated['username'])->exists()) {
            throw ValidationException::withMessages([
                'username' => 'Username sudah digunakan oleh akun lain.',
            ]);
        }

        $user = DB::transaction(function () use ($validated): User {
            $created = User::query()->create($validated);
            AuditService::log(
                'tambah_pegawai_akun',
                'users',
                $created->id,
                null,
                $created->only(['name', 'nip', 'email', 'jabatan', 'unit_kerja', 'role_id', 'is_active']),
                "Menambahkan pegawai & akun {$created->name}"
            );

            return $created;
        });

        return redirect()->route('admin.pegawai.index')
            ->with('success', "Pegawai & akun {$user->name} berhasil ditambahkan.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'nip' => ['required', 'string', 'max:30', Rule::unique('users', 'nip')->ignore($user->id)],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'username' => ['nullable', 'string', 'max:80', Rule::unique('users', 'username')->ignore($user->id)],
            'jabatan' => ['nullable', 'string', 'max:150'],
            'unit_kerja' => ['required', 'string', 'max:150'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'sub_kegiatan_id' => ['nullable', 'integer', 'exists:sub_kegiatan,id'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'is_active' => ['required', 'boolean'],
            'password' => ['nullable', 'confirmed', 'min:8'],
        ]);

        // Keamanan: cegah Admin Sistem mengunci/menurunkan role sendiri atau Admin terakhir
        if ($user->id === auth()->id()) {
            if ((int) $validated['role_id'] !== (int) $user->role_id) {
                throw ValidationException::withMessages([
                    'role_id' => 'Role akun yang sedang digunakan tidak dapat diubah dari halaman ini.',
                ]);
            }
            if (! (bool) $validated['is_active']) {
                throw ValidationException::withMessages([
                    'is_active' => 'Akun yang sedang Anda gunakan tidak dapat dinonaktifkan.',
                ]);
            }
        }

        if ($user->hasRole('admin_sistem')) {
            $changingAway = (int) $validated['role_id'] !== (int) $user->role_id || ! (bool) $validated['is_active'];
            $activeAdminCount = User::query()
                ->where('is_active', true)
                ->whereHas('role', fn (Builder $q) => $q->where('name', 'admin_sistem'))
                ->count();
            if ($changingAway && $activeAdminCount <= 1) {
                throw ValidationException::withMessages([
                    'role_id' => 'Admin Sistem aktif terakhir tidak dapat dinonaktifkan atau diturunkan role-nya.',
                ]);
            }
        }

        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        DB::transaction(function () use ($user, $validated): void {
            $lama = $user->only(['name', 'nip', 'email', 'jabatan', 'unit_kerja', 'role_id', 'is_active']);
            $user->update($validated);
            AuditService::log(
                'edit_pegawai_akun',
                'users',
                $user->id,
                $lama,
                $user->only(['name', 'nip', 'email', 'jabatan', 'unit_kerja', 'role_id', 'is_active']),
                "Memperbarui data pegawai & hak akses {$user->name}"
            );
        });

        return redirect()->route('admin.pegawai.index')
            ->with('success', "Data pegawai {$user->name} berhasil diperbarui.");
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->withErrors(['status' => 'Akun yang sedang digunakan tidak dapat dinonaktifkan.']);
        }

        if ($user->is_active && $user->hasRole('admin_sistem')) {
            $activeAdminCount = User::query()
                ->where('is_active', true)
                ->whereHas('role', fn (Builder $q) => $q->where('name', 'admin_sistem'))
                ->count();
            if ($activeAdminCount <= 1) {
                return back()->withErrors(['status' => 'Admin Sistem aktif terakhir tidak dapat dinonaktifkan.']);
            }
        }

        $lama = ['is_active' => $user->is_active];
        $user->update(['is_active' => ! $user->is_active]);

        AuditService::log(
            'ubah_status_akun',
            'users',
            $user->id,
            $lama,
            ['is_active' => $user->is_active],
            ($user->is_active ? 'Mengaktifkan' : 'Menonaktifkan') . " akun {$user->name}"
        );

        return redirect()->route('admin.pegawai.index')
            ->with('success', 'Status akun ' . $user->name . ' berhasil diubah menjadi ' . ($user->is_active ? 'Aktif' : 'Nonaktif') . '.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->withErrors(['delete' => 'Akun yang sedang digunakan tidak dapat dihapus.']);
        }

        if ($user->hasRole('admin_sistem')) {
            $adminCount = User::query()->whereHas('role', fn (Builder $q) => $q->where('name', 'admin_sistem'))->count();
            if ($adminCount <= 1) {
                return back()->withErrors(['delete' => 'Admin Sistem terakhir tidak dapat dihapus.']);
            }
        }

        // Cek relasi penting agar data operasional tidak rusak
        $relations = [];
        if (RencanaKerja::where('user_id', $user->id)->exists()) {
            $relations[] = 'Rencana Kerja';
        }
        if (DinasLuar::where('pic_user_id', $user->id)->exists() || $user->dinasDiikuti()->exists()) {
            $relations[] = 'Perjalanan Dinas';
        }
        if (KartuKendaliSpj::where('pic_user_id', $user->id)->exists()) {
            $relations[] = 'Kartu Kendali SPJ';
        }
        if (JadwalLayananPetugas::where('user_id', $user->id)->exists()) {
            $relations[] = 'Jadwal Petugas Layanan Publik';
        }

        if (! empty($relations)) {
            return back()->withErrors([
                'delete' => "Akun {$user->name} tidak dapat dihapus karena masih memiliki relasi dengan: " . implode(', ', $relations) . '. Nonaktifkan akun sebagai gantinya.',
            ]);
        }

        $snapshot = $user->only(['name', 'nip', 'email', 'role_id']);
        $user->delete();

        AuditService::log('hapus_pegawai_akun', 'users', null, $snapshot, null, "Menghapus pegawai & akun {$snapshot['name']}");

        return redirect()->route('admin.pegawai.index')
            ->with('success', "Data pegawai {$snapshot['name']} berhasil dihapus.");
    }
}
