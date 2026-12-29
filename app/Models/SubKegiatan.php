<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubKegiatan extends Model
{
    protected $table = 'sub_kegiatan';

    protected $fillable = [
        'parent_id',
        'kode',
        'nama',
        'deskripsi',
        'klasifikasi_arsip_id',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('kode');
    }

    public function klasifikasiArsip(): BelongsTo
    {
        return $this->belongsTo(MasterKlasifikasiArsip::class, 'klasifikasi_arsip_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'sub_kegiatan_id');
    }

    public function indikatorPk(): HasMany
    {
        return $this->hasMany(IndikatorPk::class, 'sub_kegiatan_id');
    }

    public function pagu(): HasMany
    {
        return $this->hasMany(PaguSubKegiatan::class, 'sub_kegiatan_id');
    }

    public function paguTahun(int $tahun): ?PaguSubKegiatan
    {
        return $this->pagu()->where('tahun', $tahun)->first();
    }

    public function rencanaKerja(): HasMany
    {
        return $this->hasMany(RencanaKerja::class, 'sub_kegiatan_id');
    }

    public function dinasLuar(): HasMany
    {
        return $this->hasMany(DinasLuar::class, 'sub_kegiatan_id');
    }
}
