<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $timestamp = now();

        DB::table('roles')->updateOrInsert(
            ['name' => 'admin_sistem'],
            [
                'display_name' => 'Admin Sistem',
                'description' => 'Mengelola akun, master data, konfigurasi, dan monitoring sistem.',
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ],
        );

        Schema::create('admin_reference_data', function (Blueprint $table): void {
            $table->id();
            $table->string('jenis', 40);
            $table->string('kode', 50);
            $table->string('nama', 200);
            $table->text('keterangan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['jenis', 'kode']);
            $table->index(['jenis', 'is_active']);
        });

        Schema::create('admin_system_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_instansi', 200)->default('BBPOM di Bandar Lampung');
            $table->string('nama_aplikasi', 150)->default('SIM-KENDALI INFOKOM');
            $table->string('logo_url', 500)->nullable();
            $table->unsignedSmallInteger('tahun_anggaran_aktif');
            $table->string('format_nomor_dokumen', 150)->default('{jenis}/{nomor}/{unit}/{tahun}');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_system_settings');
        Schema::dropIfExists('admin_reference_data');

        DB::table('roles')
            ->where('name', 'admin_sistem')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('users')
                    ->whereColumn('users.role_id', 'roles.id');
            })
            ->delete();
    }
};
