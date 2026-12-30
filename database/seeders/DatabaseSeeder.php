<?php

namespace Database\Seeders;

use App\Models\MakStruktur;
use App\Models\MasterKlasifikasiArsip;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seeder resmi & bersih untuk SIKOM.
     * Hanya memuat: 4 role, 2 akun awal (Staff & Admin Sistem),
     * 46 kode Klasifikasi Arsip resmi (OT, PM, HM), dan 211 baris Struktur MAK.
     * Tanpa data dummy/demo agar aman dijalankan dengan `php artisan migrate --seed`.
     */
    public function run(): void
    {
        // 1. Roles resmi
        $roleStaff = Role::updateOrCreate(['name' => 'staff'], [
            'display_name' => 'Staff',
            'description' => 'Mengelola rencana kerja, dinas luar, kartu kendali SPJ, dan rekap kegiatan.',
        ]);
        $roleKetua = Role::updateOrCreate(['name' => 'ketua_tim'], [
            'display_name' => 'Ketua Tim Infokom',
            'description' => 'Monitoring eksekutif, persetujuan rencana kerja & dinas luar, layanan publik, kendali SPJ, dan pemantauan anggaran.',
        ]);
        Role::updateOrCreate(['name' => 'admin_keuangan'], [
            'display_name' => 'Admin Keuangan Internal',
            'description' => 'Role disiapkan untuk tahap berikutnya (pagu, verifikasi SPJ & realisasi final).',
        ]);
        $roleAdminSistem = Role::updateOrCreate(['name' => 'admin_sistem'], [
            'display_name' => 'Admin Sistem',
            'description' => 'Mengelola akun, master data, jadwal petugas layanan publik, dan profil admin.',
        ]);

        // 2. Akun resmi awal (firstOrCreate agar password/profil yang sudah diubah tidak tertimpa)
        User::firstOrCreate(
            ['email' => 'staff@pom.go.id'],
            [
                'role_id' => $roleStaff->id,
                'sub_kegiatan_id' => null,
                'kode_pegawai' => 'STAF01',
                'nip' => '199401012020121001',
                'username' => 'salwa',
                'name' => 'Ardhia Salwa Indriani',
                'jabatan' => 'Staff',
                'unit_kerja' => 'BBPOM di Bandar Lampung - Tim Infokom',
                'telepon' => '0812-0000-0001',
                'preferensi_notifikasi' => ['jadwal_dinas' => true, 'pengingat_spj' => true, 'status_verifikasi' => true],
                'is_active' => true,
                'password' => Hash::make('staf12345'),
            ]
        );

        User::firstOrCreate(
            ['email' => 'admin.sistem@pom.go.id'],
            [
                'role_id' => $roleAdminSistem->id,
                'sub_kegiatan_id' => null,
                'kode_pegawai' => 'ADM01',
                'nip' => 'ADM-SISTEM-001',
                'username' => 'admin.sistem',
                'name' => 'Admin Sistem',
                'jabatan' => 'Admin Sistem',
                'unit_kerja' => 'BBPOM di Bandar Lampung - Tim Infokom',
                'preferensi_notifikasi' => ['jadwal_dinas' => true, 'pengingat_spj' => true, 'status_verifikasi' => true],
                'is_active' => true,
                'password' => Hash::make(env('SIKOM_ADMIN_PASSWORD', 'admin12345')),
            ]
        );

        User::firstOrCreate(
            ['email' => 'ketua.tim@pom.go.id'],
            [
                'role_id' => $roleKetua->id,
                'sub_kegiatan_id' => null,
                'kode_pegawai' => 'KT01',
                'nip' => '198504122010121002',
                'username' => 'ketua.tim',
                'name' => 'Ketua Tim 1 (Infokom)',
                'jabatan' => 'Ketua Tim Infokom',
                'unit_kerja' => 'BBPOM di Bandar Lampung - Tim Infokom',
                'telepon' => '0812-7890-1122',
                'preferensi_notifikasi' => ['jadwal_dinas' => true, 'pengingat_spj' => true, 'status_verifikasi' => true],
                'is_active' => true,
                'password' => Hash::make(env('SIKOM_KETUA_PASSWORD', 'ketua12345')),
            ]
        );

        // 3. Data resmi Klasifikasi Arsip BPOM (OT, HM, PM — Kepka BPOM No. 228/2023)
        $this->seedKlasifikasiArsip();

        // 4. Data resmi Struktur MAK (Kode_MAK.xlsx TA 2026)
        $this->seedMakStruktur();
    }

    private function seedKlasifikasiArsip(): void
    {
        $path = database_path('seeders/data/master_klasifikasi_arsip.json');
        if (! is_file($path)) {
            $this->command?->warn("File referensi tidak ditemukan: {$path}");

            return;
        }

        $rows = json_decode(file_get_contents($path), true);
        if (! is_array($rows)) {
            return;
        }

        DB::transaction(function () use ($rows): void {
            $idsByKode = [];

            foreach ($rows as $row) {
                $parentId = ! empty($row['parent_kode'])
                    ? ($idsByKode[$row['parent_kode']] ?? null)
                    : null;

                $record = MasterKlasifikasiArsip::updateOrCreate(
                    ['kode' => $row['kode']],
                    [
                        'kode_utama' => $row['kode_utama'],
                        'parent_id' => $parentId,
                        'level' => $row['level'],
                        'nama' => $row['nama'],
                        'uraian' => $row['uraian'] ?? null,
                        'kategori' => $row['kategori'] ?? null,
                        'sumber_dokumen' => $row['sumber_dokumen'] ?? null,
                        'is_active' => (bool) ($row['is_active'] ?? true),
                    ]
                );

                $idsByKode[$row['kode']] = $record->id;
            }

            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::statement('ALTER TABLE master_klasifikasi_arsip DROP CONSTRAINT IF EXISTS chk_klasifikasi_kode_utama');
                DB::statement("ALTER TABLE master_klasifikasi_arsip ADD CONSTRAINT chk_klasifikasi_kode_utama CHECK (kode_utama IN ('OT', 'PM', 'HM'))");
            }
        });
    }

    private function seedMakStruktur(): void
    {
        $path = database_path('seeders/data/mak_struktur.json');
        if (! is_file($path)) {
            $this->command?->warn("File referensi tidak ditemukan: {$path}");

            return;
        }

        $rows = json_decode(file_get_contents($path), true);
        if (! is_array($rows)) {
            return;
        }

        DB::transaction(function () use ($rows): void {
            $idsByKey = [];

            foreach ($rows as $row) {
                $tahun = (int) $row['tahun_anggaran'];
                $parentKey = ! empty($row['parent_kode_gabungan'])
                    ? $tahun.'|'.$row['parent_kode_gabungan']
                    : null;
                $parentId = $parentKey ? ($idsByKey[$parentKey] ?? null) : null;

                $record = MakStruktur::updateOrCreate(
                    [
                        'tahun_anggaran' => $tahun,
                        'kode_gabungan' => $row['kode_gabungan'],
                    ],
                    [
                        'parent_id' => $parentId,
                        'level' => $row['level'],
                        'kode' => $row['kode'],
                        'uraian' => $row['uraian'],
                        'pagu_awal' => $row['pagu_awal'],
                        'pagu_revisi' => $row['pagu_revisi'] ?? 0,
                        'lock_pagu' => $row['lock_pagu'] ?? 0,
                        'realisasi_lalu' => $row['realisasi_lalu'] ?? 0,
                        'realisasi_ini' => $row['realisasi_ini'] ?? 0,
                        'realisasi_sd' => $row['realisasi_sd'] ?? 0,
                        'sisa_anggaran' => $row['sisa_anggaran'] ?? 0,
                        'urutan' => $row['urutan'] ?? 0,
                        'is_active' => (bool) ($row['is_active'] ?? true),
                        'sumber_data' => $row['sumber_data'] ?? null,
                    ]
                );

                $idsByKey[$tahun.'|'.$row['kode_gabungan']] = $record->id;
            }
        });
    }
}
