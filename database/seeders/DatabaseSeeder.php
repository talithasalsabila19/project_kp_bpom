<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\DinasLuar;
use App\Models\IndikatorPk;
use App\Models\JadwalPiket;
use App\Models\KartuKendaliSpj;
use App\Models\MasterKlasifikasiArsip;
use App\Models\Notifikasi;
use App\Models\PaguSubKegiatan;
use App\Models\PengeluaranSpj;
use App\Models\PersonelDinas;
use App\Models\RencanaKerja;
use App\Models\Role;
use App\Models\SubKegiatan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $today = Carbon::today();
        $tahun = (int) $today->year;

        // 1. Roles
        $roleStaff = Role::updateOrCreate(['name' => 'staff'], [
            'display_name' => 'Staf / PIC Sub-Kegiatan',
            'description' => 'Mengelola rencana kerja pribadi, dinas luar, kartu kendali SPJ, dan rekap triwulan.',
        ]);
        $roleKetua = Role::updateOrCreate(['name' => 'ketua_tim'], [
            'display_name' => 'Ketua Tim Infokom',
            'description' => 'Role disiapkan untuk tahap berikutnya (monitoring eksekutif & persetujuan).',
        ]);
        $roleAdmin = Role::updateOrCreate(['name' => 'admin_keuangan'], [
            'display_name' => 'Admin Keuangan Internal',
            'description' => 'Role disiapkan untuk tahap berikutnya (pagu, verifikasi SPJ & realisasi final).',
        ]);
        Role::updateOrCreate(['name' => 'admin_sistem'], [
            'display_name' => 'Admin Sistem',
            'description' => 'Mengelola akun, master data, konfigurasi, dan monitoring sistem.',
        ]);

        // 2. Master Sub-Kegiatan
        $subKie = SubKegiatan::updateOrCreate(['kode' => 'INF-01'], [
            'nama' => 'Pelaksanaan KIE Masyarakat',
            'deskripsi' => 'Komunikasi, Informasi, dan Edukasi keamanan obat dan makanan bagi masyarakat.',
            'is_active' => true,
        ]);
        $subMedsos = SubKegiatan::updateOrCreate(['kode' => 'INF-02'], [
            'nama' => 'Pengelolaan Media Sosial & Edukasi Obat Aman',
            'deskripsi' => 'Produksi konten digital, kampanye cek KLIK, dan publikasi informasi resmi.',
            'is_active' => true,
        ]);
        $subPpid = SubKegiatan::updateOrCreate(['kode' => 'INF-03'], [
            'nama' => 'Layanan Informasi Publik & PPID',
            'deskripsi' => 'Pengelolaan permohonan informasi publik, pengaduan masyarakat, dan ULPK.',
            'is_active' => true,
        ]);
        $subKoord = SubKegiatan::updateOrCreate(['kode' => 'INF-04'], [
            'nama' => 'Koordinasi Lintas Sektor & Evaluasi Infokom',
            'deskripsi' => 'Sinkronisasi program pemberdayaan masyarakat dan evaluasi kinerja tim.',
            'is_active' => true,
        ]);

        // 3. Master Indikator PK
        $pkKie = IndikatorPk::updateOrCreate(['kode' => 'PK-01.01'], [
            'sub_kegiatan_id' => $subKie->id,
            'nama' => 'Persentase masyarakat yang mendapatkan KIE Obat dan Makanan',
            'tahun' => $tahun,
            'target_deskripsi' => 'Target minimal 85% capaian tahunan.',
        ]);
        $pkMedsos = IndikatorPk::updateOrCreate(['kode' => 'PK-01.02'], [
            'sub_kegiatan_id' => $subMedsos->id,
            'nama' => 'Jumlah konten edukasi digital yang dipublikasikan tepat waktu',
            'tahun' => $tahun,
            'target_deskripsi' => 'Minimal 120 konten per tahun.',
        ]);
        $pkPpid = IndikatorPk::updateOrCreate(['kode' => 'PK-01.03'], [
            'sub_kegiatan_id' => $subPpid->id,
            'nama' => 'Tingkat kepuasan layanan informasi publik dan PPID',
            'tahun' => $tahun,
            'target_deskripsi' => 'Indeks kepuasan minimal 3,75 (skala 4).',
        ]);
        $pkKoord = IndikatorPk::updateOrCreate(['kode' => 'PK-01.04'], [
            'sub_kegiatan_id' => $subKoord->id,
            'nama' => 'Persentase tindak lanjut koordinasi lintas sektor tepat waktu',
            'tahun' => $tahun,
            'target_deskripsi' => '100% kegiatan terevaluasi per triwulan.',
        ]);

        // 4. Master Klasifikasi Arsip BPOM
        $arsipHm1 = MasterKlasifikasiArsip::updateOrCreate(['kode' => 'HM.01.01'], [
            'nama' => 'Hubungan Masyarakat & Penyuluhan / KIE',
            'kategori' => 'Kehumasan',
        ]);
        $arsipHm2 = MasterKlasifikasiArsip::updateOrCreate(['kode' => 'HM.02.01'], [
            'nama' => 'Publikasi Media Sosial & Dokumentasi Digital',
            'kategori' => 'Publikasi',
        ]);
        $arsipPp1 = MasterKlasifikasiArsip::updateOrCreate(['kode' => 'PP.01.01'], [
            'nama' => 'Layanan Pengaduan & Informasi Publik (PPID)',
            'kategori' => 'Pelayanan Publik',
        ]);
        $arsipKp1 = MasterKlasifikasiArsip::updateOrCreate(['kode' => 'KP.02.01'], [
            'nama' => 'Perjalanan Dinas & Surat Tugas Pegawai',
            'kategori' => 'Kepegawaian',
        ]);
        $arsipKu1 = MasterKlasifikasiArsip::updateOrCreate(['kode' => 'KU.01.02'], [
            'nama' => 'Pertanggungjawaban Keuangan & SPJ Operasional',
            'kategori' => 'Keuangan',
        ]);

        // 5. Users: 7 Staf Infokom + placeholder Ketua Tim & Admin Keuangan
        $demoPass = Hash::make('staf12345');
        $staffData = [
            ['kode' => 'STAF01', 'nip' => '199401012020121001', 'username' => 'salwa', 'name' => 'Salwa', 'email' => 'salwa@pom.go.id', 'jabatan' => 'PIC Sub-Kegiatan KIE', 'sub' => $subKie->id, 'telp' => '0812-0000-0001'],
            ['kode' => 'STAF02', 'nip' => '199502022020122002', 'username' => 'staff_b', 'name' => 'Staff B', 'email' => 'staf.b@bpom-demo.go.id', 'jabatan' => 'Pengelola Media & KIE', 'sub' => $subMedsos->id, 'telp' => '0812-0000-0002'],
            ['kode' => 'STAF03', 'nip' => '199303032019031003', 'username' => 'staff_c', 'name' => 'Staff C', 'email' => 'staf.c@bpom-demo.go.id', 'jabatan' => 'Petugas Layanan PPID', 'sub' => $subPpid->id, 'telp' => '0812-0000-0003'],
            ['kode' => 'STAF04', 'nip' => '199604042022032004', 'username' => 'staff_d', 'name' => 'Staff D', 'email' => 'staf.d@bpom-demo.go.id', 'jabatan' => 'Analis Informasi Publik', 'sub' => $subKie->id, 'telp' => '0812-0000-0004'],
            ['kode' => 'STAF05', 'nip' => '199205052018011005', 'username' => 'staff_e', 'name' => 'Staff E', 'email' => 'staf.e@bpom-demo.go.id', 'jabatan' => 'Pranata Humas', 'sub' => $subMedsos->id, 'telp' => '0812-0000-0005'],
            ['kode' => 'STAF06', 'nip' => '199706062022032006', 'username' => 'staff_f', 'name' => 'Staff F', 'email' => 'staf.f@bpom-demo.go.id', 'jabatan' => 'Pengelola Data Infokom', 'sub' => $subKoord->id, 'telp' => '0812-0000-0006'],
            ['kode' => 'STAF07', 'nip' => '199107072017121007', 'username' => 'staff_g', 'name' => 'Staff G', 'email' => 'staf.g@bpom-demo.go.id', 'jabatan' => 'Staf Operasional KIE', 'sub' => $subPpid->id, 'telp' => '0812-0000-0007'],
        ];

        $staff = [];
        foreach ($staffData as $s) {
            $staff[$s['kode']] = User::updateOrCreate(['nip' => $s['nip']], [
                'role_id' => $roleStaff->id,
                'sub_kegiatan_id' => $s['sub'],
                'kode_pegawai' => $s['kode'],
                'username' => $s['username'],
                'name' => $s['name'],
                'email' => $s['email'],
                'jabatan' => $s['jabatan'],
                'unit_kerja' => 'BBPOM di Bandar Lampung - Tim Infokom',
                'telepon' => $s['telp'],
                'preferensi_notifikasi' => ['jadwal_dinas' => true, 'pengingat_spj' => true, 'status_verifikasi' => true],
                'is_active' => true,
                'password' => $demoPass,
            ]);
        }

        // Placeholder roles for future development
        $ketua = User::updateOrCreate(['nip' => '198001012005011001'], [
            'role_id' => $roleKetua->id,
            'kode_pegawai' => 'KTU01',
            'username' => 'ketua_tim',
            'name' => 'Ketua Tim Infokom (Demo)',
            'email' => 'ketua.infokom@bpom-demo.go.id',
            'jabatan' => 'Ketua Tim Informasi dan Komunikasi',
            'unit_kerja' => 'BBPOM di Bandar Lampung - Tim Infokom',
            'is_active' => true,
            'password' => $demoPass,
        ]);

        $adminKeu = User::updateOrCreate(['nip' => '198505052010012002'], [
            'role_id' => $roleAdmin->id,
            'kode_pegawai' => 'KEU01',
            'username' => 'admin_keuangan',
            'name' => 'Admin Keuangan (Demo)',
            'email' => 'keuangan.infokom@bpom-demo.go.id',
            'jabatan' => 'Admin Keuangan Internal',
            'unit_kerja' => 'BBPOM di Bandar Lampung - Tim Infokom',
            'is_active' => true,
            'password' => $demoPass,
        ]);

        $staffA = $staff['STAF01'];
        $staffB = $staff['STAF02'];
        $staffC = $staff['STAF03'];
        $staffD = $staff['STAF04'];
        $staffE = $staff['STAF05'];
        $staffF = $staff['STAF06'];

        // 6. Pagu Sub-Kegiatan (data simulasi)
        PaguSubKegiatan::updateOrCreate(['sub_kegiatan_id' => $subKie->id, 'tahun' => $tahun], [
            'pagu_awal' => 50000000,
            'dana_terikat' => 10000000,
            'realisasi' => 15000000,
            'keterangan' => 'Pagu simulasi KIE Masyarakat TA '.$tahun.' (estimasi sisa awal Rp25.000.000).',
            'updated_by' => $adminKeu->id,
        ]);
        PaguSubKegiatan::updateOrCreate(['sub_kegiatan_id' => $subMedsos->id, 'tahun' => $tahun], [
            'pagu_awal' => 25000000,
            'dana_terikat' => 4500000,
            'realisasi' => 8000000,
            'keterangan' => 'Pagu simulasi Media Sosial & Edukasi Digital TA '.$tahun.'.',
            'updated_by' => $adminKeu->id,
        ]);
        PaguSubKegiatan::updateOrCreate(['sub_kegiatan_id' => $subPpid->id, 'tahun' => $tahun], [
            'pagu_awal' => 20000000,
            'dana_terikat' => 3000000,
            'realisasi' => 5500000,
            'keterangan' => 'Pagu simulasi Layanan PPID & ULPK TA '.$tahun.'.',
            'updated_by' => $adminKeu->id,
        ]);
        PaguSubKegiatan::updateOrCreate(['sub_kegiatan_id' => $subKoord->id, 'tahun' => $tahun], [
            'pagu_awal' => 15000000,
            'dana_terikat' => 2000000,
            'realisasi' => 3000000,
            'keterangan' => 'Pagu simulasi Koordinasi Lintas Sektor TA '.$tahun.'.',
            'updated_by' => $adminKeu->id,
        ]);

        // 7. Rencana Kerja Demo
        $rkKieMetro = RencanaKerja::updateOrCreate(
            ['user_id' => $staffA->id, 'nama_kegiatan' => 'KIE Masyarakat Kota Metro'],
            [
                'sub_kegiatan_id' => $subKie->id,
                'indikator_pk_id' => $pkKie->id,
                'klasifikasi_arsip_id' => $arsipHm1->id,
                'deskripsi' => 'Pelaksanaan edukasi keamanan pangan dan obat aman bagi pelaku UMKM dan masyarakat di Kota Metro.',
                'jenis_periode' => 'bulanan',
                'tahun' => $tahun,
                'bulan_ke' => $today->month,
                'triwulan' => (int) ceil($today->month / 3),
                'tanggal_mulai' => $today->copy()->addDays(2),
                'tanggal_selesai' => $today->copy()->addDays(3),
                'estimasi_anggaran' => 4500000,
                'nominal_komitmen' => 4500000,
                'keterangan_anggaran' => 'Transportasi lokal, uang harian 2 personel, bahan edukasi.',
                'butuh_dinas_luar' => true,
                'status_dokumen' => 'diajukan',
                'status_progres' => 'berjalan',
                'progres_persen' => 65,
                'link_bukti_dukung' => 'https://drive.google.com/drive/folders/demo-kie-metro',
                'keterangan_dokumen' => 'Folder materi paparan & daftar hadir (tautan simulasi).',
            ]
        );

        $rkMedsos = RencanaKerja::updateOrCreate(
            ['user_id' => $staffA->id, 'nama_kegiatan' => 'Produksi Konten Media Sosial Edukasi Obat Aman'],
            [
                'sub_kegiatan_id' => $subMedsos->id,
                'indikator_pk_id' => $pkMedsos->id,
                'klasifikasi_arsip_id' => $arsipHm2->id,
                'deskripsi' => 'Pembuatan serial video pendek dan infografis kampanye Cek KLIK untuk Instagram dan TikTok resmi.',
                'jenis_periode' => 'triwulanan',
                'tahun' => $tahun,
                'triwulan' => (int) ceil($today->month / 3),
                'tanggal_mulai' => $today->copy()->subDays(12),
                'tanggal_selesai' => $today->copy()->addDays(18),
                'estimasi_anggaran' => 2500000,
                'nominal_komitmen' => 2500000,
                'keterangan_anggaran' => 'Lisensi aset grafis dan dukungan produksi konten.',
                'butuh_dinas_luar' => false,
                'status_dokumen' => 'diajukan',
                'status_progres' => 'berjalan',
                'progres_persen' => 50,
                'link_bukti_dukung' => 'https://drive.google.com/drive/folders/demo-medsos-infokom',
                'keterangan_dokumen' => 'Draft desain dan kalender konten (tautan simulasi).',
            ]
        );

        $rkPpid = RencanaKerja::updateOrCreate(
            ['user_id' => $staffA->id, 'nama_kegiatan' => 'Rekapitulasi Layanan Informasi Publik & PPID'],
            [
                'sub_kegiatan_id' => $subPpid->id,
                'indikator_pk_id' => $pkPpid->id,
                'klasifikasi_arsip_id' => $arsipPp1->id,
                'deskripsi' => 'Penyusunan rekapitulasi permohonan informasi publik dan evaluasi indeks kepuasan masyarakat.',
                'jenis_periode' => 'triwulanan',
                'tahun' => $tahun,
                'triwulan' => (int) ceil($today->month / 3),
                'tanggal_mulai' => $today->copy()->subDays(25),
                'tanggal_selesai' => $today->copy()->subDays(5),
                'estimasi_anggaran' => 1200000,
                'nominal_komitmen' => 0,
                'keterangan_anggaran' => 'Penggandaan laporan dan bahan rapat evaluasi.',
                'butuh_dinas_luar' => false,
                'status_dokumen' => 'diajukan',
                'status_progres' => 'selesai',
                'progres_persen' => 100,
                'link_bukti_dukung' => 'https://drive.google.com/drive/folders/demo-ppid-rekap',
                'keterangan_dokumen' => 'Laporan akhir PPID telah diunggah (tautan simulasi).',
            ]
        );

        RencanaKerja::updateOrCreate(
            ['user_id' => $staffA->id, 'nama_kegiatan' => 'Sosialisasi Obat Tradisional Aman di Sekolah'],
            [
                'sub_kegiatan_id' => $subKie->id,
                'indikator_pk_id' => $pkKie->id,
                'klasifikasi_arsip_id' => $arsipHm1->id,
                'deskripsi' => 'Rencana penyuluhan keamanan pangan jajanan anak sekolah tingkat SMA.',
                'jenis_periode' => 'mingguan',
                'tahun' => $tahun,
                'minggu_ke' => 4,
                'bulan_ke' => $today->month,
                'triwulan' => (int) ceil($today->month / 3),
                'tanggal_mulai' => $today->copy()->addDays(14),
                'tanggal_selesai' => $today->copy()->addDays(16),
                'estimasi_anggaran' => 3000000,
                'nominal_komitmen' => 0,
                'keterangan_anggaran' => 'Masih dalam tahap penyusunan draft TOR kegiatan.',
                'butuh_dinas_luar' => true,
                'status_dokumen' => 'draft',
                'status_progres' => 'belum_mulai',
                'progres_persen' => 0,
            ]
        );

        RencanaKerja::updateOrCreate(
            ['user_id' => $staffA->id, 'nama_kegiatan' => 'Workshop Kehumasan Internal Tim Infokom'],
            [
                'sub_kegiatan_id' => $subKoord->id,
                'indikator_pk_id' => $pkKoord->id,
                'klasifikasi_arsip_id' => $arsipHm2->id,
                'deskripsi' => 'Penyesuaian jadwal menunggu ketersediaan narasumber pusat.',
                'jenis_periode' => 'bulanan',
                'tahun' => $tahun,
                'bulan_ke' => $today->month,
                'triwulan' => (int) ceil($today->month / 3),
                'tanggal_mulai' => $today->copy()->addDays(6),
                'tanggal_selesai' => $today->copy()->addDays(7),
                'estimasi_anggaran' => 1800000,
                'nominal_komitmen' => 1800000,
                'keterangan_anggaran' => 'Konsumsi peserta dan modul pelatihan.',
                'butuh_dinas_luar' => false,
                'status_dokumen' => 'diajukan',
                'status_progres' => 'tertunda',
                'progres_persen' => 25,
            ]
        );

        // Rencana kerja milik Staff B & C (untuk memisahkan hak akses antar staf)
        RencanaKerja::updateOrCreate(
            ['user_id' => $staffB->id, 'nama_kegiatan' => 'Kampanye Cek KLIK Media Sosial'],
            [
                'sub_kegiatan_id' => $subMedsos->id,
                'indikator_pk_id' => $pkMedsos->id,
                'klasifikasi_arsip_id' => $arsipHm2->id,
                'deskripsi' => 'Produksi video pendek kampanye Cek KLIK.',
                'jenis_periode' => 'bulanan',
                'tahun' => $tahun,
                'bulan_ke' => $today->month,
                'triwulan' => (int) ceil($today->month / 3),
                'tanggal_mulai' => $today->copy()->addDays(1),
                'tanggal_selesai' => $today->copy()->addDays(10),
                'estimasi_anggaran' => 2000000,
                'nominal_komitmen' => 2000000,
                'butuh_dinas_luar' => false,
                'status_dokumen' => 'diajukan',
                'status_progres' => 'berjalan',
                'progres_persen' => 40,
            ]
        );

        // 8. Dinas Luar Demo
        // 8a. Upcoming: KIE Masyarakat Kota Metro (Staff A PIC + Staff B)
        $dlMetro = DinasLuar::updateOrCreate(
            ['nama_kegiatan' => 'KIE Masyarakat', 'tujuan' => 'Kota Metro'],
            [
                'rencana_kerja_id' => $rkKieMetro->id,
                'pic_user_id' => $staffA->id,
                'sub_kegiatan_id' => $subKie->id,
                'tanggal_berangkat' => $today->copy()->addDays(2),
                'tanggal_pulang' => $today->copy()->addDays(3),
                'nomor_surat_tugas' => 'ST-001/INF/DEMO/'.$tahun,
                'status_surat_tugas' => 'terbit',
                'link_surat_tugas' => 'https://drive.google.com/drive/folders/demo-st-metro',
                'status_sppd' => 'terbit',
                'link_sppd' => 'https://drive.google.com/drive/folders/demo-sppd-metro',
                'biaya_transportasi' => 900000,
                'biaya_uang_harian' => 1520000,
                'biaya_penginapan' => 1300000,
                'biaya_lainnya' => 280000,
                'estimasi_biaya' => 4000000,
                'nominal_komitmen' => 0, // Sudah tercakup pada rencana kerja rkKieMetro
                'ada_penginapan' => true,
                'dasar_penugasan' => 'Pelaksanaan KIE Masyarakat & Edukasi Cek KLIK di Kota Metro.',
                'status' => 'terjadwal',
                'persiapan_checklist' => [
                    'surat_tugas' => true,
                    'sppd' => true,
                    'konfirmasi_personel' => false,
                    'jadwal_keberangkatan' => false,
                ],
            ]
        );
        PersonelDinas::updateOrCreate(['dinas_luar_id' => $dlMetro->id, 'user_id' => $staffA->id], [
            'peran' => 'pic',
            'estimasi_biaya_personel' => 2000000,
            'status_konfirmasi' => 'dikonfirmasi',
        ]);
        PersonelDinas::updateOrCreate(['dinas_luar_id' => $dlMetro->id, 'user_id' => $staffB->id], [
            'peran' => 'anggota',
            'estimasi_biaya_personel' => 2000000,
            'status_konfirmasi' => 'terjadwal',
        ]);

        // 8b. Upcoming: Perjalanan Dinas Kabupaten Lampung Selatan (Staff C PIC + Staff D)
        $dlLamsel = DinasLuar::updateOrCreate(
            ['nama_kegiatan' => 'Layanan Informasi Publik & KIE', 'tujuan' => 'Kabupaten Lampung Selatan'],
            [
                'pic_user_id' => $staffC->id,
                'sub_kegiatan_id' => $subPpid->id,
                'tanggal_berangkat' => $today->copy()->addDays(5),
                'tanggal_pulang' => $today->copy()->addDays(6),
                'nomor_surat_tugas' => null,
                'status_surat_tugas' => 'menunggu_nomor',
                'status_sppd' => 'menunggu_terbit',
                'biaya_transportasi' => 800000,
                'biaya_uang_harian' => 1520000,
                'biaya_penginapan' => 1200000,
                'biaya_lainnya' => 180000,
                'estimasi_biaya' => 3700000,
                'nominal_komitmen' => 3700000,
                'ada_penginapan' => true,
                'dasar_penugasan' => 'Koordinasi PPID dan sosialisasi layanan pengaduan masyarakat di Kalianda.',
                'status' => 'menunggu_nomor_surat',
            ]
        );
        PersonelDinas::updateOrCreate(['dinas_luar_id' => $dlLamsel->id, 'user_id' => $staffC->id], [
            'peran' => 'pic',
            'estimasi_biaya_personel' => 1850000,
            'status_konfirmasi' => 'dikonfirmasi',
        ]);
        PersonelDinas::updateOrCreate(['dinas_luar_id' => $dlLamsel->id, 'user_id' => $staffD->id], [
            'peran' => 'anggota',
            'estimasi_biaya_personel' => 1850000,
            'status_konfirmasi' => 'terjadwal',
        ]);

        // 8c. Past Completed SPJ: Sosialisasi Masyarakat Kabupaten Pringsewu
        $dlPringsewu = DinasLuar::updateOrCreate(
            ['nama_kegiatan' => 'Sosialisasi Masyarakat', 'tujuan' => 'Kabupaten Pringsewu'],
            [
                'pic_user_id' => $staffA->id,
                'sub_kegiatan_id' => $subKie->id,
                'tanggal_berangkat' => $today->copy()->subDays(22),
                'tanggal_pulang' => $today->copy()->subDays(21),
                'nomor_surat_tugas' => 'ST-089/INF/DEMO/'.$tahun,
                'status_surat_tugas' => 'terbit',
                'link_surat_tugas' => 'https://drive.google.com/drive/folders/demo-st-pringsewu',
                'status_sppd' => 'terbit',
                'link_sppd' => 'https://drive.google.com/drive/folders/demo-sppd-pringsewu',
                'biaya_transportasi' => 700000,
                'biaya_uang_harian' => 1520000,
                'biaya_penginapan' => 0,
                'biaya_lainnya' => 180000,
                'estimasi_biaya' => 2400000,
                'nominal_komitmen' => 0,
                'ada_penginapan' => false,
                'status' => 'selesai',
            ]
        );
        PersonelDinas::updateOrCreate(['dinas_luar_id' => $dlPringsewu->id, 'user_id' => $staffA->id], [
            'peran' => 'pic',
            'estimasi_biaya_personel' => 1200000,
            'status_konfirmasi' => 'dikonfirmasi',
        ]);
        PersonelDinas::updateOrCreate(['dinas_luar_id' => $dlPringsewu->id, 'user_id' => $staffD->id], [
            'peran' => 'anggota',
            'estimasi_biaya_personel' => 1200000,
            'status_konfirmasi' => 'dikonfirmasi',
        ]);

        $spjPringsewu = KartuKendaliSpj::updateOrCreate(['dinas_luar_id' => $dlPringsewu->id], [
            'pic_user_id' => $staffA->id,
            'kode_spj' => 'SPJ-'.$today->format('Ym').'-PRW1',
            'tanggal_dibuat' => $today->copy()->subDays(20),
            'tenggat_spj' => $today->copy()->subDays(14),
            'chk_surat_tugas' => 'lengkap',
            'chk_sppd' => 'lengkap',
            'chk_transportasi' => 'lengkap',
            'chk_penginapan' => 'tidak_perlu',
            'chk_pengeluaran_riil' => 'lengkap',
            'chk_laporan_dokumentasi' => 'lengkap',
            'link_drive_laporan' => 'https://drive.google.com/drive/folders/demo-spj-pringsewu',
            'dana_diterima' => 2400000,
            'total_pengeluaran_riil' => 2280000,
            'realisasi_final' => 2280000,
            'catatan_staff' => 'Seluruh bukti lengkap dan telah diserahkan ke TU.',
            'status' => 'selesai_tu',
            'verified_by' => $adminKeu->id,
            'verified_at' => $today->copy()->subDays(15),
            'diserahkan_tu_at' => $today->copy()->subDays(15),
        ]);
        PengeluaranSpj::updateOrCreate(
            ['kartu_kendali_spj_id' => $spjPringsewu->id, 'jenis_pengeluaran' => 'BBM & Tol PP Bandar Lampung – Pringsewu'],
            ['user_id' => $staffA->id, 'nominal' => 680000, 'tanggal' => $today->copy()->subDays(21), 'link_bukti' => 'https://drive.google.com/drive/folders/demo-nota-prw']
        );
        PengeluaranSpj::updateOrCreate(
            ['kartu_kendali_spj_id' => $spjPringsewu->id, 'jenis_pengeluaran' => 'Uang Harian 2 Personel'],
            ['user_id' => $staffA->id, 'nominal' => 1600000, 'tanggal' => $today->copy()->subDays(21)]
        );

        // 8d. Past H+4 (Peringatan Kuning >3 hari kerja): KIE Kabupaten Lampung Barat
        $dlLamBar = DinasLuar::updateOrCreate(
            ['nama_kegiatan' => 'KIE Masyarakat', 'tujuan' => 'Kabupaten Lampung Barat'],
            [
                'pic_user_id' => $staffA->id,
                'sub_kegiatan_id' => $subKie->id,
                'tanggal_berangkat' => $today->copy()->subDays(7),
                'tanggal_pulang' => $today->copy()->subDays(6),
                'nomor_surat_tugas' => 'ST-094/INF/DEMO/'.$tahun,
                'status_surat_tugas' => 'terbit',
                'status_sppd' => 'terbit',
                'biaya_transportasi' => 1100000,
                'biaya_uang_harian' => 1520000,
                'biaya_penginapan' => 980000,
                'biaya_lainnya' => 200000,
                'estimasi_biaya' => 3800000,
                'nominal_komitmen' => 3800000,
                'ada_penginapan' => true,
                'status' => 'selesai',
            ]
        );
        PersonelDinas::updateOrCreate(['dinas_luar_id' => $dlLamBar->id, 'user_id' => $staffA->id], [
            'peran' => 'pic',
            'estimasi_biaya_personel' => 1900000,
            'status_konfirmasi' => 'dikonfirmasi',
        ]);
        PersonelDinas::updateOrCreate(['dinas_luar_id' => $dlLamBar->id, 'user_id' => $staffB->id], [
            'peran' => 'anggota',
            'estimasi_biaya_personel' => 1900000,
            'status_konfirmasi' => 'dikonfirmasi',
        ]);

        $spjLamBar = KartuKendaliSpj::updateOrCreate(['dinas_luar_id' => $dlLamBar->id], [
            'pic_user_id' => $staffA->id,
            'kode_spj' => 'SPJ-'.$today->format('Ym').'-LBR1',
            'tanggal_dibuat' => $today->copy()->subDays(5),
            'tenggat_spj' => $today->copy()->addDays(1),
            'chk_surat_tugas' => 'lengkap',
            'chk_sppd' => 'lengkap',
            'chk_transportasi' => 'lengkap',
            'chk_penginapan' => 'belum_lengkap',
            'chk_pengeluaran_riil' => 'lengkap',
            'chk_laporan_dokumentasi' => 'belum_lengkap',
            'link_drive_laporan' => 'https://drive.google.com/drive/folders/demo-spj-lambar',
            'dana_diterima' => 3800000,
            'total_pengeluaran_riil' => 2350000,
            'catatan_staff' => 'Bill hotel masih menunggu dikirim pihak penginapan.',
            'status' => 'dalam_proses',
        ]);
        PengeluaranSpj::updateOrCreate(
            ['kartu_kendali_spj_id' => $spjLamBar->id, 'jenis_pengeluaran' => 'BBM & Transportasi'],
            ['user_id' => $staffA->id, 'nominal' => 830000, 'tanggal' => $today->copy()->subDays(6), 'link_bukti' => 'https://drive.google.com/drive/folders/demo-nota-lbr']
        );
        PengeluaranSpj::updateOrCreate(
            ['kartu_kendali_spj_id' => $spjLamBar->id, 'jenis_pengeluaran' => 'Uang Harian'],
            ['user_id' => $staffA->id, 'nominal' => 1520000, 'tanggal' => $today->copy()->subDays(6)]
        );

        // 8e. Past Overdue (>5 hari kerja, Merah): Monitoring KIE Kabupaten Tanggamus
        $dlTanggamus = DinasLuar::updateOrCreate(
            ['nama_kegiatan' => 'Monitoring KIE & Edukasi', 'tujuan' => 'Kabupaten Tanggamus'],
            [
                'pic_user_id' => $staffA->id,
                'sub_kegiatan_id' => $subKie->id,
                'tanggal_berangkat' => $today->copy()->subDays(14),
                'tanggal_pulang' => $today->copy()->subDays(13),
                'nomor_surat_tugas' => 'ST-091/INF/DEMO/'.$tahun,
                'status_surat_tugas' => 'terbit',
                'status_sppd' => 'terbit',
                'biaya_transportasi' => 850000,
                'biaya_uang_harian' => 1520000,
                'biaya_penginapan' => 750000,
                'biaya_lainnya' => 0,
                'estimasi_biaya' => 3120000,
                'nominal_komitmen' => 3120000,
                'ada_penginapan' => true,
                'status' => 'selesai',
            ]
        );
        PersonelDinas::updateOrCreate(['dinas_luar_id' => $dlTanggamus->id, 'user_id' => $staffA->id], [
            'peran' => 'pic',
            'estimasi_biaya_personel' => 1560000,
            'status_konfirmasi' => 'dikonfirmasi',
        ]);
        PersonelDinas::updateOrCreate(['dinas_luar_id' => $dlTanggamus->id, 'user_id' => $staffE->id], [
            'peran' => 'anggota',
            'estimasi_biaya_personel' => 1560000,
            'status_konfirmasi' => 'dikonfirmasi',
        ]);

        KartuKendaliSpj::updateOrCreate(['dinas_luar_id' => $dlTanggamus->id], [
            'pic_user_id' => $staffA->id,
            'kode_spj' => 'SPJ-'.$today->format('Ym').'-TGM1',
            'tanggal_dibuat' => $today->copy()->subDays(12),
            'tenggat_spj' => $today->copy()->subDays(6),
            'chk_surat_tugas' => 'lengkap',
            'chk_sppd' => 'belum_lengkap',
            'chk_transportasi' => 'belum_lengkap',
            'chk_penginapan' => 'belum_lengkap',
            'chk_pengeluaran_riil' => 'belum_lengkap',
            'chk_laporan_dokumentasi' => 'belum_lengkap',
            'dana_diterima' => 3120000,
            'total_pengeluaran_riil' => 0,
            'status' => 'revisi_berkas',
            'catatan_revisi' => 'Mohon lengkapi scan SPPD berstempel dan lampirkan struk BBM asli di folder Google Drive tim.',
            'dokumen_revisi' => ['chk_sppd', 'chk_transportasi'],
            'tanggal_revisi' => $today->copy()->subDays(2),
        ]);

        // 9. Jadwal Piket Layanan Publik (untuk simulasi deteksi bentrok otomatis)
        JadwalPiket::updateOrCreate(['user_id' => $staffE->id, 'tanggal' => $today->copy()->addDays(2)], [
            'shift' => 'penuh',
            'lokasi_layanan' => 'Loket Layanan Publik / ULPK BBPOM Bandar Lampung',
            'keterangan' => 'Piket layanan informasi dan pengaduan masyarakat.',
        ]);
        JadwalPiket::updateOrCreate(['user_id' => $staffF->id, 'tanggal' => $today->copy()->addDays(5)], [
            'shift' => 'pagi',
            'lokasi_layanan' => 'Loket PPID BBPOM Bandar Lampung',
        ]);

        // 10. Notifikasi Demo untuk Staff A
        Notifikasi::updateOrCreate(
            ['user_id' => $staffA->id, 'tipe' => 'surat_tugas', 'referensi_tipe' => 'dinas_luar', 'referensi_id' => $dlMetro->id],
            [
                'judul' => 'Surat Tugas Sudah Tersedia',
                'pesan' => 'Nomor ST '.$dlMetro->nomor_surat_tugas.' telah diunggah untuk kegiatan KIE Masyarakat di Kota Metro.',
                'tautan' => '/dinas-luar/'.$dlMetro->id,
                'level' => 'info',
                'is_read' => false,
            ]
        );
        Notifikasi::updateOrCreate(
            ['user_id' => $staffA->id, 'tipe' => 'persiapan_dinas', 'referensi_tipe' => 'dinas_luar', 'referensi_id' => $dlMetro->id],
            [
                'judul' => 'Pengingat Persiapan Dinas',
                'pesan' => 'Anda dijadwalkan mengikuti kegiatan KIE Masyarakat di Kota Metro pada tanggal '.$dlMetro->tanggal_berangkat->translatedFormat('d F Y').'. Periksa ST, SPPD, dan konfirmasi personel.',
                'tautan' => '/dinas-luar/'.$dlMetro->id.'/persiapan',
                'level' => 'success',
                'is_read' => false,
            ]
        );
        Notifikasi::updateOrCreate(
            ['user_id' => $staffA->id, 'tipe' => 'spj_h3', 'referensi_tipe' => 'kartu_kendali_spj', 'referensi_id' => $spjLamBar->id],
            [
                'judul' => 'Batas SPJ H+3 Mendekat',
                'pesan' => 'SPJ KIE Masyarakat Kab. Lampung Barat belum lengkap (4/6 dokumen). Mohon segera lengkapi bill hotel dan laporan.',
                'tautan' => '/spj/'.$spjLamBar->id,
                'level' => 'warning',
                'is_read' => false,
            ]
        );

        // 11. Audit Log Awal
        AuditLog::firstOrCreate(
            ['tabel' => 'rencana_kerja', 'record_id' => $rkKieMetro->id, 'aksi' => 'seed_demo'],
            [
                'user_id' => $staffA->id,
                'keterangan' => 'Data simulasi awal modul Staf SIM-KENDALI INFOKOM dimuat.',
                'created_at' => now(),
            ]
        );
    }
}
