<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengeluaranSpj extends Model
{
    protected $table = 'pengeluaran_spj';

    protected $fillable = [
        'kartu_kendali_spj_id',
        'user_id',
        'jenis_pengeluaran',
        'nominal',
        'tanggal',
        'keterangan',
        'link_bukti',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
            'tanggal' => 'date',
        ];
    }

    public function kartuKendaliSpj(): BelongsTo
    {
        return $this->belongsTo(KartuKendaliSpj::class, 'kartu_kendali_spj_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
