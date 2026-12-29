<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MakRevisiLog extends Model
{
    public $timestamps = false;

    protected $table = 'mak_revisi_logs';

    protected $fillable = [
        'mak_struktur_id',
        'pagu_lama',
        'pagu_baru',
        'alasan',
        'changed_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'pagu_lama' => 'decimal:2',
            'pagu_baru' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function mak(): BelongsTo
    {
        return $this->belongsTo(MakStruktur::class, 'mak_struktur_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
