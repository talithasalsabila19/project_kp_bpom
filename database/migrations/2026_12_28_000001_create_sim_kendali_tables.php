<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('indikator_pk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sub_kegiatan_id')->nullable()->constrained('sub_kegiatan')->nullOnDelete();
            $table->string('kode', 40)->unique();
            $table->string('nama', 255);
            $table->smallInteger('tahun')->default(2027);
            $table->text('target_deskripsi')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tahun', 'sub_kegiatan_id']);
        });

        Schema::create('master_klasifikasi_arsip', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 40)->unique();
            $table->string('nama', 255);
            $table->string('kategori', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('pagu_sub_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sub_kegiatan_id')->constrained('sub_kegiatan')->cascadeOnDelete();
            $table->smallInteger('tahun');
            $table->decimal('pagu_awal', 15, 2)->default(0);
            $table->decimal('dana_terikat', 15, 2)->default(0);
            $table->decimal('realisasi', 15, 2)->default(0);
            $table->text('keterangan')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['sub_kegiatan_id', 'tahun']);
            $table->index('tahun');
        });

        Schema::create('rencana_kerja', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('sub_kegiatan_id')->constrained('sub_kegiatan')->restrictOnDelete();
            $table->foreignId('indikator_pk_id')->nullable()->constrained('indikator_pk')->nullOnDelete();
            $table->foreignId('klasifikasi_arsip_id')->nullable()->constrained('master_klasifikasi_arsip')->nullOnDelete();
            $table->string('nama_kegiatan', 255);
            $table->text('deskripsi')->nullable();
            $table->string('jenis_periode', 20); // mingguan, bulanan, triwulanan
            $table->smallInteger('tahun');
            $table->smallInteger('minggu_ke')->nullable();
            $table->smallInteger('bulan_ke')->nullable();
            $table->smallInteger('triwulan')->nullable(); // 1..4
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->decimal('estimasi_anggaran', 15, 2)->default(0);
            $table->decimal('nominal_komitmen', 15, 2)->default(0);
            $table->text('keterangan_anggaran')->nullable();
            $table->boolean('butuh_dinas_luar')->default(false);
            $table->string('status_dokumen', 30)->default('draft'); // draft, diajukan, terkunci
            $table->string('status_progres', 30)->default('belum_mulai'); // belum_mulai, berjalan, selesai, tertunda
            $table->smallInteger('progres_persen')->default(0);
            $table->text('link_bukti_dukung')->nullable();
            $table->text('keterangan_dokumen')->nullable();
            $table->text('catatan_pimpinan')->nullable();
            $table->boolean('is_locked')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'tahun', 'status_progres']);
            $table->index(['sub_kegiatan_id', 'tahun']);
            $table->index(['triwulan', 'bulan_ke']);
            $table->index('status_dokumen');
        });

        Schema::create('dinas_luar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rencana_kerja_id')->nullable()->constrained('rencana_kerja')->nullOnDelete();
            $table->foreignId('pic_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('sub_kegiatan_id')->constrained('sub_kegiatan')->restrictOnDelete();
            $table->string('nama_kegiatan', 255);
            $table->string('tujuan', 150);
            $table->date('tanggal_berangkat');
            $table->date('tanggal_pulang');
            $table->string('nomor_surat_tugas', 120)->nullable();
            $table->string('status_surat_tugas', 30)->default('menunggu_nomor'); // belum_ada, menunggu_nomor, terbit
            $table->text('link_surat_tugas')->nullable();
            $table->string('status_sppd', 30)->default('menunggu_terbit'); // belum_ada, menunggu_terbit, terbit
            $table->text('link_sppd')->nullable();
            $table->decimal('biaya_transportasi', 15, 2)->default(0);
            $table->decimal('biaya_uang_harian', 15, 2)->default(0);
            $table->decimal('biaya_penginapan', 15, 2)->default(0);
            $table->decimal('biaya_lainnya', 15, 2)->default(0);
            $table->decimal('estimasi_biaya', 15, 2)->default(0);
            $table->decimal('nominal_komitmen', 15, 2)->default(0);
            $table->boolean('ada_penginapan')->default(false);
            $table->text('dasar_penugasan')->nullable();
            $table->string('status', 30)->default('draft'); // draft, menunggu_nomor_surat, terjadwal, berlangsung, selesai, dibatalkan
            $table->boolean('ada_bentrok')->default(false);
            $table->text('catatan_bentrok')->nullable();
            $table->json('persiapan_checklist')->nullable();
            $table->timestamps();

            $table->index(['tanggal_berangkat', 'tanggal_pulang']);
            $table->index(['pic_user_id', 'status']);
            $table->index('sub_kegiatan_id');
        });

        Schema::create('personel_dinas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dinas_luar_id')->constrained('dinas_luar')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('peran', 20)->default('anggota'); // pic, anggota
            $table->decimal('estimasi_biaya_personel', 15, 2)->default(0);
            $table->string('status_konfirmasi', 30)->default('terjadwal'); // terjadwal, dikonfirmasi, berhalangan
            $table->timestamps();

            $table->unique(['dinas_luar_id', 'user_id']);
            $table->index('user_id');
        });

        Schema::create('jadwal_piket', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('shift', 20)->default('penuh'); // pagi, siang, penuh
            $table->string('lokasi_layanan', 150)->default('Layanan Publik / PPID BBPOM Bandar Lampung');
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'tanggal']);
            $table->index('tanggal');
        });

        Schema::create('kartu_kendali_spj', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dinas_luar_id')->unique()->constrained('dinas_luar')->cascadeOnDelete();
            $table->foreignId('pic_user_id')->constrained('users')->restrictOnDelete();
            $table->string('kode_spj', 50)->unique();
            $table->date('tanggal_dibuat');
            $table->date('tenggat_spj');
            $table->string('chk_surat_tugas', 20)->default('belum_lengkap');
            $table->string('chk_sppd', 20)->default('belum_lengkap');
            $table->string('chk_transportasi', 20)->default('belum_lengkap');
            $table->string('chk_penginapan', 20)->default('belum_lengkap'); // belum_lengkap, lengkap, tidak_perlu
            $table->string('chk_pengeluaran_riil', 20)->default('belum_lengkap');
            $table->string('chk_laporan_dokumentasi', 20)->default('belum_lengkap');
            $table->text('link_drive_laporan')->nullable();
            $table->decimal('dana_diterima', 15, 2)->default(0);
            $table->decimal('total_pengeluaran_riil', 15, 2)->default(0);
            $table->decimal('realisasi_final', 15, 2)->nullable();
            $table->text('catatan_staff')->nullable();
            $table->string('status', 30)->default('menunggu_kelengkapan'); // menunggu_kelengkapan, dalam_proses, menunggu_verifikasi, revisi_berkas, selesai_tu
            $table->text('catatan_revisi')->nullable();
            $table->json('dokumen_revisi')->nullable();
            $table->timestamp('tanggal_revisi')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('diserahkan_tu_at')->nullable();
            $table->timestamps();

            $table->index(['pic_user_id', 'status']);
            $table->index('tenggat_spj');
        });

        Schema::create('pengeluaran_spj', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kartu_kendali_spj_id')->constrained('kartu_kendali_spj')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('jenis_pengeluaran', 120);
            $table->decimal('nominal', 15, 2);
            $table->date('tanggal');
            $table->text('keterangan')->nullable();
            $table->text('link_bukti')->nullable();
            $table->timestamps();

            $table->index('kartu_kendali_spj_id');
        });

        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('tipe', 40); // persiapan_dinas, surat_tugas, perubahan_jadwal, spj_h3, spj_overdue, spj_revisi, rencana_kerja, sistem
            $table->string('judul', 200);
            $table->text('pesan');
            $table->string('tautan', 255)->nullable();
            $table->string('referensi_tipe', 50)->nullable();
            $table->unsignedBigInteger('referensi_id')->nullable();
            $table->string('level', 20)->default('info'); // info, success, warning, danger
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'is_read']);
            $table->index(['referensi_tipe', 'referensi_id']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi', 80);
            $table->string('tabel', 80);
            $table->unsignedBigInteger('record_id')->nullable();
            $table->json('data_lama')->nullable();
            $table->json('data_baru')->nullable();
            $table->text('keterangan')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['tabel', 'record_id']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('notifikasi');
        Schema::dropIfExists('pengeluaran_spj');
        Schema::dropIfExists('kartu_kendali_spj');
        Schema::dropIfExists('jadwal_piket');
        Schema::dropIfExists('personel_dinas');
        Schema::dropIfExists('dinas_luar');
        Schema::dropIfExists('rencana_kerja');
        Schema::dropIfExists('pagu_sub_kegiatan');
        Schema::dropIfExists('master_klasifikasi_arsip');
        Schema::dropIfExists('indikator_pk');
    }
};
