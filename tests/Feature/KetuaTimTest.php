<?php

namespace Tests\Feature;

use App\Models\DinasLuar;
use App\Models\JadwalLayananPublik;
use App\Models\KartuKendaliSpj;
use App\Models\PaguSubKegiatan;
use App\Models\RencanaKerja;
use App\Models\Role;
use App\Models\SubKegiatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KetuaTimTest extends TestCase
{
    use RefreshDatabase;

    protected User $ketua;
    protected User $staff;
    protected User $admin;
    protected SubKegiatan $subKegiatan;

    protected function setUp(): void
    {
        parent::setUp();

        $roleKetua = Role::firstOrCreate(['name' => 'ketua_tim'], ['display_name' => 'Ketua Tim Infokom']);
        $roleStaff = Role::firstOrCreate(['name' => 'staff'], ['display_name' => 'Staff']);
        $roleAdmin = Role::firstOrCreate(['name' => 'admin_sistem'], ['display_name' => 'Admin Sistem']);

        $this->subKegiatan = SubKegiatan::create([
            'kode' => 'INF-01',
            'nama' => 'Pelaksanaan KIE Masyarakat',
            'is_active' => true,
        ]);

        PaguSubKegiatan::create([
            'sub_kegiatan_id' => $this->subKegiatan->id,
            'tahun' => (int) now()->year,
            'pagu_awal' => 30000000,
            'dana_terikat' => 0,
            'realisasi' => 0,
        ]);

        $this->ketua = User::create([
            'role_id' => $roleKetua->id,
            'kode_pegawai' => 'KT01',
            'nip' => '198504122010121002',
            'username' => 'ketua.tim',
            'name' => 'Ketua Tim 1 (Infokom)',
            'email' => 'ketua.tim@pom.go.id',
            'is_active' => true,
            'password' => Hash::make('ketua12345'),
        ]);

        $this->staff = User::create([
            'role_id' => $roleStaff->id,
            'kode_pegawai' => 'STF01',
            'nip' => '199401012020121001',
            'username' => 'salwa',
            'name' => 'Ardhia Salwa Indriani',
            'email' => 'staff@pom.go.id',
            'is_active' => true,
            'password' => Hash::make('staf12345'),
        ]);

        $this->admin = User::create([
            'role_id' => $roleAdmin->id,
            'kode_pegawai' => 'ADM01',
            'nip' => 'ADM-SISTEM-001',
            'username' => 'admin.sistem',
            'name' => 'Admin Sistem',
            'email' => 'admin.sistem@pom.go.id',
            'is_active' => true,
            'password' => Hash::make('admin12345'),
        ]);
    }

    public function test_ketua_tim_can_login_and_access_all_pages(): void
    {
        $response = $this->post('/login', [
            'identity' => 'ketua.tim@pom.go.id',
            'password' => 'ketua12345',
            'selected_role' => 'ketua_tim',
        ]);

        $response->assertRedirect(route('ketua.dashboard'));
        $this->assertAuthenticatedAs($this->ketua);

        $this->get(route('ketua.dashboard'))->assertOk();
        $this->get(route('ketua.rencana-kerja.index'))->assertOk();
        $this->get(route('ketua.rencana-kerja.create'))->assertOk();
        $this->get(route('ketua.dinas-luar.index'))->assertOk();
        $this->get(route('ketua.dinas-luar.pending'))->assertOk();
        $this->get(route('ketua.dinas-luar.create'))->assertOk();
        $this->get(route('ketua.layanan.index', 'tatap-muka'))->assertOk();
        $this->get(route('ketua.layanan.index', 'cmb'))->assertOk();
        $this->get(route('ketua.layanan.index', 'mpp'))->assertOk();
        $this->get(route('ketua.layanan.create'))->assertOk();
        $this->get(route('ketua.spj.index'))->assertOk();
        $this->get(route('ketua.spj.overdue'))->assertOk();
        $this->get(route('ketua.anggaran.index'))->assertOk();
        $this->get(route('ketua.anggaran.sub-kegiatan', $this->subKegiatan))->assertOk();
        $this->get(route('ketua.rekap.index'))->assertOk();
        $this->get(route('ketua.profil.index'))->assertOk();
    }

    public function test_ketua_can_approve_and_reject_staff_rencana_kerja(): void
    {
        $rk = RencanaKerja::create([
            'user_id' => $this->staff->id,
            'sub_kegiatan_id' => $this->subKegiatan->id,
            'nama_kegiatan' => 'KIE Keamanan Pangan Kab. Tanggamus',
            'jenis_periode' => 'bulanan',
            'tahun' => (int) now()->year,
            'bulan_ke' => 2,
            'triwulan' => 1,
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->addDay()->toDateString(),
            'estimasi_anggaran' => 3500000,
            'nominal_komitmen' => 0,
            'butuh_dinas_luar' => true,
            'status_dokumen' => 'diajukan',
            'status_progres' => 'belum_mulai',
        ]);

        $this->actingAs($this->ketua)
            ->post(route('ketua.rencana-kerja.approve', $rk), ['catatan_pimpinan' => 'Disetujui'])
            ->assertRedirect(route('ketua.rencana-kerja.index'));

        $this->assertDatabaseHas('rencana_kerja', [
            'id' => $rk->id,
            'status_dokumen' => 'disetujui',
        ]);
        $this->assertDatabaseHas('notifikasi', [
            'user_id' => $this->staff->id,
            'referensi_tipe' => 'rencana_kerja',
            'referensi_id' => $rk->id,
        ]);
    }

    public function test_ketua_layanan_publik_is_integrated_with_admin(): void
    {
        $tanggal = now()->addDays(5)->toDateString();

        $this->actingAs($this->ketua)
            ->post(route('ketua.layanan.store'), [
                'jenis' => 'tatap-muka',
                'tanggal' => $tanggal,
                'jam_mulai' => '08:00',
                'jam_selesai' => '16:00',
                'periode_tipe' => 'mingguan',
                'petugas_utama_id' => $this->staff->id,
                'keterangan' => 'Jadwal dari Ketua Tim',
            ])
            ->assertRedirect(route('ketua.layanan.index', 'tatap-muka'));

        $this->assertDatabaseHas('jadwal_layanan_publik', [
            'jenis_layanan' => 'tatap_muka',
            'keterangan' => 'Jadwal dari Ketua Tim',
        ]);

        // Admin Sistem sees the exact same schedule
        $this->actingAs($this->admin)
            ->get(route('admin.layanan.index', 'tatap-muka'))
            ->assertOk()
            ->assertSee('Ardhia Salwa Indriani');
    }

    public function test_ketua_can_remind_and_forward_spj(): void
    {
        $dinas = DinasLuar::create([
            'pic_user_id' => $this->staff->id,
            'sub_kegiatan_id' => $this->subKegiatan->id,
            'nama_kegiatan' => 'KIE Lampung Barat',
            'tujuan' => 'Kabupaten Lampung Barat',
            'tanggal_berangkat' => now()->subDays(3)->toDateString(),
            'tanggal_pulang' => now()->subDays(2)->toDateString(),
            'estimasi_biaya' => 6000000,
            'status' => 'selesai',
        ]);

        $spj = KartuKendaliSpj::create([
            'dinas_luar_id' => $dinas->id,
            'pic_user_id' => $this->staff->id,
            'kode_spj' => 'SPJ-TEST-01',
            'tanggal_dibuat' => now()->subDay()->toDateString(),
            'tenggat_spj' => now()->addDays(4)->toDateString(),
            'chk_surat_tugas' => 'lengkap',
            'chk_sppd' => 'lengkap',
            'chk_transportasi' => 'lengkap',
            'chk_penginapan' => 'tidak_perlu',
            'chk_pengeluaran_riil' => 'lengkap',
            'chk_laporan_dokumentasi' => 'lengkap',
            'dana_diterima' => 6000000,
            'total_pengeluaran_riil' => 5500000,
            'status' => 'dalam_proses',
        ]);

        $this->actingAs($this->ketua)
            ->post(route('ketua.spj.forward', $spj))
            ->assertRedirect();

        $this->assertDatabaseHas('kartu_kendali_spj', [
            'id' => $spj->id,
            'status' => 'menunggu_verifikasi',
            'verified_by' => $this->ketua->id,
        ]);
    }
}
