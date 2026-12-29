<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MakStruktur extends Model
{
    public const LEVELS = [
        'program' => 'Program',
        'kegiatan' => 'Kegiatan',
        'output_ro' => 'Output / RO',
        'komponen' => 'Komponen',
        'subkomponen' => 'Sub-Komponen',
        'akun' => 'Akun MAK (6 Digit)',
        'item' => 'Item Belanja',
    ];

    public const LEVEL_DEPTH = [
        'program' => 0,
        'kegiatan' => 1,
        'output_ro' => 2,
        'komponen' => 3,
        'subkomponen' => 4,
        'akun' => 5,
        'item' => 6,
    ];

    protected $table = 'mak_struktur';

    protected $fillable = [
        'parent_id',
        'tahun_anggaran',
        'level',
        'kode',
        'kode_gabungan',
        'uraian',
        'pagu_awal',
        'pagu_revisi',
        'lock_pagu',
        'realisasi_lalu',
        'realisasi_ini',
        'realisasi_sd',
        'sisa_anggaran',
        'urutan',
        'is_active',
        'sumber_data',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'tahun_anggaran' => 'integer',
            'pagu_awal' => 'decimal:2',
            'pagu_revisi' => 'decimal:2',
            'lock_pagu' => 'decimal:2',
            'realisasi_lalu' => 'decimal:2',
            'realisasi_ini' => 'decimal:2',
            'realisasi_sd' => 'decimal:2',
            'sisa_anggaran' => 'decimal:2',
            'urutan' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('urutan')->orderBy('id');
    }

    public function revisiLogs(): HasMany
    {
        return $this->hasMany(MakRevisiLog::class, 'mak_struktur_id')->latest('created_at');
    }

    public function getDepthAttribute(): int
    {
        return self::LEVEL_DEPTH[$this->level] ?? 0;
    }

    public function getLevelLabelAttribute(): string
    {
        return self::LEVELS[$this->level] ?? ucfirst($this->level);
    }
}
