<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersonelDinas extends Model
{
    protected $table = 'personel_dinas';

    protected $fillable = [
        'dinas_luar_id',
        'user_id',
        'peran',
        'estimasi_biaya_personel',
        'status_konfirmasi',
    ];

    protected function casts(): array
    {
        return ['estimasi_biaya_personel' => 'decimal:2'];
    }

    public function dinasLuar(): BelongsTo
    {
        return $this->belongsTo(DinasLuar::class, 'dinas_luar_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
