<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaguSubKegiatan extends Model
{
    protected $table = 'pagu_sub_kegiatan';

    protected $fillable = [
        'sub_kegiatan_id',
        'tahun',
        'pagu_awal',
        'dana_terikat',
        'realisasi',
        'keterangan',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'pagu_awal' => 'decimal:2',
            'dana_terikat' => 'decimal:2',
            'realisasi' => 'decimal:2',
        ];
    }

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(SubKegiatan::class, 'sub_kegiatan_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getSisaPaguAttribute(): float
    {
        return max(0, (float) $this->pagu_awal - ((float) $this->dana_terikat + (float) $this->realisasi));
    }

    public function getSisaPaguRawAttribute(): float
    {
        return (float) $this->pagu_awal - ((float) $this->dana_terikat + (float) $this->realisasi);
    }

    public function getPersentaseSerapanAttribute(): float
    {
        if ((float) $this->pagu_awal <= 0) {
            return 0.0;
        }
        return round((((float) $this->dana_terikat + (float) $this->realisasi) / (float) $this->pagu_awal) * 100, 1);
    }
}
