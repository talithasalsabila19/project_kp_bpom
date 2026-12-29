<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JadwalPiket extends Model
{
    protected $table = 'jadwal_piket';

    protected $fillable = ['user_id', 'jadwal_layanan_id', 'tanggal', 'shift', 'lokasi_layanan', 'sumber', 'keterangan'];

    public function jadwalLayanan(): BelongsTo
    {
        return $this->belongsTo(JadwalLayananPublik::class, 'jadwal_layanan_id');
    }

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
