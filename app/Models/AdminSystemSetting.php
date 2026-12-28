<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminSystemSetting extends Model
{
    protected $table = 'admin_system_settings';

    protected $fillable = [
        'nama_instansi',
        'nama_aplikasi',
        'logo_url',
        'tahun_anggaran_aktif',
        'format_nomor_dokumen',
    ];

    protected function casts(): array
    {
        return [
            'tahun_anggaran_aktif' => 'integer',
        ];
    }
}
