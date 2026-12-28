<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterKlasifikasiArsip extends Model
{
    protected $table = 'master_klasifikasi_arsip';

    protected $fillable = ['kode', 'nama', 'kategori', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
