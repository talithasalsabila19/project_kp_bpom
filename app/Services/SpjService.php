<?php

namespace App\Services;

use App\Models\DinasLuar;
use App\Models\KartuKendaliSpj;
use App\Models\Notifikasi;
use Carbon\Carbon;

class SpjService
{
    /**
     * Tambah sejumlah hari kerja (Senin–Jumat).
     */
    public function addWorkingDays(Carbon $date, int $workingDays): Carbon
    {
        $cursor = $date->copy();
        $added = 0;
        while ($added < $workingDays) {
            $cursor->addDay();
            if (! $cursor->isWeekend()) {
                $added++;
            }
        }
        return $cursor;
    }

    /**
     * Otomatis buat Kartu Kendali SPJ H+1 setelah tanggal kepulangan terlewati,
     * serta perbarui notifikasi pengingat H+3 / Overdue secara tidak duplikatif.
     */
    public function syncForAll(): int
    {
        $today = Carbon::today();
        $created = 0;

        $eligibleDinas = DinasLuar::doesntHave('kartuKendaliSpj')
            ->whereNotIn('status', ['draft', 'dibatalkan'])
            ->whereDate('tanggal_pulang', '<', $today->toDateString())
            ->get();

        foreach ($eligibleDinas as $dinas) {
            $tanggalDibuat = $dinas->tanggal_pulang->copy()->addDay();
            $tenggat = $this->addWorkingDays($dinas->tanggal_pulang->copy(), 5);
            $kodeSpj = sprintf('SPJ-%s-%04d', $dinas->tanggal_pulang->format('Ym'), $dinas->id);

            $spj = KartuKendaliSpj::create([
                'dinas_luar_id' => $dinas->id,
                'pic_user_id' => $dinas->pic_user_id,
                'kode_spj' => $kodeSpj,
                'tanggal_dibuat' => $tanggalDibuat->toDateString(),
                'tenggat_spj' => $tenggat->toDateString(),
                'chk_surat_tugas' => $dinas->status_surat_tugas === 'terbit' ? 'lengkap' : 'belum_lengkap',
                'chk_sppd' => $dinas->status_sppd === 'terbit' ? 'lengkap' : 'belum_lengkap',
                'chk_penginapan' => $dinas->ada_penginapan ? 'belum_lengkap' : 'tidak_perlu',
                'dana_diterima' => $dinas->estimasi_biaya,
                'status' => 'menunggu_kelengkapan',
            ]);

            if ($dinas->status !== 'selesai') {
                $dinas->update(['status' => 'selesai']);
            }

            Notifikasi::firstOrCreate(
                [
                    'user_id' => $dinas->pic_user_id,
                    'tipe' => 'spj_h3',
                    'referensi_tipe' => 'kartu_kendali_spj',
                    'referensi_id' => $spj->id,
                ],
                [
                    'judul' => 'Kartu Kendali SPJ Dibuat',
                    'pesan' => sprintf(
                        'Kartu kendali SPJ untuk kegiatan %s (%s) telah dibuat otomatis. Mohon lengkapi 6 dokumen wajib sebelum %s.',
                        $dinas->nama_kegiatan,
                        $dinas->tujuan,
                        $tenggat->format('d M Y')
                    ),
                    'tautan' => route('spj.show', $spj->id, false),
                    'level' => 'warning',
                    'is_read' => false,
                ]
            );

            $created++;
        }

        // Perbarui notifikasi overdue untuk SPJ aktif > 3 atau > 5 hari kerja
        $activeSpj = KartuKendaliSpj::with('dinasLuar')
            ->whereIn('status', ['menunggu_kelengkapan', 'dalam_proses', 'revisi_berkas'])
            ->get();

        foreach ($activeSpj as $spj) {
            $level = $spj->level_keterlambatan;
            if ($level === 'overdue') {
                Notifikasi::firstOrCreate(
                    [
                        'user_id' => $spj->pic_user_id,
                        'tipe' => 'spj_overdue',
                        'referensi_tipe' => 'kartu_kendali_spj',
                        'referensi_id' => $spj->id,
                    ],
                    [
                        'judul' => 'SPJ Melewati Tenggat 5 Hari Kerja',
                        'pesan' => sprintf(
                            'SPJ %s (%s) sudah melewati 5 hari kerja setelah kepulangan dan belum diserahkan ke TU. Segera lengkapi berkas Anda.',
                            $spj->dinasLuar?->nama_kegiatan ?? $spj->kode_spj,
                            $spj->dinasLuar?->tujuan ?? '-'
                        ),
                        'tautan' => route('spj.show', $spj->id, false),
                        'level' => 'danger',
                        'is_read' => false,
                    ]
                );
            }
        }

        return $created;
    }
}
