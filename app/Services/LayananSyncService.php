<?php

namespace App\Services;

use App\Models\DinasLuar;
use App\Models\JadwalLayananPublik;
use App\Models\JadwalPiket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Menangani sinkronisasi jadwal petugas layanan publik (Tatap Muka, CMB, MPP)
 * ke tabel kalender internal SIKOM (`jadwal_piket`) dan validasi bentrok
 * dengan jadwal perjalanan dinas maupun jadwal layanan publik lainnya.
 */
class LayananSyncService
{
    /**
     * Cek bentrok tanggal & petugas terhadap dinas luar aktif dan jadwal layanan publik lain.
     *
     * @param  array<int>  $userIds
     * @return array<int, string>
     */
    public function detectConflicts(array $userIds, string $tanggal, ?int $excludeJadwalId = null): array
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if (empty($userIds)) {
            return [];
        }

        $users = User::whereIn('id', $userIds)->pluck('name', 'id');
        $messages = [];

        // 1. Cek bentrok dengan jadwal layanan publik lain (Tatap Muka, CMB, MPP)
        $otherSchedules = JadwalLayananPublik::query()
            ->with(['petugasUtama:id,name'])
            ->whereDate('tanggal', $tanggal)
            ->whereNotIn('status', ['dibatalkan'])
            ->when($excludeJadwalId, fn ($q) => $q->where('id', '!=', $excludeJadwalId))
            ->whereHas('petugasUtama', fn ($q) => $q->whereIn('users.id', $userIds))
            ->get();

        foreach ($otherSchedules as $schedule) {
            foreach ($schedule->petugasUtama as $officer) {
                if (in_array($officer->id, $userIds, true)) {
                    $messages[] = "{$officer->name} sudah menjadi petugas utama pada {$schedule->jenis_label} ({$schedule->lokasi_ringkas}) tanggal {$schedule->tanggal->format('d/m/Y')}.";
                }
            }
        }

        // 2. Cek bentrok dengan perjalanan dinas luar aktif
        $dinasConflicts = DinasLuar::query()
            ->with('personel:id,name')
            ->whereNotIn('status', ['draft', 'dibatalkan'])
            ->whereDate('tanggal_berangkat', '<=', $tanggal)
            ->whereDate('tanggal_pulang', '>=', $tanggal)
            ->where(function ($q) use ($userIds): void {
                $q->whereIn('pic_user_id', $userIds)
                    ->orWhereHas('personelLinks', fn ($sub) => $sub->whereIn('user_id', $userIds));
            })
            ->get();

        foreach ($dinasConflicts as $dinas) {
            $involved = $dinas->personel->pluck('id')->push($dinas->pic_user_id)->unique()->all();
            foreach (array_intersect($userIds, $involved) as $uid) {
                $name = $users->get($uid, 'Pegawai');
                $messages[] = "{$name} memiliki jadwal perjalanan dinas \"{$dinas->nama_kegiatan}\" ({$dinas->tujuan}) pada tanggal {$dinas->tanggal_berangkat->format('d/m/Y')}–{$dinas->tanggal_pulang->format('d/m/Y')}.";
            }
        }

        return array_values(array_unique($messages));
    }

    /**
     * Sinkronkan petugas utama jadwal layanan ke tabel kalender internal `jadwal_piket`.
     * Tidak mengklaim sinkronisasi eksternal jika tidak ada API eksternal yang dikonfigurasi.
     */
    public function syncToKalender(JadwalLayananPublik $jadwal): void
    {
        DB::transaction(function () use ($jadwal): void {
            // Hapus entri piket lama milik jadwal ini saja
            JadwalPiket::query()
                ->where('jadwal_layanan_id', $jadwal->id)
                ->delete();

            if (! $jadwal->sync_to_kalender || $jadwal->status === 'dibatalkan') {
                $jadwal->update([
                    'sync_status' => 'belum_sinkron',
                    'synced_at' => null,
                    'sync_message' => $jadwal->status === 'dibatalkan'
                        ? 'Jadwal dibatalkan; entri kalender internal dilepas.'
                        : 'Sinkronisasi kalender dinonaktifkan untuk jadwal ini.',
                ]);

                return;
            }

            $utamaIds = $jadwal->petugasUtama()->pluck('users.id')->all();
            $synced = 0;
            $skipped = [];

            foreach ($utamaIds as $uid) {
                $existingManual = JadwalPiket::query()
                    ->where('user_id', $uid)
                    ->whereDate('tanggal', $jadwal->tanggal->toDateString())
                    ->where(fn ($q) => $q->whereNull('jadwal_layanan_id')->orWhere('jadwal_layanan_id', '!=', $jadwal->id))
                    ->exists();

                if ($existingManual) {
                    $skipped[] = User::whereKey($uid)->value('name') ?? "ID {$uid}";
                    continue;
                }

                JadwalPiket::query()->create([
                    'user_id' => $uid,
                    'jadwal_layanan_id' => $jadwal->id,
                    'tanggal' => $jadwal->tanggal->toDateString(),
                    'shift' => 'penuh',
                    'lokasi_layanan' => $jadwal->lokasi_ringkas,
                    'sumber' => 'layanan_publik',
                    'keterangan' => trim("{$jadwal->jenis_label} — {$jadwal->shift_label}" . ($jadwal->keterangan ? " | {$jadwal->keterangan}" : '')),
                ]);
                $synced++;
            }

            if (empty($skipped)) {
                $jadwal->update([
                    'sync_status' => 'tersinkron',
                    'synced_at' => now(),
                    'sync_message' => "Tersinkron ke kalender internal SIKOM ({$synced} petugas utama).",
                ]);
            } else {
                $jadwal->update([
                    'sync_status' => 'gagal',
                    'synced_at' => now(),
                    'sync_message' => "Sebagian dilewati karena sudah ada piket lain pada tanggal sama: " . implode(', ', $skipped) . '.',
                ]);
            }
        });
    }

    /**
     * Lepas sinkronisasi kalender internal ketika jadwal dihapus.
     */
    public function removeFromKalender(JadwalLayananPublik $jadwal): void
    {
        JadwalPiket::query()->where('jadwal_layanan_id', $jadwal->id)->delete();
    }
}
