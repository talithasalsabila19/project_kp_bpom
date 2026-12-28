<?php

namespace App\Services;

use App\Models\DinasLuar;
use App\Models\JadwalPiket;
use App\Models\User;
use Carbon\Carbon;

class ConflictCheckService
{
    /**
     * Cek bentrok jadwal dinas luar dan piket layanan publik untuk daftar personel.
     *
     * @param  array<int>  $userIds
     * @return array<int, array<string, mixed>>
     */
    public function check(
        array $userIds,
        string $tanggalBerangkat,
        string $tanggalPulang,
        ?int $excludeDinasId = null
    ): array {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if (empty($userIds)) {
            return [];
        }

        $start = Carbon::parse($tanggalBerangkat)->toDateString();
        $end = Carbon::parse($tanggalPulang)->toDateString();

        $users = User::whereIn('id', $userIds)->get()->keyBy('id');
        $conflicts = [];

        // 1. Cek irisan tanggal Dinas Luar lain yang aktif
        $dinasQuery = DinasLuar::with('personel')
            ->whereNotIn('status', ['draft', 'dibatalkan'])
            ->whereDate('tanggal_berangkat', '<=', $end)
            ->whereDate('tanggal_pulang', '>=', $start)
            ->where(function ($q) use ($userIds) {
                $q->whereIn('pic_user_id', $userIds)
                    ->orWhereHas('personelLinks', fn ($sub) => $sub->whereIn('user_id', $userIds));
            });

        if ($excludeDinasId) {
            $dinasQuery->where('id', '!=', $excludeDinasId);
        }

        foreach ($dinasQuery->get() as $dinas) {
            $involvedIds = $dinas->personel->pluck('id')->push($dinas->pic_user_id)->unique()->all();
            foreach (array_intersect($userIds, $involvedIds) as $uid) {
                $user = $users->get($uid);
                $conflicts[] = [
                    'user_id' => $uid,
                    'nama' => $user?->name ?? 'Pegawai',
                    'nip' => $user?->nip ?? '-',
                    'jenis' => 'dinas_luar',
                    'kegiatan' => $dinas->nama_kegiatan,
                    'tujuan' => $dinas->tujuan,
                    'tanggal' => $dinas->tanggal_berangkat->format('d M Y') . ' – ' . $dinas->tanggal_pulang->format('d M Y'),
                    'status' => $dinas->label_status,
                ];
            }
        }

        // 2. Cek bentrok jadwal piket layanan publik
        $pikets = JadwalPiket::whereIn('user_id', $userIds)
            ->whereBetween('tanggal', [$start, $end])
            ->get();

        foreach ($pikets as $piket) {
            $user = $users->get($piket->user_id);
            $conflicts[] = [
                'user_id' => $piket->user_id,
                'nama' => $user?->name ?? 'Pegawai',
                'nip' => $user?->nip ?? '-',
                'jenis' => 'jadwal_piket',
                'kegiatan' => 'Piket Layanan Publik (' . ucfirst($piket->shift) . ')',
                'tujuan' => $piket->lokasi_layanan,
                'tanggal' => $piket->tanggal->format('d M Y'),
                'status' => 'Terjadwal',
            ];
        }

        return $conflicts;
    }

    /**
     * Peta status ketersediaan semua staf pada rentang tanggal untuk dropdown multi-select.
     *
     * @return array<int, array<string, mixed>>
     */
    public function availabilityMap(
        string $tanggalBerangkat,
        string $tanggalPulang,
        ?int $excludeDinasId = null
    ): array {
        $allStaff = User::whereHas('role', fn ($q) => $q->where('name', 'staff'))
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $conflicts = $this->check(
            $allStaff->pluck('id')->all(),
            $tanggalBerangkat,
            $tanggalPulang,
            $excludeDinasId
        );

        $byUser = [];
        foreach ($conflicts as $c) {
            $byUser[$c['user_id']][] = $c;
        }

        $result = [];
        foreach ($allStaff as $staff) {
            $userConflicts = $byUser[$staff->id] ?? [];
            $result[$staff->id] = [
                'available' => empty($userConflicts),
                'conflicts' => $userConflicts,
                'reason' => ! empty($userConflicts) ? $userConflicts[0]['kegiatan'] . ' (' . $userConflicts[0]['tanggal'] . ')' : null,
            ];
        }

        return $result;
    }
}
