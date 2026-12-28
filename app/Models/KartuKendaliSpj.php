<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KartuKendaliSpj extends Model
{
    protected $table = 'kartu_kendali_spj';

    public const CHECKLIST_FIELDS = [
        'chk_surat_tugas' => [
            'title' => 'Surat Tugas yang sudah ditandatangani',
            'desc' => 'Salinan ST resmi bertanda tangan dan bernomor dari bagian persuratan.',
        ],
        'chk_sppd' => [
            'title' => 'SPPD berstempel dan bertanda tangan pejabat tujuan',
            'desc' => 'Lembar SPPD telah diisi lengkap serta distempel instansi tujuan.',
        ],
        'chk_transportasi' => [
            'title' => 'Bukti transportasi (tiket, boarding pass, struk BBM/tol)',
            'desc' => 'Unggah scan bukti perjalanan riil ke folder Google Drive tim.',
        ],
        'chk_penginapan' => [
            'title' => 'Bukti penginapan / bill hotel',
            'desc' => 'Pilih "Tidak Perlu" jika perjalanan pulang-pergi tanpa menginap.',
            'allow_na' => true,
        ],
        'chk_pengeluaran_riil' => [
            'title' => 'Daftar pengeluaran riil dan kuitansi',
            'desc' => 'Rincian pengeluaran riil beserta nota/kuitansi sesuai ketentuan.',
        ],
        'chk_laporan_dokumentasi' => [
            'title' => 'Laporan hasil perjalanan dinas & dokumentasi foto',
            'desc' => 'Simpan laporan dan foto kegiatan di folder Google Drive tim.',
        ],
    ];

    protected $fillable = [
        'dinas_luar_id',
        'pic_user_id',
        'kode_spj',
        'tanggal_dibuat',
        'tenggat_spj',
        'chk_surat_tugas',
        'chk_sppd',
        'chk_transportasi',
        'chk_penginapan',
        'chk_pengeluaran_riil',
        'chk_laporan_dokumentasi',
        'link_drive_laporan',
        'dana_diterima',
        'total_pengeluaran_riil',
        'realisasi_final',
        'catatan_staff',
        'status',
        'catatan_revisi',
        'dokumen_revisi',
        'tanggal_revisi',
        'verified_by',
        'verified_at',
        'diserahkan_tu_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_dibuat' => 'date',
            'tenggat_spj' => 'date',
            'dana_diterima' => 'decimal:2',
            'total_pengeluaran_riil' => 'decimal:2',
            'realisasi_final' => 'decimal:2',
            'dokumen_revisi' => 'array',
            'tanggal_revisi' => 'datetime',
            'verified_at' => 'datetime',
            'diserahkan_tu_at' => 'datetime',
        ];
    }

    public function dinasLuar(): BelongsTo
    {
        return $this->belongsTo(DinasLuar::class, 'dinas_luar_id');
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function pengeluaran(): HasMany
    {
        return $this->hasMany(PengeluaranSpj::class, 'kartu_kendali_spj_id');
    }

    public function getChecklistCompletedCountAttribute(): int
    {
        $done = 0;
        foreach (array_keys(self::CHECKLIST_FIELDS) as $field) {
            $val = $this->{$field};
            if ($val === 'lengkap' || ($field === 'chk_penginapan' && $val === 'tidak_perlu')) {
                $done++;
            }
        }
        return $done;
    }

    public function getChecklistPercentAttribute(): int
    {
        return (int) round(($this->checklist_completed_count / 6) * 100);
    }

    public function getHariKerjaSejakPulangAttribute(): int
    {
        $pulang = $this->dinasLuar?->tanggal_pulang;
        if (! $pulang) {
            return 0;
        }
        $today = Carbon::today();
        if ($today->lte($pulang)) {
            return 0;
        }
        $days = 0;
        $cursor = $pulang->copy()->addDay();
        while ($cursor->lte($today)) {
            if (! $cursor->isWeekend()) {
                $days++;
            }
            $cursor->addDay();
        }
        return $days;
    }

    public function getLevelKeterlambatanAttribute(): string
    {
        if (in_array($this->status, ['selesai_tu', 'menunggu_verifikasi'], true)) {
            return 'aman';
        }
        $days = $this->hari_kerja_sejak_pulang;
        if ($days > 5) {
            return 'overdue'; // Merah
        }
        if ($days > 3) {
            return 'peringatan'; // Kuning
        }
        return 'normal';
    }

    public function getLabelStatusAttribute(): string
    {
        return match ($this->status) {
            'menunggu_kelengkapan' => 'Menunggu Kelengkapan',
            'dalam_proses' => 'Dalam Proses',
            'menunggu_verifikasi' => 'Menunggu Verifikasi',
            'revisi_berkas' => 'Revisi Berkas',
            'selesai_tu' => 'Selesai / Diserahkan ke TU',
            default => ucfirst(str_replace('_', ' ', $this->status)),
        };
    }

    public function getBadgeStatusClassesAttribute(): string
    {
        return match ($this->status) {
            'selesai_tu' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'menunggu_verifikasi' => 'bg-sky-50 text-[#004282] border-sky-200',
            'dalam_proses' => 'bg-blue-50 text-blue-700 border-blue-200',
            'revisi_berkas' => 'bg-red-50 text-red-700 border-red-200',
            default => 'bg-amber-50 text-amber-700 border-amber-200',
        };
    }
}
