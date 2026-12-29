<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Perluasan master_klasifikasi_arsip (hanya OT, PM, HM untuk kode resmi SIKOM)
        Schema::table('master_klasifikasi_arsip', function (Blueprint $table): void {
            $table->string('kode_utama', 10)->nullable()->after('id');
            $table->foreignId('parent_id')->nullable()->after('kode_utama')
                ->constrained('master_klasifikasi_arsip')->nullOnDelete();
            $table->smallInteger('level')->default(3)->after('parent_id');
            $table->text('uraian')->nullable()->after('nama');
            $table->string('sumber_dokumen', 150)->nullable()->after('kategori');
            $table->index(['kode_utama', 'level', 'is_active']);
        });

        // 2. Perluasan sub_kegiatan (hierarki & FK klasifikasi arsip)
        Schema::table('sub_kegiatan', function (Blueprint $table): void {
            $table->foreignId('parent_id')->nullable()->after('id')
                ->constrained('sub_kegiatan')->nullOnDelete();
            $table->foreignId('klasifikasi_arsip_id')->nullable()->after('deskripsi')
                ->constrained('master_klasifikasi_arsip')->nullOnDelete();
            $table->index('klasifikasi_arsip_id');
        });

        // 3. Perluasan indikator_pk (tambah target_nilai & satuan)
        Schema::table('indikator_pk', function (Blueprint $table): void {
            $table->decimal('target_nilai', 12, 2)->nullable()->after('nama');
            $table->string('satuan', 50)->nullable()->after('target_nilai');
        });

        // 4. Tabel hierarki MAK & Struktur Anggaran (dari Kode_MAK.xlsx + pengelolaan revisi)
        Schema::create('mak_struktur', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')->nullable()
                ->constrained('mak_struktur')->cascadeOnDelete();
            $table->smallInteger('tahun_anggaran');
            $table->string('level', 30); // program, kegiatan, output_ro, komponen, subkomponen, akun, item
            $table->string('kode', 60);
            $table->string('kode_gabungan', 255);
            $table->text('uraian');
            $table->decimal('pagu_awal', 15, 2)->nullable();
            $table->decimal('pagu_revisi', 15, 2)->default(0);
            $table->decimal('lock_pagu', 15, 2)->default(0);
            $table->decimal('realisasi_lalu', 15, 2)->default(0);
            $table->decimal('realisasi_ini', 15, 2)->default(0);
            $table->decimal('realisasi_sd', 15, 2)->default(0);
            $table->decimal('sisa_anggaran', 15, 2)->default(0);
            $table->integer('urutan')->default(0);
            $table->boolean('is_active')->default(true);
            $table->string('sumber_data', 150)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tahun_anggaran', 'kode_gabungan']);
            $table->index(['tahun_anggaran', 'level', 'is_active']);
            $table->index(['parent_id', 'urutan']);
            $table->index('kode');
        });

        Schema::create('mak_revisi_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('mak_struktur_id')->constrained('mak_struktur')->cascadeOnDelete();
            $table->decimal('pagu_lama', 15, 2)->default(0);
            $table->decimal('pagu_baru', 15, 2)->default(0);
            $table->text('alasan')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['mak_struktur_id', 'created_at']);
        });

        // 5. Tabel Jadwal Petugas Layanan Publik (Tatap Muka, CMB, MPP) + Petugas + Riwayat
        Schema::create('jadwal_layanan_publik', function (Blueprint $table): void {
            $table->id();
            $table->string('jenis_layanan', 30); // tatap_muka, cmb, mpp
            $table->string('lokasi_mpp', 100)->nullable(); // MPP Bandar Lampung, MPP Metro, MPP Lampung Selatan, MPP Lampung Tengah
            $table->date('tanggal');
            $table->string('periode_label', 80)->nullable();
            $table->string('shift_label', 60)->default('08:00–16:00 WIB');
            $table->text('keterangan')->nullable();
            $table->string('status', 30)->default('terjadwal'); // terjadwal, diganti_petugas, selesai, dibatalkan
            $table->boolean('sync_to_kalender')->default(true);
            $table->string('sync_status', 30)->default('belum_sinkron'); // belum_sinkron, tersinkron, gagal
            $table->timestamp('synced_at')->nullable();
            $table->text('sync_message')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['jenis_layanan', 'tanggal']);
            $table->index(['jenis_layanan', 'lokasi_mpp']);
            $table->index('status');
        });

        Schema::create('jadwal_layanan_petugas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('jadwal_layanan_id')->constrained('jadwal_layanan_publik')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('peran_petugas', 20); // utama, cadangan
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();

            $table->unique(['jadwal_layanan_id', 'user_id', 'peran_petugas'], 'jadwal_petugas_unique');
            $table->index(['user_id', 'peran_petugas']);
        });

        Schema::create('jadwal_layanan_riwayat', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('jadwal_layanan_id')->nullable()
                ->constrained('jadwal_layanan_publik')->nullOnDelete();
            $table->string('jenis_layanan', 30);
            $table->string('aksi', 40); // dibuat, diubah, ganti_petugas, status_diubah, dihapus
            $table->json('data_lama')->nullable();
            $table->json('data_baru')->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['jenis_layanan', 'created_at']);
            $table->index(['jadwal_layanan_id', 'created_at']);
        });

        // 6. Tambah FK opsional pada jadwal_piket agar terhubung ke sumber layanan publik
        Schema::table('jadwal_piket', function (Blueprint $table): void {
            $table->foreignId('jadwal_layanan_id')->nullable()->after('user_id')
                ->constrained('jadwal_layanan_publik')->nullOnDelete();
            $table->string('sumber', 30)->default('manual')->after('lokasi_layanan');
            $table->index('jadwal_layanan_id');
        });
    }

    public function down(): void
    {
        Schema::table('jadwal_piket', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('jadwal_layanan_id');
            $table->dropColumn('sumber');
        });

        Schema::dropIfExists('jadwal_layanan_riwayat');
        Schema::dropIfExists('jadwal_layanan_petugas');
        Schema::dropIfExists('jadwal_layanan_publik');
        Schema::dropIfExists('mak_revisi_logs');
        Schema::dropIfExists('mak_struktur');

        Schema::table('indikator_pk', function (Blueprint $table): void {
            $table->dropColumn(['target_nilai', 'satuan']);
        });

        Schema::table('sub_kegiatan', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('parent_id');
            $table->dropConstrainedForeignId('klasifikasi_arsip_id');
        });

        Schema::table('master_klasifikasi_arsip', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('parent_id');
            $table->dropColumn(['kode_utama', 'level', 'uraian', 'sumber_dokumen']);
        });
    }
};
