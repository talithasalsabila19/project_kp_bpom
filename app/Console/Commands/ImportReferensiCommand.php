<?php

namespace App\Console\Commands;

use App\Models\MakStruktur;
use App\Models\MasterKlasifikasiArsip;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ImportReferensiCommand extends Command
{
    protected $signature = 'sikom:import-referensi {--force-clean-arsip : Hapus kode klasifikasi arsip lama sebelum impor resmi}';

    protected $description = 'Impor data resmi Klasifikasi Arsip (OT, PM, HM dari PDF Kepka BPOM 228/2023) dan Kode MAK (Kode_MAK.xlsx).';

    private const PDF_SOURCE = 'Klasifikasi_Arsip.pdf (Kepka BPOM No. 228 Tahun 2023)';
    private const EXCEL_SOURCE = 'Kode_MAK.xlsx (GLP039_LAPORAN REALISASI SUPER TA 2026)';

    public function handle(): int
    {
        $this->importKlasifikasiArsip();
        $this->importKodeMak();

        return self::SUCCESS;
    }

    private function importKlasifikasiArsip(): void
    {
        // Verbatim dari Kepka BPOM No. 228 Tahun 2023 (hanya OT, HM, PM)
        $tree = [
            // === OT (PDF hal. 8-9 / Lampiran hal. 5-6) ===
            ['kode' => 'OT', 'parent' => null, 'utama' => 'OT', 'level' => 1, 'nama' => 'Organisasi dan Tata Laksana', 'uraian' => 'Klasifikasi arsip fasilitatif bidang organisasi dan tata laksana.', 'kategori' => 'Fasilitatif'],
            ['kode' => 'OT.01', 'parent' => 'OT', 'utama' => 'OT', 'level' => 2, 'nama' => 'Kelembagaan/Organisasi', 'uraian' => null, 'kategori' => 'Fasilitatif'],
            ['kode' => 'OT.01.01', 'parent' => 'OT.01', 'utama' => 'OT', 'level' => 3, 'nama' => 'Analisis Kelembagaan', 'uraian' => 'Arsip atau rekaman kegiatan yang berkaitan dengan analisis dan evaluasi organisasi antara lain pembentukan, perubahan, dan pembubaran unit kerja.', 'kategori' => 'Fasilitatif'],
            ['kode' => 'OT.01.02', 'parent' => 'OT.01', 'utama' => 'OT', 'level' => 3, 'nama' => 'Evaluasi Kelembagaan', 'uraian' => 'Arsip atau rekaman kegiatan yang berkaitan dengan proses perubahan dan penyempurnaan organisasi.', 'kategori' => 'Fasilitatif'],
            ['kode' => 'OT.01.03', 'parent' => 'OT.01', 'utama' => 'OT', 'level' => 3, 'nama' => 'Reformasi Birokrasi', 'uraian' => 'Arsip atau rekaman kegiatan yang berkaitan dengan kegiatan perumusan, persiapan, pelaksanaan, monitoring dan evaluasi Reformasi Birokrasi di lingkungan Badan Pengawas Obat dan Makanan.', 'kategori' => 'Fasilitatif'],
            ['kode' => 'OT.02', 'parent' => 'OT', 'utama' => 'OT', 'level' => 2, 'nama' => 'Tata Laksana', 'uraian' => null, 'kategori' => 'Fasilitatif'],
            ['kode' => 'OT.02.01', 'parent' => 'OT.02', 'utama' => 'OT', 'level' => 3, 'nama' => 'Penyusunan Standar/ Pedoman/Prosedur Kerja/ Petunjuk Pelaksanaan/ Petunjuk Teknis', 'uraian' => 'Arsip atau rekaman kegiatan yang berkaitan dengan kegiatan penyusunan Standar/ pedoman/ prosedur kerja/petunjuk pelaksanaan/petunjuk teknis mulai dari rancangan awal sampai dengan rancangan akhir dan telaah hukum sampai dengan disahkannya.', 'kategori' => 'Fasilitatif'],
            ['kode' => 'OT.02.02', 'parent' => 'OT.02', 'utama' => 'OT', 'level' => 3, 'nama' => 'Monitoring dan Evaluasi SOP', 'uraian' => 'Arsip atau rekaman kegiatan yang berkaitan dengan monitoring dan evaluasi penerapan SOP/Prosedur Kerja di unit kerja.', 'kategori' => 'Fasilitatif'],
            ['kode' => 'OT.02.03', 'parent' => 'OT.02', 'utama' => 'OT', 'level' => 3, 'nama' => 'Sistem Manajemen Mutu', 'uraian' => 'Arsip atau rekaman kegiatan yang berkaitan dengan kegiatan penerapan sistem manajemen mutu, antara lain ISO 9001, ISO 270001, dan ISO 17025.', 'kategori' => 'Fasilitatif'],
            ['kode' => 'OT.03', 'parent' => 'OT', 'utama' => 'OT', 'level' => 2, 'nama' => 'Layanan Publik', 'uraian' => null, 'kategori' => 'Fasilitatif'],
            ['kode' => 'OT.03.01', 'parent' => 'OT.03', 'utama' => 'OT', 'level' => 3, 'nama' => 'Layanan Pengaduan Masyarakat', 'uraian' => null, 'kategori' => 'Fasilitatif'],
            ['kode' => 'OT.03.02', 'parent' => 'OT.03', 'utama' => 'OT', 'level' => 3, 'nama' => 'Layanan Komunikasi Informasi Edukasi', 'uraian' => null, 'kategori' => 'Fasilitatif'],
            ['kode' => 'OT.03.03', 'parent' => 'OT.03', 'utama' => 'OT', 'level' => 3, 'nama' => 'Layanan Informasi Publik', 'uraian' => null, 'kategori' => 'Fasilitatif'],
            ['kode' => 'OT.03.04', 'parent' => 'OT.03', 'utama' => 'OT', 'level' => 3, 'nama' => 'Pengembangan Layanan Publik', 'uraian' => null, 'kategori' => 'Fasilitatif'],

            // === HM (PDF hal. 19-22 / Lampiran hal. 16-19) ===
            ['kode' => 'HM', 'parent' => null, 'utama' => 'HM', 'level' => 1, 'nama' => 'Hubungan Masyarakat', 'uraian' => 'Klasifikasi arsip fasilitatif bidang hubungan masyarakat.', 'kategori' => 'Fasilitatif'],
            ['kode' => 'HM.01', 'parent' => 'HM', 'utama' => 'HM', 'level' => 2, 'nama' => 'Komunikasi dan Publikasi', 'uraian' => 'Arsip yang berkaitan dengan kegiatan penerangan terhadap masyarakat di bidang pengawasan obat dan makanan melalui kegiatan publikasi di Media Massa, Media online, dan Media sosial seperti wawancara, wartawan, siaran pers/ konferensi pers/press release termasuk tanggapan terhadap berita dan layanan informasi publik.', 'kategori' => 'Fasilitatif'],
            ['kode' => 'HM.02', 'parent' => 'HM', 'utama' => 'HM', 'level' => 2, 'nama' => 'Dengar Pendapat/ Hearing DPR terkait BPOM', 'uraian' => 'Arsip yang berkaitan dengan administrasi penyelenggaraan kegiatan dengar pendapat/ hearing dengan DPR meliputi bahan sidang kabinet, bahan RDP, bahan Rakor Tingkat Badan termasuk hasil rumusannya, bahan rapat terbatas dan pidato Kepala BPOM.', 'kategori' => 'Fasilitatif'],
            ['kode' => 'HM.03', 'parent' => 'HM', 'utama' => 'HM', 'level' => 2, 'nama' => 'Hubungan Antar Lembaga', 'uraian' => null, 'kategori' => 'Fasilitatif'],
            ['kode' => 'HM.03.01', 'parent' => 'HM.03', 'utama' => 'HM', 'level' => 3, 'nama' => 'Lembaga Negara', 'uraian' => 'Arsip yang berkaitan dengan kegiatan hubungan antar Kementerian/ Lembaga Negara dan Pemerintah Daerah.', 'kategori' => 'Fasilitatif'],
            ['kode' => 'HM.03.02', 'parent' => 'HM.03', 'utama' => 'HM', 'level' => 3, 'nama' => 'Perusahaan', 'uraian' => 'Arsip yang berkaitan dengan kegiatan hubungan antar lembaga dengan pihak perusahaan (BUMN, BUMD dan Swasta).', 'kategori' => 'Fasilitatif'],
            ['kode' => 'HM.03.03', 'parent' => 'HM.03', 'utama' => 'HM', 'level' => 3, 'nama' => 'Organisasi Kemasyarakatan', 'uraian' => 'Arsip yang berkaitan dengan kegiatan hubungan antar lembaga dengan organisasi kemasyarakatan (Organisasi Sosial, Lembaga Swadaya Masyarakat/ LSM).', 'kategori' => 'Fasilitatif'],
            ['kode' => 'HM.03.04', 'parent' => 'HM.03', 'utama' => 'HM', 'level' => 3, 'nama' => 'Perguruan Tinggi/ Sekolah', 'uraian' => 'Arsip yang berkaitan dengan kegiatan hubungan antar lembaga dengan perguruan tinggi/sekolah termasuk orientasi lapangan dan praktik kerja lapangan (PKL).', 'kategori' => 'Fasilitatif'],
            ['kode' => 'HM.03.05', 'parent' => 'HM.03', 'utama' => 'HM', 'level' => 3, 'nama' => 'Bakohumas', 'uraian' => 'Arsip yang berkaitan dengan kegiatan forum kehumasan (Badan Koordinasi Hubungan Masyarakat).', 'kategori' => 'Fasilitatif'],
            ['kode' => 'HM.04', 'parent' => 'HM', 'utama' => 'HM', 'level' => 2, 'nama' => 'Keprotokolan', 'uraian' => null, 'kategori' => 'Fasilitatif'],
            ['kode' => 'HM.04.01', 'parent' => 'HM.04', 'utama' => 'HM', 'level' => 3, 'nama' => 'Upacara/ Acara Kedinasan', 'uraian' => 'Arsip yang berkaitan dengan kegiatan protokoler termasuk upacara bendera, upacara hari besar, upacara pelantikan, upacara serah terima jabatan.', 'kategori' => 'Fasilitatif'],
            ['kode' => 'HM.04.02', 'parent' => 'HM.04', 'utama' => 'HM', 'level' => 3, 'nama' => 'Kunjungan Dinas Pimpinan Lembaga', 'uraian' => 'Arsip yang berkaitan dengan kegiatan kunjungan dinas dalam dan luar negeri yang dilakukan oleh pimpinan instansi/ pejabat lain dan pegawai.', 'kategori' => 'Fasilitatif'],
            ['kode' => 'HM.04.03', 'parent' => 'HM.04', 'utama' => 'HM', 'level' => 3, 'nama' => 'Agenda Pimpinan BPOM', 'uraian' => 'Arsip yang berkaitan dengan kegiatan perencanaan, penjadwalan dan pelaksanaan agenda pimpinan seperti agenda rapat pimpinan.', 'kategori' => 'Fasilitatif'],
            ['kode' => 'HM.05', 'parent' => 'HM', 'utama' => 'HM', 'level' => 2, 'nama' => 'Penyiapan Dokumen Substansi Teknis Pimpinan', 'uraian' => 'Arsip yang berkaitan dengan kegiatan penyiapan dokumen substansi teknis pimpinan.', 'kategori' => 'Fasilitatif'],
            ['kode' => 'HM.06', 'parent' => 'HM', 'utama' => 'HM', 'level' => 2, 'nama' => 'Dokumentasi Hasil Liputan Kegiatan BPOM', 'uraian' => 'Arsip yang berkaitan dengan kegiatan dokumentasi (peliputan, pemotretan dan shooting) kegiatan BPOM.', 'kategori' => 'Fasilitatif'],
            ['kode' => 'HM.07', 'parent' => 'HM', 'utama' => 'HM', 'level' => 2, 'nama' => 'Penerbitan dan Publikasi', 'uraian' => 'Arsip yang berkaitan dengan kegiatan penerbitan buletin/majalah/jurnal, mulai dari perencanaan sampai penyebaran.', 'kategori' => 'Fasilitatif'],
            ['kode' => 'HM.08', 'parent' => 'HM', 'utama' => 'HM', 'level' => 2, 'nama' => 'Pameran/Sayembara/Lomba, Festival, Pembuatan Spanduk, dan Iklan', 'uraian' => 'Arsip yang berkaitan dengan kegiatan penyelenggaraan pameran, sayembara, lomba, festival, pembuatan spanduk, leaflet, brosur, dan iklan.', 'kategori' => 'Fasilitatif'],
            ['kode' => 'HM.09', 'parent' => 'HM', 'utama' => 'HM', 'level' => 2, 'nama' => 'Penghargaan/Tanda Kenang-kenangan', 'uraian' => 'Arsip yang berkaitan dengan kegiatan pemberian penghargaan serta kenang-kenangan kepada instansi atau organisasi serta perseorangan yang memiliki jasa atau prestasi di bidang pengawasan obat dan makanan.', 'kategori' => 'Fasilitatif'],
            ['kode' => 'HM.10', 'parent' => 'HM', 'utama' => 'HM', 'level' => 2, 'nama' => 'Pemberian Ucapan', 'uraian' => 'Arsip yang berkaitan dengan pemberian ucapan selamat, ucapan terima kasih, ucapan bela sungkawa dan ucapan permohonan maaf.', 'kategori' => 'Fasilitatif'],
            ['kode' => 'HM.11', 'parent' => 'HM', 'utama' => 'HM', 'level' => 2, 'nama' => 'Pengelolaan Konten Website terkait berita aktual', 'uraian' => 'Arsip yang berkaitan dengan kegiatan pengelolaan konten website terkait berita aktual.', 'kategori' => 'Fasilitatif'],

            // === PM (PDF hal. 70-72 / Lampiran hal. 67-69) ===
            ['kode' => 'PM', 'parent' => null, 'utama' => 'PM', 'level' => 1, 'nama' => 'Pemberdayaan Masyarakat dan Pelaku Usaha', 'uraian' => 'Klasifikasi arsip substantif bidang pemberdayaan masyarakat dan pelaku usaha.', 'kategori' => 'Substantif'],
            ['kode' => 'PM.01', 'parent' => 'PM', 'utama' => 'PM', 'level' => 2, 'nama' => 'Pemberdayaan Masyarakat dan Pelaku Usaha Obat Tradisional, Suplemen Kesehatan dan Kosmetik', 'uraian' => null, 'kategori' => 'Substantif'],
            ['kode' => 'PM.01.01', 'parent' => 'PM.01', 'utama' => 'PM', 'level' => 3, 'nama' => 'Peningkatan Peran Pemerintah Daerah', 'uraian' => 'Arsip yang berkaitan dengan kegiatan peningkatan peran Pemerintah Daerah.', 'kategori' => 'Substantif'],
            ['kode' => 'PM.01.02', 'parent' => 'PM.01', 'utama' => 'PM', 'level' => 3, 'nama' => 'Pemberdayaan Komunitas Sosial dan Kemasyarakatan', 'uraian' => 'Arsip yang berkaitan dengan kegiatan pemberdayaan komunitas sosial dan kemasyarakatan.', 'kategori' => 'Substantif'],
            ['kode' => 'PM.01.03', 'parent' => 'PM.01', 'utama' => 'PM', 'level' => 3, 'nama' => 'Pendampingan Usaha Mikro Kecil dan Menengah Obat Tradisional, Obat Kuasi dan Suplemen Kesehatan', 'uraian' => 'Arsip yang berkaitan dengan kegiatan pendampingan usaha mikro kecil dan menengah obat tradisional, obat kuasi, dan suplemen kesehatan.', 'kategori' => 'Substantif'],
            ['kode' => 'PM.01.04', 'parent' => 'PM.01', 'utama' => 'PM', 'level' => 3, 'nama' => 'Pendampingan Pengembangan Bahan Alam Kosmetik', 'uraian' => 'Arsip yang berkaitan dengan kegiatan pendampingan pengembangan bahan alam kosmetik.', 'kategori' => 'Substantif'],
            ['kode' => 'PM.01.05', 'parent' => 'PM.01', 'utama' => 'PM', 'level' => 3, 'nama' => 'Pendampingan Usaha Mikro Kecil dan Menengah Kosmetik', 'uraian' => 'Arsip yang berkaitan dengan kegiatan pendampingan usaha mikro kecil dan menengah kosmetik.', 'kategori' => 'Substantif'],
            ['kode' => 'PM.02', 'parent' => 'PM', 'utama' => 'PM', 'level' => 2, 'nama' => 'Pemberdayaan Masyarakat dan Pelaku Usaha Pangan Olahan', 'uraian' => null, 'kategori' => 'Substantif'],
            ['kode' => 'PM.02.01', 'parent' => 'PM.02', 'utama' => 'PM', 'level' => 3, 'nama' => 'Advokasi Pangan', 'uraian' => 'Arsip yang berkaitan dengan kegiatan advokasi pangan di pemerintahan daerah, lintas sektor, komunitas pendidikan, ormas, dan asosiasi.', 'kategori' => 'Substantif'],
            ['kode' => 'PM.02.02', 'parent' => 'PM.02', 'utama' => 'PM', 'level' => 3, 'nama' => 'Asistensi Regulasi', 'uraian' => 'Arsip yang berkaitan dengan kegiatan asistensi regulasi pangan meliputi pembahasan kajian implementasi sertifikasi produksi pangan industri rumah tangga (SPP-IRT) dan pemberian pedoman NSPK untuk Perizinan Berusaha IRTP.', 'kategori' => 'Substantif'],
            ['kode' => 'PM.02.03', 'parent' => 'PM.02', 'utama' => 'PM', 'level' => 3, 'nama' => 'Pendampingan Usaha', 'uraian' => 'Arsip yang berkaitan dengan pendampingan UMKM dan usaha ritel.', 'kategori' => 'Substantif'],
            ['kode' => 'PM.02.04', 'parent' => 'PM.02', 'utama' => 'PM', 'level' => 3, 'nama' => 'Peningkatan Kapasitas Pengetahuan, Sikap, Perilaku, dan Keterampilan Keamanan Pangan', 'uraian' => 'Arsip yang berkaitan dengan kegiatan pengembangan bimtek dan pelatihan, sosialisasi, produk informasi keamanan pangan, dan aplikasi keamanan pangan.', 'kategori' => 'Substantif'],
        ];

        DB::transaction(function () use ($tree): void {
            if ($this->option('force-clean-arsip')) {
                DB::table('rencana_kerja')->update(['klasifikasi_arsip_id' => null]);
                DB::table('sub_kegiatan')->update(['klasifikasi_arsip_id' => null]);
                DB::table('master_klasifikasi_arsip')->delete();
                $this->warn('Kode klasifikasi arsip lama telah dibersihkan.');
            }

            $idsByCode = [];
            foreach ($tree as $item) {
                $parentId = $item['parent'] ? ($idsByCode[$item['parent']] ?? null) : null;
                $record = MasterKlasifikasiArsip::updateOrCreate(
                    ['kode' => $item['kode']],
                    [
                        'kode_utama' => $item['utama'],
                        'parent_id' => $parentId,
                        'level' => $item['level'],
                        'nama' => $item['nama'],
                        'uraian' => $item['uraian'],
                        'kategori' => $item['kategori'],
                        'sumber_dokumen' => self::PDF_SOURCE,
                        'is_active' => true,
                    ]
                );
                $idsByCode[$item['kode']] = $record->id;
            }

            // Pasang PostgreSQL CHECK constraint agar hanya OT, PM, HM yang sah
            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::statement('ALTER TABLE master_klasifikasi_arsip DROP CONSTRAINT IF EXISTS chk_klasifikasi_kode_utama');
                DB::statement("ALTER TABLE master_klasifikasi_arsip ADD CONSTRAINT chk_klasifikasi_kode_utama CHECK (kode_utama IN ('OT', 'PM', 'HM'))");
            }
        });

        $this->info('Klasifikasi Arsip resmi (OT, HM, PM): ' . count($tree) . ' entri berhasil diimpor.');
    }

    private function importKodeMak(): void
    {
        $path = base_path('INFOKOM/Data_Referensi/Kode_MAK.xlsx');
        if (! is_file($path)) {
            $this->error("File Excel tidak ditemukan: {$path}");

            return;
        }

        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getSheet(0);
        $rows = $sheet->toArray(null, true, true, true);
        $tahun = 2026;

        $parseMoney = static function (mixed $value): float {
            if ($value === null) {
                return 0.0;
            }
            $clean = str_replace([',', ' ', 'Rp'], '', trim((string) $value));

            return is_numeric($clean) ? (float) $clean : 0.0;
        };

        $imported = 0;

        DB::transaction(function () use ($rows, $tahun, $parseMoney, &$imported): void {
            $stack = []; // level => MakStruktur
            $urutan = 0;

            foreach ($rows as $rIdx => $row) {
                if ($rIdx <= 9) {
                    continue;
                }

                $b = trim((string) ($row['B'] ?? ''));
                $c = trim((string) ($row['C'] ?? ''));
                $d = trim((string) ($row['D'] ?? ''));
                $e = trim((string) ($row['E'] ?? ''));
                $f = trim((string) ($row['F'] ?? ''));
                $g = trim((string) ($row['G'] ?? ''));
                $h = trim((string) ($row['H'] ?? ''));
                $j = trim((string) ($row['J'] ?? ''));
                $k = trim((string) ($row['K'] ?? ''));
                $l = trim((string) ($row['L'] ?? ''));
                $m = trim((string) ($row['M'] ?? ''));
                $n = trim((string) ($row['N'] ?? ''));

                if ($b !== '' && str_starts_with($b, '*Lock Pagu')) {
                    continue;
                }

                $level = null;
                $kode = null;
                $uraian = null;
                $parentLevel = null;

                if ($b !== '' && $d !== '') {
                    $level = 'program';
                    $kode = $b;
                    $uraian = $d;
                    $parentLevel = null;
                } elseif ($c !== '' && ! str_contains($c, '.')) {
                    $level = 'kegiatan';
                    $kode = $c;
                    $uraian = $g;
                    $parentLevel = 'program';
                } elseif ($c !== '' && str_contains($c, '.')) {
                    $level = 'output_ro';
                    $kode = $c;
                    $uraian = $k;
                    $parentLevel = 'kegiatan';
                } elseif ($e !== '') {
                    $level = 'komponen';
                    $kode = $e;
                    $uraian = $j;
                    $parentLevel = 'output_ro';
                } elseif ($f !== '') {
                    $level = 'subkomponen';
                    $kode = $f;
                    $uraian = $l;
                    $parentLevel = 'komponen';
                } elseif ($h !== '') {
                    $level = 'akun';
                    $kode = $h;
                    $uraian = $m;
                    $parentLevel = 'subkomponen';
                } elseif ($n !== '') {
                    $level = 'item';
                    if (preg_match('/^(\d+)\.\s*(.+)$/', $n, $matches)) {
                        $kode = $matches[1];
                        $uraian = trim($matches[2]);
                    } else {
                        $kode = 'ITEM-' . $rIdx;
                        $uraian = $n;
                    }
                    $parentLevel = 'akun';
                } else {
                    continue;
                }

                $parent = $parentLevel ? ($stack[$parentLevel] ?? null) : null;
                $kodeGabungan = $parent ? "{$parent->kode_gabungan}.{$kode}" : $kode;

                $paguRevisi = $parseMoney($row['Q'] ?? 0);
                $lockPagu = $parseMoney($row['S'] ?? 0);
                $realisasiLalu = $parseMoney($row['W'] ?? 0);
                $realisasiIni = $parseMoney($row['X'] ?? 0);
                $realisasiSd = $parseMoney(($row['Z'] ?? null) !== null && trim((string) $row['Z']) !== '' ? $row['Z'] : ($row['Y'] ?? 0));
                $sisa = $parseMoney(($row['AE'] ?? null) !== null && trim((string) $row['AE']) !== '' ? $row['AE'] : ($row['AD'] ?? 0));

                $urutan++;
                $node = MakStruktur::updateOrCreate(
                    [
                        'tahun_anggaran' => $tahun,
                        'kode_gabungan' => $kodeGabungan,
                    ],
                    [
                        'parent_id' => $parent?->id,
                        'level' => $level,
                        'kode' => $kode,
                        'uraian' => $uraian,
                        'pagu_awal' => null, // Tidak tercantum terpisah di Excel
                        'pagu_revisi' => $paguRevisi,
                        'lock_pagu' => $lockPagu,
                        'realisasi_lalu' => $realisasiLalu,
                        'realisasi_ini' => $realisasiIni,
                        'realisasi_sd' => $realisasiSd,
                        'sisa_anggaran' => $sisa,
                        'urutan' => $urutan,
                        'is_active' => true,
                        'sumber_data' => self::EXCEL_SOURCE,
                    ]
                );

                $stack[$level] = $node;
                $imported++;
            }
        });

        $this->info("Struktur MAK & Anggaran TA {$tahun}: {$imported} baris hierarki berhasil diimpor.");
    }
}
