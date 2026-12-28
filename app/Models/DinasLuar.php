<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DinasLuar extends Model
{
    protected $table = 'dinas_luar';

    protected $fillable = [
        'rencana_kerja_id',
        'pic_user_id',
        'sub_kegiatan_id',
        'nama_kegiatan',
        'tujuan',
        'tanggal_berangkat',
        'tanggal_pulang',
        'nomor_surat_tugas',
        'status_surat_tugas',
        'link_surat_tugas',
        'status_sppd',
        'link_sppd',
        'biaya_transportasi',
        'biaya_uang_harian',
        'biaya_penginapan',
        'biaya_lainnya',
        'estimasi_biaya',
        'nominal_komitmen',
        'ada_penginapan',
        'dasar_penugasan',
        'status',
        'ada_bentrok',
        'catatan_bentrok',
        'persiapan_checklist',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_berangkat' => 'date',
            'tanggal_pulang' => 'date',
            'biaya_transportasi' => 'decimal:2',
            'biaya_uang_harian' => 'decimal:2',
            'biaya_penginapan' => 'decimal:2',
            'biaya_lainnya' => 'decimal:2',
            'estimasi_biaya' => 'decimal:2',
            'nominal_komitmen' => 'decimal:2',
            'ada_penginapan' => 'boolean',
            'ada_bentrok' => 'boolean',
            'persiapan_checklist' => 'array',
        ];
    }

    public function rencanaKerja(): BelongsTo
    {
        return $this->belongsTo(RencanaKerja::class, 'rencana_kerja_id');
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(SubKegiatan::class, 'sub_kegiatan_id');
    }

    public function personelLinks(): HasMany
    {
        return $this->hasMany(PersonelDinas::class, 'dinas_luar_id');
    }

    public function personel(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'personel_dinas', 'dinas_luar_id', 'user_id')
            ->withPivot(['peran', 'estimasi_biaya_personel', 'status_konfirmasi'])
            ->withTimestamps();
    }

    public function kartuKendaliSpj(): HasOne
    {
        return $this->hasOne(KartuKendaliSpj::class, 'dinas_luar_id');
    }

    public function isInvolved(User $user): bool
    {
        if ($this->pic_user_id === $user->id) {
            return true;
        }
        return $this->personelLinks()->where('user_id', $user->id)->exists();
    }

    public function getLabelStatusAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'Draft',
            'menunggu_nomor_surat' => 'Menunggu Nomor Surat',
            'terjadwal' => 'Terjadwal',
            'berlangsung' => 'Berlangsung',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
            default => ucfirst(str_replace('_', ' ', $this->status)),
        };
    }

    public function getBadgeStatusClassesAttribute(): string
    {
        return match ($this->status) {
            'terjadwal' => 'bg-sky-50 text-[#004282] border-sky-200',
            'berlangsung' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            'selesai' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'menunggu_nomor_surat' => 'bg-amber-50 text-amber-700 border-amber-200',
            'dibatalkan' => 'bg-red-50 text-red-700 border-red-200',
            default => 'bg-slate-100 text-slate-600 border-slate-200',
        };
    }
}
