<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'role_id',
        'sub_kegiatan_id',
        'kode_pegawai',
        'nip',
        'username',
        'name',
        'email',
        'jabatan',
        'unit_kerja',
        'telepon',
        'avatar',
        'preferensi_notifikasi',
        'is_active',
        'password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'preferensi_notifikasi' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(SubKegiatan::class, 'sub_kegiatan_id');
    }

    public function rencanaKerja(): HasMany
    {
        return $this->hasMany(RencanaKerja::class);
    }

    public function dinasPic(): HasMany
    {
        return $this->hasMany(DinasLuar::class, 'pic_user_id');
    }

    public function dinasDiikuti(): BelongsToMany
    {
        return $this->belongsToMany(DinasLuar::class, 'personel_dinas', 'user_id', 'dinas_luar_id')
            ->withPivot(['peran', 'estimasi_biaya_personel', 'status_konfirmasi'])
            ->withTimestamps();
    }

    public function jadwalPiket(): HasMany
    {
        return $this->hasMany(JadwalPiket::class);
    }

    public function kartuKendaliSpj(): HasMany
    {
        return $this->hasMany(KartuKendaliSpj::class, 'pic_user_id');
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function hasRole(string $roleName): bool
    {
        return $this->role?->name === $roleName;
    }

    public function isStaff(): bool
    {
        return $this->hasRole('staff');
    }

    public function isKetuaTim(): bool
    {
        return $this->hasRole('ketua_tim');
    }

    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $initials = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= strtoupper(substr($part, 0, 1));
        }
        return $initials ?: 'ST';
    }

    public function unreadNotificationCount(): int
    {
        return $this->notifikasi()->where('is_read', false)->count();
    }
}
