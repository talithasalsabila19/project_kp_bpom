<?php

namespace Tests\Feature;

use App\Models\DinasLuar;
use App\Models\JadwalPiket;
use App\Models\KartuKendaliSpj;
use App\Models\PaguSubKegiatan;
use App\Models\RencanaKerja;
use App\Models\SubKegiatan;
use App\Models\User;
use App\Services\ConflictCheckService;
use App\Services\SpjService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SimKendaliStaffTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\DemoStaffSeeder::class);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/rencana-kerja')->assertRedirect('/login');
        $this->get('/dinas-luar/jadwal-saya')->assertRedirect('/login');
        $this->get('/spj')->assertRedirect('/login');
    }

    public function test_staff_can_login_and_view_all_pages(): void
    {
        $staffA = User::where('username', 'salwa')->firstOrFail();

        $this->post('/login', [
            'identity' => 'salwa@pom.go.id',
            'password' => 'staf12345',
            'selected_role' => 'staff',
        ])->assertRedirect('/dashboard');

        $this->actingAs($staffA)->get('/dashboard')->assertOk()->assertSee('Selamat Datang, Salwa');
        $this->actingAs($staffA)->get('/rencana-kerja')->assertOk()->assertSee('Riwayat Rencana Kerja Saya');
        $this->actingAs($staffA)->get('/rencana-kerja/tambah')->assertOk()->assertSee('Tambah Rencana Kerja Saya');
        $this->actingAs($staffA)->get('/dinas-luar/tambah')->assertOk()->assertSee('Tambah Jadwal Dinas Luar');
        $this->actingAs($staffA)->get('/dinas-luar/jadwal-saya')->assertOk()->assertSee('Jadwal Dinas Saya');
        $this->actingAs($staffA)->get('/dinas-luar/kalender-tim')->assertOk()->assertSee('Kalender Kegiatan');
        $this->actingAs($staffA)->get('/spj')->assertOk()->assertSee('Kartu Kendali SPJ');
        $this->actingAs($staffA)->get('/rekap')->assertOk()->assertSee('Rekap Keseluruhan');
        $this->actingAs($staffA)->get('/notifikasi')->assertOk()->assertSee('Pusat Notifikasi');
        $this->actingAs($staffA)->get('/profil')->assertOk()->assertSee('Informasi Pegawai');
    }

    public function test_non_staff_role_is_blocked_with_clear_message(): void
    {
        $this->post('/login', [
            'identity' => 'ketua.infokom@bpom-demo.go.id',
            'password' => 'staf12345',
            'selected_role' => 'ketua_tim',
        ])->assertSessionHasErrors('identity');
    }

    public function test_rencana_kerja_policy_blocks_other_staff(): void
    {
        $staffA = User::where('username', 'salwa')->firstOrFail();
        $staffB = User::where('username', 'staff_b')->firstOrFail();
        $rkB = RencanaKerja::where('user_id', $staffB->id)->firstOrFail();

        $this->actingAs($staffA)->get("/rencana-kerja/{$rkB->id}")->assertForbidden();
        $this->actingAs($staffA)->get("/rencana-kerja/{$rkB->id}/edit")->assertForbidden();
        $this->actingAs($staffA)->delete("/rencana-kerja/{$rkB->id}")->assertForbidden();
    }

    public function test_budget_commitment_and_release_no_double_count(): void
    {
        $staffA = User::where('username', 'salwa')->firstOrFail();
        $sub = SubKegiatan::where('kode', 'INF-01')->firstOrFail();
        $tahun = Carbon::today()->year;
        $pagu = PaguSubKegiatan::where('sub_kegiatan_id', $sub->id)->where('tahun', $tahun)->firstOrFail();
        $initialTerikat = (float) $pagu->dana_terikat;

        // Simpan rencana kerja Rp2.000.000
        $this->actingAs($staffA)->post('/rencana-kerja', [
            'nama_kegiatan' => 'Uji Komitmen Pagu',
            'sub_kegiatan_id' => $sub->id,
            'jenis_periode' => 'bulanan',
            'tahun' => $tahun,
            'bulan_ke' => Carbon::today()->month,
            'tanggal_mulai' => Carbon::today()->toDateString(),
            'tanggal_selesai' => Carbon::today()->addDays(2)->toDateString(),
            'estimasi_anggaran' => 2000000,
            'butuh_dinas_luar' => '0',
            'action' => 'submit',
        ])->assertRedirect();

        $pagu->refresh();
        $this->assertEquals($initialTerikat + 2000000, (float) $pagu->dana_terikat);

        // Melebihi sisa pagu harus ditolak
        $this->actingAs($staffA)->post('/rencana-kerja', [
            'nama_kegiatan' => 'Uji Melebihi Pagu',
            'sub_kegiatan_id' => $sub->id,
            'jenis_periode' => 'bulanan',
            'tahun' => $tahun,
            'tanggal_mulai' => Carbon::today()->toDateString(),
            'tanggal_selesai' => Carbon::today()->addDays(2)->toDateString(),
            'estimasi_anggaran' => 999999999,
            'butuh_dinas_luar' => '0',
            'action' => 'submit',
        ])->assertSessionHasErrors('estimasi_anggaran');

        // Hapus harus melepas komitmen
        $rk = RencanaKerja::where('nama_kegiatan', 'Uji Komitmen Pagu')->firstOrFail();
        $this->actingAs($staffA)->delete("/rencana-kerja/{$rk->id}")->assertRedirect('/rencana-kerja');

        $pagu->refresh();
        $this->assertEquals($initialTerikat, (float) $pagu->dana_terikat);
    }

    public function test_conflict_detection_catches_dinas_and_piket(): void
    {
        $staffA = User::where('username', 'salwa')->firstOrFail();
        $staffE = User::where('username', 'staff_e')->firstOrFail();
        $today = Carbon::today();
        $service = app(ConflictCheckService::class);

        // Staff A dijadwalkan dinas ke Kota Metro pada +2 s.d. +3 hari
        $conflicts = $service->check(
            [$staffA->id, $staffE->id],
            $today->copy()->addDays(2)->toDateString(),
            $today->copy()->addDays(3)->toDateString()
        );

        $this->assertNotEmpty($conflicts);
        $this->assertTrue(collect($conflicts)->contains('jenis', 'dinas_luar'));
        $this->assertTrue(collect($conflicts)->contains('jenis', 'jadwal_piket'));
    }

    public function test_spj_auto_creation_on_h_plus_1(): void
    {
        $staffA = User::where('username', 'salwa')->firstOrFail();
        $sub = SubKegiatan::where('kode', 'INF-01')->firstOrFail();

        $dl = DinasLuar::create([
            'pic_user_id' => $staffA->id,
            'sub_kegiatan_id' => $sub->id,
            'nama_kegiatan' => 'Dinas Test Otomatis SPJ',
            'tujuan' => 'Kabupaten Pesawaran',
            'tanggal_berangkat' => Carbon::today()->subDays(3),
            'tanggal_pulang' => Carbon::today()->subDays(1),
            'estimasi_biaya' => 1500000,
            'status' => 'terjadwal',
        ]);

        $created = app(SpjService::class)->syncForAll();
        $this->assertGreaterThanOrEqual(1, $created);
        $this->assertDatabaseHas('kartu_kendali_spj', ['dinas_luar_id' => $dl->id]);
    }

    public function test_rekap_excel_and_pdf_exports_work(): void
    {
        $staffA = User::where('username', 'salwa')->firstOrFail();

        $this->actingAs($staffA)
            ->get('/rekap/export-excel?periode=tahunan&tahun=' . Carbon::today()->year)
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($staffA)
            ->get('/rekap/export-pdf?periode=tahunan&tahun=' . Carbon::today()->year)
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_all_detail_views_and_spj_lifecycle_work(): void
    {
        $staffA = User::where('username', 'salwa')->firstOrFail();
        $rk = RencanaKerja::where('user_id', $staffA->id)->firstOrFail();
        $dl = DinasLuar::where('pic_user_id', $staffA->id)->where('tujuan', 'Kota Metro')->firstOrFail();
        $spjAktif = KartuKendaliSpj::where('status', 'dalam_proses')->firstOrFail();
        $spjSelesai = KartuKendaliSpj::where('status', 'selesai_tu')->firstOrFail();

        $this->actingAs($staffA)->get("/rencana-kerja/{$rk->id}")->assertOk();
        $this->actingAs($staffA)->get("/rencana-kerja/{$rk->id}/edit")->assertOk();
        $this->actingAs($staffA)->get("/dinas-luar/{$dl->id}")->assertOk();
        $this->actingAs($staffA)->get("/dinas-luar/{$dl->id}/persiapan")->assertOk();
        $this->actingAs($staffA)->get("/spj/{$spjAktif->id}")->assertOk()->assertSee('Kelengkapan SPJ');
        $this->actingAs($staffA)->get("/spj/{$spjSelesai->id}")->assertOk()->assertSee('Tautan Google Drive Terarsip');

        // Cek endpoint AJAX pagu dan cek-bentrok
        $this->actingAs($staffA)
            ->getJson('/rencana-kerja/pagu-summary?sub_kegiatan_id=' . $rk->sub_kegiatan_id . '&tahun=' . $rk->tahun)
            ->assertOk()
            ->assertJsonPath('tersedia', true);

        $this->actingAs($staffA)
            ->postJson('/dinas-luar/cek-bentrok', [
                'tanggal_berangkat' => Carbon::today()->addDays(2)->toDateString(),
                'tanggal_pulang' => Carbon::today()->addDays(3)->toDateString(),
                'personel_ids' => [$staffA->id],
            ])
            ->assertOk()
            ->assertJsonStructure(['conflicts', 'availability']);
    }
}
