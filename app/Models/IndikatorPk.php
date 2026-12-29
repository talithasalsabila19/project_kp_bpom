<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IndikatorPk extends Model
{
    protected $table = 'indikator_pk';

    protected $fillable = [
        'sub_kegiatan_id',
        'kode',
        'nama',
        'target_nilai',
        'satuan',
        'tahun',
        'target_deskripsi',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'tahun' => 'integer',
            'target_nilai' => 'decimal:2',
        ];
    }

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(SubKegiatan::class, 'sub_kegiatan_id');
    }

    public function getTargetDisplayAttribute(): string
    {
        if ($this->target_nilai === null) {
            return '-';
        }
        $num = (float) $this->target_nilai;

        return fmod($num, 1.0) === 0.0
            ? number_format($num, 0, ',', '.')
            : number_format($num, 2, ',', '.');
    }
}
