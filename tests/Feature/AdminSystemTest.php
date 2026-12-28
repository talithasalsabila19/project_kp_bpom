<?php

namespace Tests\Feature;

use App\Models\AdminReferenceData;
use App\Models\PaguSubKegiatan;
use App\Models\Role;
use App\Models\SubKegiatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_and_staff_is_forbidden_from_admin_pages(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');

        $this->seed();
        $staff = User::query()->where('username', 'salwa')->firstOrFail();

        $this->actingAs($staff)
            ->get('/admin/dashboard')
            ->assertForbidden();
    }

    public function test_admin_can_sign_in_and_open_each_admin_workspace(): void
    {
        $admin = $this->createAdmin();

        $this->post('/login', [
            'identity' => $admin->email,
            'password' => 'admin-password-123',
        ])->assertRedirect('/admin/dashboard');

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Admin Sistem')
            ->assertSee('Realisasi Anggaran per Bulan');

        foreach ([
            '/admin/users',
            '/admin/employees',
            '/admin/master-data',
            '/admin/budgets',
            '/admin/activities',
            '/admin/trips',
            '/admin/spj',
            '/admin/reports',
            '/admin/settings',
        ] as $path) {
            $this->actingAs($admin)->get($path)->assertOk();
        }

        $this->get('/admin/master-data?jenis=jenis_pengeluaran')->assertOk()->assertSee('Master Jenis Pengeluaran');
    }

    public function test_login_role_dropdown_does_not_grant_admin_access_to_a_staff_account(): void
    {
        $this->seed();
        $staff = User::query()->where('username', 'salwa')->firstOrFail();

        $this->get('/login')->assertOk()->assertSee('Admin Sistem');

        $this->post('/login', [
            'identity' => $staff->email,
            'password' => 'staf12345',
            'selected_role' => 'admin_sistem',
        ])->assertRedirect('/dashboard');

        $this->get('/admin/dashboard')->assertForbidden();
    }

    public function test_admin_can_create_users_and_duplicate_identity_is_rejected(): void
    {
        $admin = $this->createAdmin();
        $staffRole = Role::query()->where('name', 'staff')->firstOrFail();

        $payload = [
            'name' => 'Rina Pegawai',
            'nip' => '199802022025012003',
            'kode_pegawai' => 'INF-NEW-01',
            'username' => 'rina.pegawai',
            'email' => 'rina.pegawai@pom.go.id',
            'jabatan' => 'Pengelola Informasi',
            'unit_kerja' => 'BBPOM di Bandar Lampung - Tim Infokom',
            'role_id' => $staffRole->id,
            'password' => 'rina-password-123',
            'password_confirmation' => 'rina-password-123',
        ];

        $this->actingAs($admin)
            ->post('/admin/users', $payload)
            ->assertRedirect('/admin/users')
            ->assertSessionHas('success');

        $created = User::query()->where('email', $payload['email'])->firstOrFail();
        $this->assertSame($staffRole->id, $created->role_id);
        $this->assertTrue(Hash::check($payload['password'], $created->password));

        $this->actingAs($admin)
            ->from('/admin/users')
            ->post('/admin/users', $payload)
            ->assertSessionHasErrors('nip');

        $this->assertSame(1, User::query()->where('email', $payload['email'])->count());
    }

    public function test_employee_creation_uses_staff_role_and_subactivity_master_fields(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post('/admin/employees', [
                'name' => 'Pegawai Baru',
                'nip' => '199802022025012004',
                'email' => 'pegawai.baru@pom.go.id',
                'unit_kerja' => 'BBPOM di Bandar Lampung - Tim Infokom',
                'password' => 'pegawai-password-123',
                'password_confirmation' => 'pegawai-password-123',
            ])
            ->assertRedirect('/admin/employees');

        $employee = User::query()->where('email', 'pegawai.baru@pom.go.id')->firstOrFail();
        $this->assertTrue($employee->hasRole('staff'));

        $this->actingAs($admin)
            ->post('/admin/master-data', [
                'jenis' => 'sub_kegiatan',
                'kode' => 'INF-TEST',
                'nama' => 'Subkegiatan Uji',
                'keterangan' => 'Deskripsi subkegiatan untuk pengujian.',
            ])
            ->assertRedirect('/admin/master-data?jenis=sub_kegiatan');

        $subActivity = SubKegiatan::query()->where('kode', 'INF-TEST')->firstOrFail();
        $this->assertSame('Deskripsi subkegiatan untuk pengujian.', $subActivity->deskripsi);
    }

    public function test_last_active_admin_cannot_be_disabled_or_demoted(): void
    {
        $admin = $this->createAdmin();
        $staffRole = Role::query()->where('name', 'staff')->firstOrFail();

        $this->actingAs($admin)
            ->from('/admin/users')
            ->patch("/admin/users/{$admin->id}/status")
            ->assertSessionHasErrors('status');

        $this->actingAs($admin)
            ->from('/admin/users')
            ->put("/admin/users/{$admin->id}", [
                'name' => $admin->name,
                'nip' => $admin->nip,
                'email' => $admin->email,
                'unit_kerja' => $admin->unit_kerja,
                'role_id' => $staffRole->id,
            ])
            ->assertSessionHasErrors('role_id');

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role_id' => $admin->role_id, 'is_active' => true]);
    }

    public function test_admin_can_create_and_update_master_data_with_scoped_codes(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post('/admin/master-data', [
                'jenis' => 'mak',
                'kode' => '524111',
                'nama' => 'Belanja Perjalanan Dinas',
                'keterangan' => 'MAK simulasi',
            ])
            ->assertRedirect('/admin/master-data?jenis=mak')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('admin_reference_data', [
            'jenis' => 'mak',
            'kode' => '524111',
            'nama' => 'Belanja Perjalanan Dinas',
        ]);

        $this->actingAs($admin)
            ->post('/admin/master-data', [
                'jenis' => 'jenis_pengeluaran',
                'kode' => '524111',
                'nama' => 'Transportasi',
            ])
            ->assertRedirect('/admin/master-data?jenis=jenis_pengeluaran');

        $this->actingAs($admin)
            ->from('/admin/master-data?jenis=mak')
            ->post('/admin/master-data', [
                'jenis' => 'mak',
                'kode' => '524111',
                'nama' => 'Kode duplikat',
            ])
            ->assertSessionHasErrors('kode');

        $reference = AdminReferenceData::query()->where('jenis', 'mak')->firstOrFail();
        $this->actingAs($admin)
            ->put("/admin/master-data/{$reference->id}", [
                'jenis' => 'mak',
                'kode' => '524112',
                'nama' => 'Belanja Perjalanan Dinas Dalam Kota',
                'keterangan' => 'MAK diperbarui',
            ])
            ->assertRedirect('/admin/master-data?jenis=mak');

        $this->assertDatabaseHas('admin_reference_data', [
            'id' => $reference->id,
            'kode' => '524112',
            'nama' => 'Belanja Perjalanan Dinas Dalam Kota',
        ]);

        $this->actingAs($admin)
            ->patch("/admin/master-data/{$reference->id}/status?jenis=mak")
            ->assertRedirect('/admin/master-data?jenis=mak');

        $this->assertDatabaseHas('admin_reference_data', ['id' => $reference->id, 'is_active' => false]);
    }

    public function test_admin_can_set_budget_without_reducing_it_below_commitment_and_realization(): void
    {
        $admin = $this->createAdmin();
        $subActivity = SubKegiatan::query()->where('kode', 'INF-01')->firstOrFail();
        $year = now()->year + 1;

        $this->actingAs($admin)
            ->post('/admin/budgets', [
                'sub_kegiatan_id' => $subActivity->id,
                'tahun' => $year,
                'pagu_awal' => 1000000,
                'keterangan' => 'Pagu untuk pengujian',
            ])
            ->assertRedirect("/admin/budgets?tahun={$year}")
            ->assertSessionHas('success');

        $budget = PaguSubKegiatan::query()
            ->where('sub_kegiatan_id', $subActivity->id)
            ->where('tahun', $year)
            ->firstOrFail();
        $budget->update(['dana_terikat' => 400000, 'realisasi' => 300000]);

        $this->actingAs($admin)
            ->from("/admin/budgets?tahun={$year}")
            ->put("/admin/budgets/{$budget->id}", [
                'sub_kegiatan_id' => $subActivity->id,
                'tahun' => $year,
                'pagu_awal' => 600000,
            ])
            ->assertSessionHasErrors('pagu_awal');

        $this->assertSame('1000000.00', $budget->fresh()->pagu_awal);
    }

    public function test_admin_can_export_filtered_report_as_excel_and_pdf(): void
    {
        $admin = $this->createAdmin();
        $year = now()->year;
        $query = http_build_query([
            'dari' => "{$year}-01-01",
            'sampai' => "{$year}-12-31",
        ]);

        $this->actingAs($admin)
            ->get("/admin/reports/export/excel?{$query}")
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($admin)
            ->get("/admin/reports/export/pdf?{$query}")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_can_update_the_system_identity_and_active_budget_year(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->put('/admin/settings', [
                'nama_instansi' => 'BBPOM Bandar Lampung',
                'nama_aplikasi' => 'SIM-KENDALI Infokom',
                'logo_url' => 'https://example.test/logo.png',
                'tahun_anggaran_aktif' => 2030,
                'format_nomor_dokumen' => '{jenis}/{nomor}/{unit}/{tahun}',
            ])
            ->assertRedirect('/admin/settings')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('admin_system_settings', [
            'nama_instansi' => 'BBPOM Bandar Lampung',
            'nama_aplikasi' => 'SIM-KENDALI Infokom',
            'tahun_anggaran_aktif' => 2030,
        ]);

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('2030');
    }

    private function createAdmin(): User
    {
        $this->seed();
        $role = Role::query()->where('name', 'admin_sistem')->firstOrFail();

        return User::factory()->create([
            'role_id' => $role->id,
            'nip' => '197001012000011999',
            'username' => 'admin.system',
            'name' => 'Admin Sistem Demo',
            'email' => 'admin.system@pom.go.id',
            'unit_kerja' => 'BBPOM di Bandar Lampung - Tim Infokom',
            'is_active' => true,
            'password' => 'admin-password-123',
        ]);
    }
}
