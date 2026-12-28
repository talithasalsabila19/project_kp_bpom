<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RencanaKerja extends Model
{
    protected $table = 'rencana_kerja';

    protected $fillable = [
        'user_id',
        'sub_kegiatan_id',
        'indikator_pk_id',
        'klasifikasi_arsip_id',
        'nama_kegiatan',
        'deskripsi',
        'jenis_periode',
        'tahun',
        'minggu_ke',
        'bulan_ke',
        'triwulan',
        'tanggal_mulai',
        'tanggal_selesai',
        'estimasi_anggaran',
        'nominal_komitmen',
        'keterangan_anggaran',
        'butuh_dinas_luar',
        'status_dokumen',
        'status_progres',
        'progres_persen',
        'link_bukti_dukung',
        'keterangan_dokumen',
        'catatan_pimpinan',
        'is_locked',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'minggu_ke' => 'integer',
            'bulan_ke' => 'integer',
            'triwulan' => 'integer',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'estimasi_anggaran' => 'decimal:2',
            'nominal_komitmen' => 'decimal:2',
            'butuh_dinas_luar' => 'boolean',
            'progres_persen' => 'integer',
            'is_locked' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(SubKegiatan::class, 'sub_kegiatan_id');
    }

    public function indikatorPk(): BelongsTo
    {
        return $this->belongsTo(IndikatorPk::class, 'indikator_pk_id');
    }

    public function klasifikasiArsip(): BelongsTo
    {
        return $this->belongsTo(MasterKlasifikasiArsip::class, 'klasifikasi_arsip_id');
    }

    public function dinasLuar(): HasMany
    {
        return $this->hasMany(DinasLuar::class, 'rencana_kerja_id');
    }

    public function getLabelPeriodeAttribute(): string
    {
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $tw = [1 => 'TW I', 2 => 'TW II', 3 => 'TW III', 4 => 'TW IV'];

        return match ($this->jenis_periode) {
            'mingguan' => "Minggu ke-{$this->minggu_ke} (" . ($bulan[$this->bulan_ke] ?? '') . " {$this->tahun})",
            'bulanan' => ($bulan[$this->bulan_ke] ?? '-') . " {$this->tahun}",
            'triwulanan' => ($tw[$this->triwulan] ?? '-') . " {$this->tahun}",
            default => (string) $this->tahun,
        };
    }

    public function getLabelStatusAttribute(): string
    {
        return match ($this->status_progres) {
            'belum_mulai' => 'Belum Mulai',
            'berjalan' => 'Berjalan',
            'selesai' => 'Selesai',
            'tertunda' => 'Tertunda',
            default => ucfirst(str_replace('_', ' ', $this->status_progres)),
        };
    }

    public function getBadgeStatusClassesAttribute(): string
    {
        return match ($this->status_progres) {
            'selesai' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'berjalan' => 'bg-sky-50 text-[#004282] border-sky-200',
            'tertunda' => 'bg-amber-50 text-amber-700 border-amber-200',
            default => 'bg-slate-100 text-slate-600 border-slate-200',
        };
    }

    public function canBeEditedBy(User $user): bool
    {
        return $this->user_id === $user->id && ! $this->is_locked && $this->status_dokumen !== 'terkunci';
    }

    public function canBeDeletedBy(User $user): bool
    {
        if (! $this->canBeEditedBy($user)) {
            return false;
        }
        return ! $this->dinasLuar()->exists();
    }
}
