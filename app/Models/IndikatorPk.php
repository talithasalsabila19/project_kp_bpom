<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IndikatorPk extends Model
{
    protected $table = 'indikator_pk';

    protected $fillable = ['sub_kegiatan_id', 'kode', 'nama', 'tahun', 'target_deskripsi', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'tahun' => 'integer'];
    }

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(SubKegiatan::class, 'sub_kegiatan_id');
    }
}
