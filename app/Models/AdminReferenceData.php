<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminReferenceData extends Model
{
    protected $table = 'admin_reference_data';

    protected $fillable = [
        'jenis',
        'kode',
        'nama',
        'keterangan',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
