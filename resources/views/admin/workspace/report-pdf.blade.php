<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Kegiatan SIM-KENDALI</title>
    <style>
        body { color: #263445; font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        h1 { color: #004282; font-size: 16px; margin: 0 0 5px; }
        p { color: #718096; margin: 0 0 16px; }
        table { border-collapse: collapse; width: 100%; }
        th { background: #F1F5F9; color: #475569; font-size: 9px; text-align: left; }
        th, td { border-bottom: 1px solid #E5EAF0; padding: 7px 6px; }
        td { vertical-align: top; }
    </style>
</head>
<body>
    <h1>SIM-KENDALI INFOKOM — Rekap Kegiatan</h1>
    <p>Periode {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} sampai {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}</p>
    <table>
        <thead><tr><th>Nama kegiatan</th><th>Subkegiatan</th><th>Pegawai</th><th>Tanggal</th><th>Anggaran</th><th>Status</th></tr></thead>
        <tbody>
            @forelse($activities as $activity)
                <tr>
                    <td>{{ $activity->nama_kegiatan }}</td>
                    <td>{{ $activity->subKegiatan?->nama ?? '—' }}</td>
                    <td>{{ $activity->user?->name ?? '—' }}</td>
                    <td>{{ $activity->tanggal_mulai?->format('d/m/Y') }} – {{ $activity->tanggal_selesai?->format('d/m/Y') }}</td>
                    <td>Rp {{ number_format((float) $activity->estimasi_anggaran, 0, ',', '.') }}</td>
                    <td>{{ $activity->label_status }}</td>
                </tr>
            @empty
                <tr><td colspan="6">Tidak ada kegiatan pada periode yang dipilih.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
