<?php

namespace App\Http\Controllers\Ketua;

use App\Http\Controllers\Controller;
use App\Models\AdminSystemSetting;
use App\Models\DinasLuar;
use App\Models\PaguSubKegiatan;
use App\Models\RencanaKerja;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RekapController extends Controller
{
    public function index(Request $request): View
    {
        $settings = AdminSystemSetting::query()->first();
        $activeYear = $settings?->tahun_anggaran_aktif ?? (int) now()->year;

        $periode = $request->get('periode', 'triwulanan');
        $tahun = (int) $request->get('tahun', $activeYear);
        $triwulan = (int) $request->get('triwulan', ceil(Carbon::today()->month / 3));
        $statusFilter = $request->get('status', 'semua');
        $activeTab = $request->get('tab', 'rincian');

        $query = RencanaKerja::with(['user:id,name', 'subKegiatan:id,nama', 'indikatorPk:id,kode,nama'])
            ->where('tahun', $tahun);

        if ($periode === 'triwulanan') {
            $query->where('triwulan', $triwulan);
        } elseif ($periode === 'bulanan') {
            $query->where('bulan_ke', (int) $request->get('bulan', Carbon::today()->month));
        }

        if ($statusFilter !== 'semua') {
            $query->where('status_progres', $statusFilter);
        }

        $allItems = (clone $query)->orderBy('tanggal_mulai')->get();
        $totalKegiatan = $allItems->count();
        $selesaiCount = $allItems->where('status_progres', 'selesai')->count();
        $prosesCount = $allItems->where('status_progres', 'berjalan')->count();
        $belumCount = $allItems->whereIn('status_progres', ['belum_mulai', 'tertunda'])->count();
        $penyelesaianPersen = $totalKegiatan > 0 ? (int) round(($selesaiCount / $totalKegiatan) * 100) : 0;

        $paguList = PaguSubKegiatan::with('subKegiatan')->where('tahun', $tahun)->get();
        $dinasList = DinasLuar::with(['pic:id,name', 'subKegiatan:id,nama', 'kartuKendaliSpj'])
            ->whereYear('tanggal_berangkat', $tahun)
            ->whereNotIn('status', ['draft', 'dibatalkan'])
            ->latest('tanggal_berangkat')
            ->get();

        $bulanNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $twNames = [
            1 => 'Triwulan I (Januari–Maret)',
            2 => 'Triwulan II (April–Juni)',
            3 => 'Triwulan III (Juli–September)',
            4 => 'Triwulan IV (Oktober–Desember)',
        ];

        return view('ketua.rekap.index', compact(
            'periode',
            'tahun',
            'triwulan',
            'statusFilter',
            'activeTab',
            'allItems',
            'totalKegiatan',
            'selesaiCount',
            'prosesCount',
            'belumCount',
            'penyelesaianPersen',
            'paguList',
            'dinasList',
            'bulanNames',
            'twNames',
        ));
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $tahun = (int) $request->get('tahun', now()->year);
        $triwulan = $request->integer('triwulan') ?: null;

        $items = RencanaKerja::with(['user:id,name', 'subKegiatan:id,nama', 'indikatorPk:id,kode'])
            ->where('tahun', $tahun)
            ->when($triwulan, fn ($q) => $q->where('triwulan', $triwulan))
            ->orderBy('tanggal_mulai')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Kegiatan');

        $sheet->fromArray(['No', 'Nama Kegiatan', 'Sub-Kegiatan', 'Indikator PK', 'Periode', 'PIC', 'Estimasi Anggaran', 'Status'], null, 'A1');
        $row = 2;
        foreach ($items as $idx => $item) {
            $sheet->fromArray([
                $idx + 1,
                $item->nama_kegiatan,
                $item->subKegiatan?->nama ?? '-',
                $item->indikatorPk?->kode ?? '-',
                $item->label_periode,
                $item->user?->name ?? '-',
                (float) $item->estimasi_anggaran,
                $item->label_status,
            ], null, 'A' . $row);
            $row++;
        }

        $filename = "rekap-kegiatan-tim-{$tahun}" . ($triwulan ? "-tw{$triwulan}" : '') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function exportPdf(Request $request)
    {
        $tahun = (int) $request->get('tahun', now()->year);
        $triwulan = $request->integer('triwulan') ?: null;

        $items = RencanaKerja::with(['user:id,name', 'subKegiatan:id,nama', 'indikatorPk:id,kode'])
            ->where('tahun', $tahun)
            ->when($triwulan, fn ($q) => $q->where('triwulan', $triwulan))
            ->orderBy('tanggal_mulai')
            ->get();

        $paguList = PaguSubKegiatan::with('subKegiatan')->where('tahun', $tahun)->get();

        $pdf = Pdf::loadView('ketua.rekap.pdf', compact('items', 'paguList', 'tahun', 'triwulan'))
            ->setPaper('a4', 'landscape');

        $filename = "laporan-kegiatan-tim-{$tahun}" . ($triwulan ? "-tw{$triwulan}" : '') . '.pdf';

        return $pdf->download($filename);
    }
}
