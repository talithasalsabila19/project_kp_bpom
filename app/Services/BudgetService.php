<?php

namespace App\Services;

use App\Models\DinasLuar;
use App\Models\PaguSubKegiatan;
use App\Models\RencanaKerja;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BudgetService
{
    /**
     * Hitung ringkasan pagu sub-kegiatan untuk tahun tertentu.
     */
    public function getSummary(int $subKegiatanId, int $tahun, ?float $excludeKomitmen = 0): array
    {
        $pagu = PaguSubKegiatan::where('sub_kegiatan_id', $subKegiatanId)
            ->where('tahun', $tahun)
            ->first();

        if (! $pagu) {
            return [
                'tersedia' => false,
                'pagu_awal' => 0.0,
                'dana_terikat' => 0.0,
                'realisasi' => 0.0,
                'sisa_pagu' => 0.0,
                'sisa_pagu_tersedia' => 0.0,
                'persentase' => 0.0,
                'keterangan' => 'Data pagu belum ditetapkan oleh Admin Keuangan.',
            ];
        }

        $paguAwal = (float) $pagu->pagu_awal;
        $danaTerikat = (float) $pagu->dana_terikat;
        $realisasi = (float) $pagu->realisasi;
        $sisa = $paguAwal - ($danaTerikat + $realisasi);
        $sisaTersedia = $sisa + (float) $excludeKomitmen;

        return [
            'tersedia' => true,
            'pagu_id' => $pagu->id,
            'pagu_awal' => $paguAwal,
            'dana_terikat' => $danaTerikat,
            'realisasi' => $realisasi,
            'sisa_pagu' => $sisa,
            'sisa_pagu_tersedia' => $sisaTersedia,
            'persentase' => $paguAwal > 0 ? round((($danaTerikat + $realisasi) / $paguAwal) * 100, 1) : 0.0,
            'keterangan' => $pagu->keterangan,
        ];
    }

    /**
     * Sesuaikan komitmen dana terikat secara transaksional (anti double-counting).
     */
    public function adjustCommitment(
        int $subKegiatanId,
        int $tahun,
        float $oldCommitment,
        float $newCommitment,
        string $contextLabel = 'kegiatan'
    ): void {
        $delta = round($newCommitment - $oldCommitment, 2);
        if (abs($delta) < 0.005) {
            return;
        }

        DB::transaction(function () use ($subKegiatanId, $tahun, $oldCommitment, $newCommitment, $delta, $contextLabel): void {
            $pagu = PaguSubKegiatan::where('sub_kegiatan_id', $subKegiatanId)
                ->where('tahun', $tahun)
                ->lockForUpdate()
                ->first();

            if (! $pagu) {
                return;
            }

            $sisaSaatIni = (float) $pagu->pagu_awal - ((float) $pagu->dana_terikat + (float) $pagu->realisasi);
            if ($delta > 0 && $delta > $sisaSaatIni + 0.01) {
                throw ValidationException::withMessages([
                    'estimasi_anggaran' => sprintf(
                        'Estimasi anggaran %s (Rp%s) melebihi estimasi sisa pagu sub-kegiatan (Rp%s). Ajukan penyesuaian atau simpan sebagai draft.',
                        $contextLabel,
                        number_format($newCommitment, 0, ',', '.'),
                        number_format(max(0, $sisaSaatIni + $oldCommitment), 0, ',', '.')
                    ),
                ]);
            }

            $lama = [
                'dana_terikat' => (float) $pagu->dana_terikat,
                'realisasi' => (float) $pagu->realisasi,
            ];

            $pagu->dana_terikat = max(0, (float) $pagu->dana_terikat + $delta);
            $pagu->save();

            AuditService::log(
                'perubahan_komitmen_pagu',
                'pagu_sub_kegiatan',
                $pagu->id,
                $lama,
                ['dana_terikat' => (float) $pagu->dana_terikat, 'realisasi' => (float) $pagu->realisasi],
                sprintf('Penyesuaian komitmen %s sebesar Rp%s', $contextLabel, number_format($delta, 0, ',', '.'))
            );
        });
    }

    /**
     * Lepas komitmen jika rencana kerja dihapus atau dikembalikan ke draft.
     */
    public function releaseRencanaKerjaCommitment(RencanaKerja $rk): void
    {
        $lama = (float) $rk->nominal_komitmen;
        if ($lama <= 0) {
            return;
        }
        $this->adjustCommitment($rk->sub_kegiatan_id, (int) $rk->tahun, $lama, 0.0, 'Rencana Kerja: ' . $rk->nama_kegiatan);
    }

    /**
     * Lepas komitmen jika dinas luar dihapus atau dibatalkan.
     */
    public function releaseDinasLuarCommitment(DinasLuar $dl): void
    {
        $lama = (float) $dl->nominal_komitmen;
        if ($lama <= 0) {
            return;
        }
        $tahun = (int) $dl->tanggal_berangkat->year;
        $this->adjustCommitment($dl->sub_kegiatan_id, $tahun, $lama, 0.0, 'Dinas Luar: ' . $dl->nama_kegiatan);
    }
}
