<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class JadwalLayananPublik extends Model
{
    use SoftDeletes;

    public const JENIS_LABELS = [
        'tatap_muka' => 'Petugas Layanan Tatap Muka',
        'cmb' => 'Petugas Layanan CMB',
        'mpp' => 'Petugas Layanan MPP',
    ];

    public const LOKASI_MPP = [
        'MPP Bandar Lampung',
        'MPP Metro',
        'MPP Lampung Selatan',
        'MPP Lampung Tengah',
    ];

    public const STATUS_LABELS = [
        'terjadwal' => 'Terjadwal',
        'diganti_petugas' => 'Diganti Petugas',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];

    protected $table = 'jadwal_layanan_publik';

    protected $fillable = [
        'jenis_layanan',
        'lokasi_mpp',
        'tanggal',
        'periode_label',
        'shift_label',
        'keterangan',
        'status',
        'sync_to_kalender',
        'sync_status',
        'synced_at',
        'sync_message',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'sync_to_kalender' => 'boolean',
            'synced_at' => 'datetime',
        ];
    }

    public function petugasLinks(): HasMany
    {
        return $this->hasMany(JadwalLayananPetugas::class, 'jadwal_layanan_id');
    }

    public function petugasUtama(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'jadwal_layanan_petugas', 'jadwal_layanan_id', 'user_id')
            ->wherePivot('peran_petugas', 'utama')
            ->wherePivot('is_aktif', true)
            ->withPivot(['peran_petugas', 'is_aktif'])
            ->withTimestamps();
    }

    public function petugasCadangan(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'jadwal_layanan_petugas', 'jadwal_layanan_id', 'user_id')
            ->wherePivot('peran_petugas', 'cadangan')
            ->wherePivot('is_aktif', true)
            ->withPivot(['peran_petugas', 'is_aktif'])
            ->withTimestamps();
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(JadwalLayananRiwayat::class, 'jadwal_layanan_id')->latest('created_at');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status);
    }

    public function getStatusBadgeClassesAttribute(): string
    {
        return match ($this->status) {
            'terjadwal' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'diganti_petugas' => 'bg-amber-50 text-amber-800 border-amber-200',
            'selesai' => 'bg-sky-50 text-[#004282] border-sky-200',
            'dibatalkan' => 'bg-red-50 text-red-700 border-red-200',
            default => 'bg-slate-100 text-slate-600 border-slate-200',
        };
    }

    public function getJenisLabelAttribute(): string
    {
        return self::JENIS_LABELS[$this->jenis_layanan] ?? ucfirst($this->jenis_layanan);
    }

    public function getLokasiRingkasAttribute(): string
    {
        if ($this->jenis_layanan === 'mpp' && $this->lokasi_mpp) {
            return $this->lokasi_mpp;
        }

        return match ($this->jenis_layanan) {
            'tatap_muka' => 'Loket BBPOM Bandar Lampung',
            'cmb' => 'Layanan CMB (Pengujian & Informasi Publik)',
            default => 'Layanan Publik',
        };
    }
}
