<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Rekap Kegiatan Tim Infokom — TA {{ $tahun }}</title>
    <style>
        body { font-family: sans-serif; font-size: 11px; color: #1A1C20; }
        h1 { font-size: 16px; color: #004282; margin-bottom: 4px; }
        p { margin: 0 0 12px; color: #424750; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #C3C6D2; padding: 6px 8px; text-align: left; }
        th { background: #F0F0F6; font-weight: bold; }
        .right { text-align: right; }
    </style>
</head>
<body>
    <h1>Laporan Rekap Kegiatan Tim Infokom — TA {{ $tahun }} {{ $triwulan ? "(TW {$triwulan})" : '' }}</h1>
    <p>BBPOM di Bandar Lampung Dicetak oleh Ketua Tim pada {{ now()->translatedFormat('d F Y H:i') }}</p>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Kegiatan</th>
                <th>Sub-Kegiatan</th>
                <th>Indikator PK</th>
                <th>Periode</th>
                <th>PIC</th>
                <th class="right">Estimasi Anggaran</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $item->nama_kegiatan }}</td>
                    <td>{{ $item->subKegiatan?->nama ?? '-' }}</td>
                    <td>{{ $item->indikatorPk?->kode ?? '-' }}</td>
                    <td>{{ $item->label_periode }}</td>
                    <td>{{ $item->user?->name ?? '-' }}</td>
                    <td class="right">Rp{{ number_format((float) $item->estimasi_anggaran, 0, ',', '.') }}</td>
                    <td>{{ $item->label_status }}</td>
                </tr>
            @empty
                <tr><td colspan="8">Belum ada data kegiatan.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
