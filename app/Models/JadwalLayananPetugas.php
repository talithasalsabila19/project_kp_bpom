<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JadwalLayananPetugas extends Model
{
    protected $table = 'jadwal_layanan_petugas';

    protected $fillable = [
        'jadwal_layanan_id',
        'user_id',
        'peran_petugas',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return ['is_aktif' => 'boolean'];
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalLayananPublik::class, 'jadwal_layanan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
