<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MasterKlasifikasiArsip extends Model
{
    public const ALLOWED_ROOT_CODES = ['OT', 'PM', 'HM'];

    protected $table = 'master_klasifikasi_arsip';

    protected $fillable = [
        'kode_utama',
        'parent_id',
        'level',
        'kode',
        'nama',
        'uraian',
        'kategori',
        'sumber_dokumen',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('kode');
    }

    public function subKegiatan(): HasMany
    {
        return $this->hasMany(SubKegiatan::class, 'klasifikasi_arsip_id');
    }
}
