<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JadwalLayananRiwayat extends Model
{
    public $timestamps = false;

    protected $table = 'jadwal_layanan_riwayat';

    protected $fillable = [
        'jadwal_layanan_id',
        'jenis_layanan',
        'aksi',
        'data_lama',
        'data_baru',
        'catatan',
        'changed_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'data_lama' => 'array',
            'data_baru' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalLayananPublik::class, 'jadwal_layanan_id')->withTrashed();
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
