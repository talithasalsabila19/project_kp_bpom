<?php

namespace Tests\Feature;

use App\Models\IndikatorPk;
use App\Models\JadwalLayananPublik;
use App\Models\JadwalLayananRiwayat;
use App\Models\MakStruktur;
use App\Models\MasterKlasifikasiArsip;
use App\Models\Role;
use App\Models\SubKegiatan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminSystemTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $this->seed(\Database\Seeders\DemoStaffSeeder::class);
        $role = Role::query()->where('name', 'admin_sistem')->firstOrFail();

        return User::factory()->create([
            'role_id' => $role->id,
            'nip' => '198605142011011003',
            'username' => 'admin.sistem.test',
            'name' => 'Admin Sistem Uji',
            'email' => 'admin.uji@pom.go.id',
            'unit_kerja' => 'BBPOM di Bandar Lampung - Subbag Tata Usaha',
            'is_active' => true,
            'password' => 'admin-password-123',
        ]);
    }

    private function createOfficialArsip(): MasterKlasifikasiArsip
    {
        return MasterKlasifikasiArsip::updateOrCreate(
            ['kode' => 'HM.01'],
            [
                'kode_utama' => 'HM',
                'level' => 2,
                'nama' => 'Komunikasi dan Publikasi',
                'kategori' => 'Fasilitatif',
                'sumber_dokumen' => 'Kepka BPOM 228/2023',
                'is_active' => true,
            ]
        );
    }

    public function test_guest_and_staff_cannot_access_admin_sistem(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/admin/pegawai')->assertRedirect('/login');

        $this->seed(\Database\Seeders\DemoStaffSeeder::class);
        $staff = User::query()->where('username', 'salwa')->firstOrFail();

        foreach ([
            '/admin/dashboard',
            '/admin/pegawai',
            '/admin/sub-kegiatan',
            '/admin/mak',
            '/admin/indikator-pk',
            '/admin/layanan/tatap-muka',
            '/admin/layanan/cmb',
            '/admin/layanan/mpp',
            '/admin/profil',
        ] as $url) {
            $this->actingAs($staff)->get($url)->assertForbidden();
        }
    }

    public function test_admin_can_login_and_open_all_9_modules_and_legacy_redirects(): void
    {
        $admin = $this->createAdmin();

        $this->post('/login', [
            'identity' => $admin->email,
            'password' => 'admin-password-123',
            'selected_role' => 'admin_sistem',
        ])->assertRedirect('/admin/dashboard');

        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->assertSee('Ringkasan Data Referensi SIKOM');
        $this->actingAs($admin)->get('/admin/pegawai')->assertOk()->assertSee('Master Pegawai');
        $this->actingAs($admin)->get('/admin/sub-kegiatan')->assertOk()->assertSee('Sub Kegiatan');
        $this->actingAs($admin)->get('/admin/mak')->assertOk()->assertSee('Master MAK');
        $this->actingAs($admin)->get('/admin/indikator-pk')->assertOk()->assertSee('Master Indikator Perjanjian Kinerja');
        $this->actingAs($admin)->get('/admin/layanan/tatap-muka')->assertOk()->assertSee('Petugas Layanan Tatap Muka');
        $this->actingAs($admin)->get('/admin/layanan/cmb')->assertOk()->assertSee('Petugas Layanan CMB');
        $this->actingAs($admin)->get('/admin/layanan/mpp')->assertOk()->assertSee('Petugas Layanan MPP');
        $this->actingAs($admin)->get('/admin/profil')->assertOk()->assertSee('Profil Admin Sistem');

        // Pengalihan URL lama ke modul baru
        $this->actingAs($admin)->get('/admin/users')->assertRedirect('/admin/pegawai');
        $this->actingAs($admin)->get('/admin/employees')->assertRedirect('/admin/pegawai');
        $this->actingAs($admin)->get('/admin/master-data')->assertRedirect('/admin/mak');
        $this->actingAs($admin)->get('/admin/budgets')->assertRedirect('/admin/mak');
        $this->actingAs($admin)->get('/admin/settings')->assertRedirect('/admin/profil');

        // Login page tidak menawarkan Petugas Persuratan
        auth()->logout();
        $this->get('/login')->assertOk()->assertDontSee('Petugas Persuratan');
    }

    public function test_login_strictly_enforces_credentials_and_matching_selected_role(): void
    {
        $admin = $this->createAdmin();
        $staff = User::query()->where('username', 'salwa')->firstOrFail();

        $this->get('/login')->assertOk()->assertSee('Admin Sistem');

        // 1. Kosong username/password -> gagal
        $this->from('/login')->post('/login', [
            'identity' => '',
            'password' => '',
            'selected_role' => 'admin_sistem',
        ])->assertRedirect('/login')->assertSessionHasErrors(['identity', 'password']);

        // 2. Password salah -> gagal
        $this->from('/login')->post('/login', [
            'identity' => $admin->email,
            'password' => 'salah-banget',
            'selected_role' => 'admin_sistem',
        ])->assertRedirect('/login')->assertSessionHasErrors('identity');
        $this->assertGuest();

        // 3. Akun Admin Sistem tapi pilih role Staff / Ketua / Admin Keuangan -> ditolak
        foreach (['staff', 'ketua_tim', 'admin_keuangan'] as $wrongRole) {
            $this->from('/login')->post('/login', [
                'identity' => $admin->email,
                'password' => 'admin-password-123',
                'selected_role' => $wrongRole,
            ])->assertRedirect('/login')->assertSessionHasErrors('selected_role');
            $this->assertGuest();
        }

        // 4. Akun Staff tapi pilih role Admin Sistem -> ditolak
        $this->from('/login')->post('/login', [
            'identity' => $staff->email,
            'password' => 'staf12345',
            'selected_role' => 'admin_sistem',
        ])->assertRedirect('/login')->assertSessionHasErrors('selected_role');
        $this->assertGuest();

        // 5. Akun Staff + role Staff -> berhasil masuk dashboard Staff & tetap dilarang akses Admin
        $this->post('/login', [
            'identity' => $staff->email,
            'password' => 'staf12345',
            'selected_role' => 'staff',
        ])->assertRedirect('/dashboard');
        $this->get('/admin/dashboard')->assertForbidden();
    }

    public function test_pegawai_crud_toggle_and_delete_protection(): void
    {
        $admin = $this->createAdmin();
        $staffRole = Role::query()->where('name', 'staff')->firstOrFail();

        $this->actingAs($admin)->post('/admin/pegawai', [
            'name' => 'Pegawai Uji',
            'nip' => '199901012026012099',
            'email' => 'pegawai.uji@pom.go.id',
            'jabatan' => 'Pranata Humas',
            'unit_kerja' => 'BBPOM di Bandar Lampung - Tim Infokom',
            'role_id' => $staffRole->id,
            'is_active' => '1',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/admin/pegawai');

        $user = User::query()->where('email', 'pegawai.uji@pom.go.id')->firstOrFail();
        $this->assertTrue(Hash::check('password123', $user->password));

        // Nonaktifkan akun -> tidak boleh login
        $this->actingAs($admin)->patch("/admin/pegawai/{$user->id}/status")->assertRedirect('/admin/pegawai');
        $this->assertFalse($user->fresh()->is_active);

        // Hapus akun tanpa relasi -> berhasil
        $this->actingAs($admin)->delete("/admin/pegawai/{$user->id}")->assertRedirect('/admin/pegawai');
        $this->assertDatabaseMissing('users', ['id' => $user->id]);

        // Admin aktif sendiri tidak boleh dinonaktifkan / dihapus
        $this->actingAs($admin)->patch("/admin/pegawai/{$admin->id}/status")->assertSessionHasErrors('status');
        $this->actingAs($admin)->delete("/admin/pegawai/{$admin->id}")->assertSessionHasErrors('delete');
    }

    public function test_sub_kegiatan_enforces_only_ot_pm_hm_classifications(): void
    {
        $admin = $this->createAdmin();
        $official = $this->createOfficialArsip();

        // Buat klasifikasi di luar OT/PM/HM untuk menguji penolakan backend
        $invalid = MasterKlasifikasiArsip::updateOrCreate(
            ['kode' => 'KP.99.99'],
            ['kode_utama' => 'KP', 'level' => 3, 'nama' => 'Tidak Diizinkan', 'is_active' => true]
        );

        $this->actingAs($admin)->post('/admin/sub-kegiatan', [
            'nama' => 'Sub Kegiatan Tidak Sah',
            'klasifikasi_arsip_id' => $invalid->id,
            'is_active' => '1',
        ])->assertSessionHasErrors('klasifikasi_arsip_id');

        $this->actingAs($admin)->post('/admin/sub-kegiatan', [
            'nama' => 'Publikasi Edukasi Resmi',
            'klasifikasi_arsip_id' => $official->id,
            'is_active' => '1',
        ])->assertRedirect('/admin/sub-kegiatan');

        $sub = SubKegiatan::query()->where('nama', 'Publikasi Edukasi Resmi')->firstOrFail();
        $this->assertSame($official->id, $sub->klasifikasi_arsip_id);
        $this->assertSame('HM.01', $sub->kode);
        $this->assertDatabaseHas('audit_logs', [
            'tabel' => 'sub_kegiatan',
            'record_id' => $sub->id,
            'keterangan' => 'Menambahkan sub-kegiatan Publikasi Edukasi Resmi (HM.01)',
        ]);

        // Tambah sub-kegiatan kedua dengan klasifikasi arsip sama -> tetap berbasis kode resmi (bukan INF-XX)
        $this->actingAs($admin)->post('/admin/sub-kegiatan', [
            'nama' => 'Publikasi Edukasi Lanjutan',
            'klasifikasi_arsip_id' => $official->id,
            'is_active' => '1',
        ])->assertRedirect('/admin/sub-kegiatan');

        $sub2 = SubKegiatan::query()->where('nama', 'Publikasi Edukasi Lanjutan')->firstOrFail();
        $this->assertSame('HM.01-2', $sub2->kode);

        $this->actingAs($admin)->delete("/admin/sub-kegiatan/{$sub2->id}")->assertRedirect('/admin/sub-kegiatan');
        $this->actingAs($admin)->delete("/admin/sub-kegiatan/{$sub->id}")->assertRedirect('/admin/sub-kegiatan');
        $this->assertDatabaseMissing('sub_kegiatan', ['id' => $sub->id]);
    }

    public function test_mak_inline_create_modal_edit_revisi_log_and_delete(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->post('/admin/mak', [
            'tahun_anggaran' => 2026,
            'kode' => 'DR',
            'uraian' => 'Program Pengawasan Obat dan Makanan',
            'pagu_revisi' => 10000000,
            'is_active' => '1',
        ])->assertRedirect('/admin/mak?tahun=2026');

        $program = MakStruktur::query()->where('kode', 'DR')->firstOrFail();

        $this->actingAs($admin)->put("/admin/mak/{$program->id}", [
            'kode' => 'DR',
            'uraian' => 'Program Pengawasan Obat dan Makanan (Revisi)',
            'pagu_revisi' => 12500000,
            'alasan_revisi' => 'Penyesuaian revisi DIPA',
            'is_active' => '1',
        ])->assertRedirect('/admin/mak?tahun=2026');

        $this->assertDatabaseHas('mak_revisi_logs', [
            'mak_struktur_id' => $program->id,
            'pagu_lama' => 10000000,
            'pagu_baru' => 12500000,
        ]);

        $this->actingAs($admin)->delete("/admin/mak/{$program->id}")->assertRedirect('/admin/mak?tahun=2026');
        $this->assertDatabaseMissing('mak_struktur', ['id' => $program->id]);
    }

    public function test_indikator_pk_crud(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->post('/admin/indikator-pk', [
            'nama' => 'Indeks Kepuasan Layanan Informasi Publik',
            'target_deskripsi' => 'Persentase kepuasan masyarakat terhadap PPID.',
            'target_nilai' => 92,
            'satuan' => 'Persen (%)',
            'tahun' => 2027,
        ])->assertRedirect('/admin/indikator-pk');

        $pk = IndikatorPk::query()->where('nama', 'Indeks Kepuasan Layanan Informasi Publik')->firstOrFail();

        $this->actingAs($admin)->put("/admin/indikator-pk/{$pk->id}", [
            'nama' => 'Indeks Kepuasan Layanan Informasi Publik',
            'target_deskripsi' => 'Updated target.',
            'target_nilai' => 95,
            'satuan' => 'Persen (%)',
            'tahun' => 2027,
        ])->assertRedirect('/admin/indikator-pk');

        $this->assertSame('95.00', $pk->fresh()->target_nilai);

        $this->actingAs($admin)->delete("/admin/indikator-pk/{$pk->id}")->assertRedirect('/admin/indikator-pk');
        $this->assertDatabaseMissing('indikator_pk', ['id' => $pk->id]);
    }

    public function test_jadwal_layanan_publik_conflict_replacement_and_history_retention(): void
    {
        $admin = $this->createAdmin();
        $salwa = User::query()->where('username', 'salwa')->firstOrFail();
        $staffC = User::query()->where('username', 'staff_c')->firstOrFail();
        $staffD = User::query()->where('username', 'staff_d')->firstOrFail();
        $date = Carbon::today()->addDays(15)->toDateString();

        // Tambah jadwal Tatap Muka (sync ke jadwal_piket internal)
        $this->actingAs($admin)->post('/admin/layanan/tatap-muka', [
            'tanggal' => $date,
            'periode_label' => 'Minggu 3',
            'shift_label' => '08:00–16:00 WIB',
            'petugas_utama_ids' => [$salwa->id],
            'petugas_cadangan_ids' => [$staffC->id],
            'keterangan' => 'Piket loket informasi',
            'sync_to_kalender' => '1',
        ])->assertRedirect('/admin/layanan/tatap-muka');

        $jadwal = JadwalLayananPublik::query()->where('jenis_layanan', 'tatap_muka')->firstOrFail();
        $this->assertSame('tersinkron', $jadwal->sync_status);
        $this->assertTrue(
            \App\Models\JadwalPiket::query()
                ->where('user_id', $salwa->id)
                ->where('jadwal_layanan_id', $jadwal->id)
                ->whereDate('tanggal', $date)
                ->exists()
        );

        // Bentrok: Salwa tidak boleh dijadwalkan lagi di CMB pada tanggal yang sama
        $this->actingAs($admin)->post('/admin/layanan/cmb', [
            'tanggal' => $date,
            'periode_label' => 'Minggu 3',
            'petugas_utama_ids' => [$salwa->id],
            'sync_to_kalender' => '1',
        ])->assertSessionHasErrors('petugas_utama_ids');

        // Ganti petugas -> status diganti_petugas & riwayat tercatat
        $this->actingAs($admin)->put("/admin/layanan/tatap-muka/{$jadwal->id}/ganti-petugas", [
            'petugas_utama_ids' => [$staffD->id],
            'petugas_cadangan_ids' => [$staffC->id],
            'alasan_pergantian' => 'Penyesuaian tugas mendadak',
        ])->assertRedirect('/admin/layanan/tatap-muka');

        $this->assertSame('diganti_petugas', $jadwal->fresh()->status);
        $this->assertTrue(JadwalLayananRiwayat::query()
            ->where('jadwal_layanan_id', $jadwal->id)
            ->where('aksi', 'ganti_petugas')
            ->exists());

        // Hapus jadwal (soft delete) -> riwayat tetap ada & jadwal_piket dibersihkan
        $this->actingAs($admin)->delete("/admin/layanan/tatap-muka/{$jadwal->id}")->assertRedirect('/admin/layanan/tatap-muka');
        $this->assertSoftDeleted('jadwal_layanan_publik', ['id' => $jadwal->id]);
        $this->assertDatabaseMissing('jadwal_piket', ['jadwal_layanan_id' => $jadwal->id]);
        $this->assertGreaterThanOrEqual(3, JadwalLayananRiwayat::query()->where('jadwal_layanan_id', $jadwal->id)->count());
    }

    public function test_admin_profil_update_and_password_change(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->put('/admin/profil', [
            'name' => 'Admin Utama SIKOM',
            'nip' => $admin->nip,
            'email' => $admin->email,
            'jabatan' => 'Administrator Sistem SIKOM',
            'unit_kerja' => 'BBPOM di Bandar Lampung',
        ])->assertRedirect('/admin/profil');

        $this->assertSame('Admin Utama SIKOM', $admin->fresh()->name);

        $this->actingAs($admin)->put('/admin/profil/password', [
            'current_password' => 'admin-password-123',
            'password' => 'new-secure-pass-456',
            'password_confirmation' => 'new-secure-pass-456',
        ])->assertRedirect('/admin/profil');

        $this->assertTrue(Hash::check('new-secure-pass-456', $admin->fresh()->password));
    }

    public function test_default_database_seeder_loads_only_clean_accounts_and_official_references(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->assertSame(4, Role::query()->count());
        $this->assertSame(2, User::query()->count());
        $this->assertSame(46, MasterKlasifikasiArsip::query()->count());
        $this->assertSame(0, MasterKlasifikasiArsip::query()->whereNotIn('kode_utama', ['OT', 'PM', 'HM'])->count());
        $this->assertSame(211, MakStruktur::query()->count());
        $this->assertSame(0, SubKegiatan::query()->count());
        $this->assertSame(0, IndikatorPk::query()->count());

        $this->post('/login', [
            'identity' => 'admin.sistem@pom.go.id',
            'password' => 'admin12345',
            'selected_role' => 'admin_sistem',
        ])->assertRedirect('/admin/dashboard');

        auth()->logout();

        $this->post('/login', [
            'identity' => 'staff@pom.go.id',
            'password' => 'staf12345',
            'selected_role' => 'staff',
        ])->assertRedirect('/dashboard');
    }
}
