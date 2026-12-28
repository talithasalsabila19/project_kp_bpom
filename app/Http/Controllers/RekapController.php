<?php

namespace App\Http\Controllers;

use App\Models\DinasLuar;
use App\Models\KartuKendaliSpj;
use App\Models\RencanaKerja;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RekapController extends Controller
{
    private function gatherData(Request $request): array
    {
        $user = $request->user()->load('subKegiatan');
        $tahun = (int) $request->get('tahun', Carbon::today()->year);
        $periode = $request->get('periode', 'tahunan');
        $minggu = max(1, min(53, (int) $request->get('minggu', Carbon::today()->isoWeek())));
        $bulan = max(1, min(12, (int) $request->get('bulan', Carbon::today()->month)));
        $triwulan = max(1, min(4, (int) $request->get('triwulan', 1)));
        if (! in_array($periode, ['mingguan', 'bulanan', 'triwulanan', 'tahunan'], true)) {
            $periode = 'tahunan';
        }

        $rencanaQuery = RencanaKerja::with(['subKegiatan', 'indikatorPk', 'user'])
            ->where('user_id', $user->id)
            ->where('tahun', $tahun);

        $dinasQuery = DinasLuar::with(['kartuKendaliSpj'])
            ->whereYear('tanggal_berangkat', $tahun)
            ->where(function ($q) use ($user) {
                $q->where('pic_user_id', $user->id)
                    ->orWhereHas('personelLinks', fn ($sub) => $sub->where('user_id', $user->id));
            });

        $spjQuery = KartuKendaliSpj::with('dinasLuar')
            ->whereHas('dinasLuar', fn ($q) => $q->whereYear('tanggal_berangkat', $tahun))
            ->where(function ($q) use ($user) {
                $q->where('pic_user_id', $user->id)
                    ->orWhereHas('dinasLuar.personelLinks', fn ($sub) => $sub->where('user_id', $user->id));
            });

        if ($periode === 'mingguan') {
            $start = Carbon::now()->setISODate($tahun, $minggu, 1)->startOfDay();
            $end = $start->copy()->addDays(6)->endOfDay();
            $labelPeriode = "Minggu ke-{$minggu} ({$start->format('d/m')}–{$end->format('d/m')}) {$tahun}";
        } elseif ($periode === 'bulanan') {
            $start = Carbon::create($tahun, $bulan, 1)->startOfDay();
            $end = $start->copy()->endOfMonth()->endOfDay();
            $labelPeriode = $start->translatedFormat('F Y');
        } elseif ($periode === 'triwulanan') {
            $startMonth = (($triwulan - 1) * 3) + 1;
            $start = Carbon::create($tahun, $startMonth, 1)->startOfDay();
            $end = $start->copy()->addMonths(2)->endOfMonth()->endOfDay();
            $labelPeriode = "3 Bulanan " . ['I (Jan–Mar)', 'II (Apr–Jun)', 'III (Jul–Sep)', 'IV (Okt–Des)'][$triwulan - 1] . " {$tahun}";
        }

        if ($periode !== 'tahunan') {
            $rencanaQuery->where(function ($q) use ($start, $end) {
                $q->whereBetween('tanggal_mulai', [$start->toDateString(), $end->toDateString()])
                    ->orWhereBetween('tanggal_selesai', [$start->toDateString(), $end->toDateString()])
                    ->orWhere(function ($overlap) use ($start, $end) {
                        $overlap->where('tanggal_mulai', '<=', $start->toDateString())
                            ->where('tanggal_selesai', '>=', $end->toDateString());
                    });
            });
            $dinasQuery->whereBetween('tanggal_berangkat', [$start->toDateString(), $end->toDateString()]);
            $spjQuery->whereHas('dinasLuar', fn ($q) => $q->whereBetween('tanggal_berangkat', [$start->toDateString(), $end->toDateString()]));
        } else {
            $labelPeriode = "Rekap Tahunan {$tahun}";
        }

        $kegiatan = $rencanaQuery->orderBy('tanggal_mulai')->get();
        $totalKegiatan = $kegiatan->count();
        $selesai = $kegiatan->where('status_progres', 'selesai')->count();
        $berjalan = $kegiatan->where('status_progres', 'berjalan')->count();
        $tertunda = $kegiatan->where('status_progres', 'tertunda')->count();
        $belumMulai = $kegiatan->where('status_progres', 'belum_mulai')->count();
        $capaian = $totalKegiatan > 0 ? round(($selesai / $totalKegiatan) * 100, 1) : 0;

        $jumlahDinas = $dinasQuery->count();
        $spjList = $spjQuery->get();
        $spjSelesai = $spjList->where('status', 'selesai_tu')->count();
        $spjBelumLengkap = $spjList->whereIn('status', ['menunggu_kelengkapan', 'dalam_proses', 'revisi_berkas'])->count();

        $totalAnggaran = (float) $kegiatan->sum('estimasi_anggaran');

        return compact(
            'user',
            'tahun',
            'periode',
            'minggu',
            'bulan',
            'triwulan',
            'labelPeriode',
            'kegiatan',
            'totalKegiatan',
            'selesai',
            'berjalan',
            'tertunda',
            'belumMulai',
            'capaian',
            'jumlahDinas',
            'spjSelesai',
            'spjBelumLengkap',
            'totalAnggaran'
        );
    }

    public function index(Request $request): View
    {
        $data = $this->gatherData($request);
        return view('rekap.index', $data);
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $data = $this->gatherData($request);
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Kinerja Staf');

        $sheet->setCellValue('A1', 'SIKOM — BBPOM DI BANDAR LAMPUNG');
        $sheet->mergeCells('A1:G1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setARGB('FF004282');

        $sheet->setCellValue('A2', 'Laporan ' . $data['labelPeriode'] . ' — ' . $data['user']->name . ' (NIP: ' . $data['user']->nip . ')');
        $sheet->mergeCells('A2:G2');
        $sheet->getStyle('A2')->getFont()->setSize(10)->getColor()->setARGB('FF64748B');

        // Summary block
        $sheet->fromArray([
            ['Total Kegiatan', $data['totalKegiatan'], 'Selesai', $data['selesai'], 'Berjalan', $data['berjalan'], 'Capaian (%)', $data['capaian'] . '%'],
            ['Jumlah Dinas Luar', $data['jumlahDinas'], 'SPJ Selesai', $data['spjSelesai'], 'SPJ Belum Lengkap', $data['spjBelumLengkap'], 'Total Estimasi', $data['totalAnggaran']],
        ], null, 'A4');
        $sheet->getStyle('A4:H5')->getFont()->setSize(9);

        // Table Header
        $headers = ['No', 'Nama Kegiatan', 'Sub-Kegiatan', 'Periode', 'PIC', 'Estimasi Anggaran (Rp)', 'Status', 'Link Bukti Dukung'];
        $sheet->fromArray($headers, null, 'A7');
        $sheet->getStyle('A7:H7')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF004282']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $row = 8;
        foreach ($data['kegiatan'] as $i => $rk) {
            $sheet->fromArray([
                $i + 1,
                $rk->nama_kegiatan,
                $rk->subKegiatan?->nama ?? '-',
                $rk->label_periode,
                $rk->user?->name ?? '-',
                (float) $rk->estimasi_anggaran,
                $rk->label_status,
                $rk->link_bukti_dukung ?? '-',
            ], null, 'A' . $row);
            $sheet->getStyle('F' . $row)->getNumberFormat()->setFormatCode('#,##0');
            $row++;
        }

        if ($data['kegiatan']->isNotEmpty()) {
            $sheet->getStyle('A7:H' . ($row - 1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFE2E8F0');
        }

        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'rekap-sim-kendali-' . $data['periode'] . '-' . $data['tahun'] . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        $data = $this->gatherData($request);
        $pdf = Pdf::loadView('rekap.pdf', $data)->setPaper('a4', 'landscape');
        $filename = 'rekap-sim-kendali-' . $data['periode'] . '-' . $data['tahun'] . '.pdf';

        return $pdf->download($filename);
    }
}
