<?php

namespace App\Http\Controllers;

use App\Models\DinasLuar;
use App\Models\KartuKendaliSpj;
use App\Models\RencanaKerja;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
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
        $periode = $request->get('periode', 'tahunan'); // tw1, tw2, tw3, tw4, tahunan

        $twMap = [
            'tw1' => [1, 'Triwulan I (Januari–Maret)'],
            'tw2' => [2, 'Triwulan II (April–Juni)'],
            'tw3' => [3, 'Triwulan III (Juli–September)'],
            'tw4' => [4, 'Triwulan IV (Oktober–Desember)'],
        ];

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

        if (isset($twMap[$periode])) {
            $twNum = $twMap[$periode][0];
            $labelPeriode = $twMap[$periode][1] . " {$tahun}";
            $startMonth = ($twNum - 1) * 3 + 1;
            $endMonth = $startMonth + 2;

            // Kegiatan belum selesai tetap terlihat, tidak otomatis dianggap selesai
            $rencanaQuery->where(function ($q) use ($twNum) {
                $q->where('triwulan', $twNum)
                    ->orWhere('status_progres', '!=', 'selesai');
            });
            $dinasQuery->whereBetween(DB::raw('EXTRACT(MONTH FROM tanggal_berangkat)'), [$startMonth, $endMonth]);
            $spjQuery->whereHas('dinasLuar', fn ($q) => $q->whereBetween(DB::raw('EXTRACT(MONTH FROM tanggal_berangkat)'), [$startMonth, $endMonth]));
        } else {
            $labelPeriode = "Rekap Tahunan {$tahun}";
        }

        // Cross-DB safe fallback if running SQLite in automated test
        if (DB::connection()->getDriverName() === 'sqlite' && isset($twMap[$periode])) {
            $twNum = $twMap[$periode][0];
            $startMonth = sprintf('%02d', ($twNum - 1) * 3 + 1);
            $endMonth = sprintf('%02d', ($twNum - 1) * 3 + 3);
            $dinasQuery = DinasLuar::with(['kartuKendaliSpj'])
                ->whereYear('tanggal_berangkat', $tahun)
                ->whereRaw("strftime('%m', tanggal_berangkat) BETWEEN ? AND ?", [$startMonth, $endMonth])
                ->where(function ($q) use ($user) {
                    $q->where('pic_user_id', $user->id)
                        ->orWhereHas('personelLinks', fn ($sub) => $sub->where('user_id', $user->id));
                });
            $spjQuery = KartuKendaliSpj::with('dinasLuar')
                ->whereHas('dinasLuar', fn ($q) => $q->whereYear('tanggal_berangkat', $tahun)
                    ->whereRaw("strftime('%m', tanggal_berangkat) BETWEEN ? AND ?", [$startMonth, $endMonth]))
                ->where(function ($q) use ($user) {
                    $q->where('pic_user_id', $user->id)
                        ->orWhereHas('dinasLuar.personelLinks', fn ($sub) => $sub->where('user_id', $user->id));
                });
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

        $sheet->setCellValue('A1', 'SIM-KENDALI INFOKOM — BBPOM DI BANDAR LAMPUNG');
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
