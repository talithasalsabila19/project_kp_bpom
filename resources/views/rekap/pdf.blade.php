<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Kinerja — {{ $labelPeriode }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
        .header { border-bottom: 3px solid #004282; padding-bottom: 10px; margin-bottom: 16px; }
        .header h1 { margin: 0; font-size: 16px; color: #004282; }
        .header p { margin: 3px 0 0; font-size: 10px; color: #64748b; }
        .summary { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .summary td { border: 1px solid #cbd5e1; padding: 6px 10px; background: #f5f7fa; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #004282; color: #ffffff; padding: 7px 8px; text-align: left; font-size: 10px; }
        table.data td { border: 1px solid #e2e8f0; padding: 6px 8px; font-size: 10px; vertical-align: top; }
        .text-right { text-align: right; }
        .footer { margin-top: 20px; font-size: 9px; color: #64748b; }
    </style>
</head>
<body>
    <div class="header">
        <h1>SIM-KENDALI INFOKOM — BBPOM di Bandar Lampung</h1>
        <p>Rekap Kinerja {{ $labelPeriode }} • Pegawai: <strong>{{ $user->name }}</strong> (NIP: {{ $user->nip }})</p>
    </div>

    <table class="summary">
        <tr>
            <td><strong>Total Kegiatan:</strong> {{ $totalKegiatan }}</td>
            <td><strong>Selesai:</strong> {{ $selesai }}</td>
            <td><strong>Berjalan:</strong> {{ $berjalan }}</td>
            <td><strong>Tertunda:</strong> {{ $tertunda }}</td>
            <td><strong>Capaian:</strong> {{ $capaian }}%</td>
        </tr>
        <tr>
            <td><strong>Dinas Luar:</strong> {{ $jumlahDinas }}</td>
            <td><strong>SPJ Selesai:</strong> {{ $spjSelesai }}</td>
            <td><strong>SPJ Belum Lengkap:</strong> {{ $spjBelumLengkap }}</td>
            <td colspan="2"><strong>Total Estimasi:</strong> Rp{{ number_format($totalAnggaran, 0, ',', '.') }}</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width:28px">No</th>
                <th>Nama Kegiatan</th>
                <th>Sub-Kegiatan</th>
                <th>Periode</th>
                <th>PIC</th>
                <th class="text-right">Estimasi Anggaran</th>
                <th>Status</th>
                <th>Bukti Dukung</th>
            </tr>
        </thead>
        <tbody>
            @forelse($kegiatan as $i => $rk)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $rk->nama_kegiatan }}</td>
                    <td>{{ $rk->subKegiatan?->nama ?? '-' }}</td>
                    <td>{{ $rk->label_periode }}</td>
                    <td>{{ $rk->user?->name ?? '-' }}</td>
                    <td class="text-right">Rp{{ number_format((float)$rk->estimasi_anggaran, 0, ',', '.') }}</td>
                    <td>{{ $rk->label_status }}</td>
                    <td>{{ $rk->link_bukti_dukung ?: 'Belum ada' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center;color:#64748b;padding:16px;">Belum ada data kegiatan pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="footer">Dicetak otomatis dari SIM-KENDALI INFOKOM pada {{ now()->translatedFormat('d F Y, H:i') }} WIB.</p>
</body>
</html>
