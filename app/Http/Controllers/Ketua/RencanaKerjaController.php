<?php

namespace App\Http\Controllers\Ketua;

use App\Http\Controllers\Controller;
use App\Models\AdminSystemSetting;
use App\Models\IndikatorPk;
use App\Models\MakStruktur;
use App\Models\MasterKlasifikasiArsip;
use App\Models\Notifikasi;
use App\Models\RencanaKerja;
use App\Models\SubKegiatan;
use App\Models\User;
use App\Services\AuditService;
use App\Services\BudgetService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RencanaKerjaController extends Controller
{
    public function index(Request $request): View
    {
        $settings = AdminSystemSetting::query()->first();
        $activeYear = $settings?->tahun_anggaran_aktif ?? (int) now()->year;

        $totalRk = RencanaKerja::where('tahun', $activeYear)->count();
        $rkBerbukti = RencanaKerja::where('tahun', $activeYear)
            ->whereNotNull('link_bukti_dukung')
            ->where('link_bukti_dukung', '!=', '')
            ->count();
        $capaianPersen = $totalRk > 0 ? (int) round(($rkBerbukti / $totalRk) * 100) : 0;
        $indikatorAktifCount = IndikatorPk::where('is_active', true)->count();
        $kegiatanTertundaCount = RencanaKerja::where('tahun', $activeYear)->where('status_progres', 'tertunda')->count();

        $usulanMenunggu = RencanaKerja::with(['user:id,name,kode_pegawai', 'subKegiatan:id,nama', 'indikatorPk:id,kode,nama', 'klasifikasiArsip:id,kode,nama'])
            ->where('status_dokumen', 'diajukan')
            ->latest()
            ->get();

        $query = RencanaKerja::with(['user:id,name,kode_pegawai,role_id', 'user.role:id,name', 'subKegiatan:id,nama', 'indikatorPk:id,kode,nama', 'klasifikasiArsip:id,kode,nama'])
            ->orderByDesc('tanggal_mulai');

        if ($periode = $request->get('periode')) {
            if ($periode !== 'semua') {
                $query->where('jenis_periode', $periode);
            }
        }
        if ($indikatorId = $request->get('indikator_pk_id')) {
            $query->where('indikator_pk_id', (int) $indikatorId);
        }
        if ($search = trim((string) $request->get('q'))) {
            $like = '%' . mb_strtolower($search) . '%';
            $query->whereRaw('LOWER(nama_kegiatan) LIKE ?', [$like]);
        }

        $items = $query->paginate(15)->withQueryString();
        $indikatorList = IndikatorPk::where('is_active', true)->orderBy('kode')->get();

        return view('ketua.rencana-kerja.index', compact(
            'activeYear',
            'totalRk',
            'rkBerbukti',
            'capaianPersen',
            'indikatorAktifCount',
            'kegiatanTertundaCount',
            'usulanMenunggu',
            'items',
            'indikatorList',
        ));
    }

    public function show(RencanaKerja $rencanaKerja, BudgetService $budgetService): View
    {
        $rencanaKerja->load(['user', 'subKegiatan', 'indikatorPk', 'klasifikasiArsip', 'dinasLuar']);
        $paguSummary = $budgetService->getSummary(
            (int) $rencanaKerja->sub_kegiatan_id,
            (int) $rencanaKerja->tahun,
            (float) $rencanaKerja->nominal_komitmen
        );
        $sisaSaatIni = $paguSummary['sisa_pagu'] ?? 0;
        $estimasiKebutuhan = (float) $rencanaKerja->estimasi_anggaran;
        $estimasiSetelahAcc = $sisaSaatIni - ($rencanaKerja->nominal_komitmen > 0 ? 0 : $estimasiKebutuhan);

        return view('ketua.rencana-kerja.show', compact(
            'rencanaKerja',
            'paguSummary',
            'sisaSaatIni',
            'estimasiKebutuhan',
            'estimasiSetelahAcc',
        ));
    }

    public function approve(Request $request, RencanaKerja $rencanaKerja, BudgetService $budgetService): RedirectResponse
    {
        $validated = $request->validate([
            'catatan_pimpinan' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($rencanaKerja, $validated, $budgetService): void {
            if ((float) $rencanaKerja->nominal_komitmen <= 0 && (float) $rencanaKerja->estimasi_anggaran > 0) {
                $budgetService->adjustCommitment(
                    (int) $rencanaKerja->sub_kegiatan_id,
                    (int) $rencanaKerja->tahun,
                    0.0,
                    (float) $rencanaKerja->estimasi_anggaran,
                    'ACC Rencana Kerja: ' . $rencanaKerja->nama_kegiatan
                );
                $rencanaKerja->nominal_komitmen = (float) $rencanaKerja->estimasi_anggaran;
            }

            $rencanaKerja->status_dokumen = 'disetujui';
            $rencanaKerja->catatan_pimpinan = $validated['catatan_pimpinan'] ?? $rencanaKerja->catatan_pimpinan;
            $rencanaKerja->save();

            Notifikasi::create([
                'user_id' => $rencanaKerja->user_id,
                'tipe' => 'rencana_kerja',
                'judul' => 'Rencana Kerja Disetujui Ketua Tim',
                'pesan' => "Usulan \"{$rencanaKerja->nama_kegiatan}\" telah di-ACC oleh Ketua Tim.",
                'tautan' => route('rencana-kerja.show', $rencanaKerja->id),
                'referensi_tipe' => 'rencana_kerja',
                'referensi_id' => $rencanaKerja->id,
                'level' => 'success',
            ]);

            AuditService::log(
                'acc_rencana_kerja',
                'rencana_kerja',
                $rencanaKerja->id,
                ['status_dokumen' => 'diajukan'],
                ['status_dokumen' => 'disetujui', 'catatan_pimpinan' => $rencanaKerja->catatan_pimpinan],
                "Ketua Tim menyetujui rencana kerja: {$rencanaKerja->nama_kegiatan}"
            );
        });

        return redirect()
            ->route('ketua.rencana-kerja.index')
            ->with('success', "Rencana kerja \"{$rencanaKerja->nama_kegiatan}\" berhasil disetujui (ACC).");
    }

    public function reject(Request $request, RencanaKerja $rencanaKerja, BudgetService $budgetService): RedirectResponse
    {
        $validated = $request->validate([
            'catatan_pimpinan' => ['nullable', 'string', 'max:1000'],
            'mode' => ['nullable', 'in:revisi,tolak'],
        ]);

        $newStatus = ($validated['mode'] ?? 'revisi') === 'tolak' ? 'ditolak' : 'revisi';

        DB::transaction(function () use ($rencanaKerja, $validated, $newStatus, $budgetService): void {
            if ((float) $rencanaKerja->nominal_komitmen > 0) {
                $budgetService->releaseRencanaKerjaCommitment($rencanaKerja);
                $rencanaKerja->nominal_komitmen = 0;
            }

            $rencanaKerja->status_dokumen = $newStatus;
            $rencanaKerja->catatan_pimpinan = $validated['catatan_pimpinan'] ?? 'Perlu penyesuaian target atau jadwal sesuai arahan Ketua Tim.';
            $rencanaKerja->save();

            Notifikasi::create([
                'user_id' => $rencanaKerja->user_id,
                'tipe' => 'rencana_kerja',
                'judul' => $newStatus === 'ditolak' ? 'Usulan Rencana Kerja Ditolak' : 'Usulan Rencana Kerja Perlu Revisi',
                'pesan' => "Usulan \"{$rencanaKerja->nama_kegiatan}\" dikembalikan: {$rencanaKerja->catatan_pimpinan}",
                'tautan' => route('rencana-kerja.show', $rencanaKerja->id),
                'referensi_tipe' => 'rencana_kerja',
                'referensi_id' => $rencanaKerja->id,
                'level' => 'warning',
            ]);

            AuditService::log(
                'tolak_rencana_kerja',
                'rencana_kerja',
                $rencanaKerja->id,
                ['status_dokumen' => 'diajukan'],
                ['status_dokumen' => $newStatus, 'catatan_pimpinan' => $rencanaKerja->catatan_pimpinan],
                "Ketua Tim mengembalikan rencana kerja ({$newStatus}): {$rencanaKerja->nama_kegiatan}"
            );
        });

        return redirect()
            ->route('ketua.rencana-kerja.index')
            ->with('success', "Usulan \"{$rencanaKerja->nama_kegiatan}\" dikembalikan untuk {$newStatus}.");
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $settings = AdminSystemSetting::query()->first();
        $tahunDefault = $settings?->tahun_anggaran_aktif ?? (int) Carbon::today()->year;

        $subKegiatanList = SubKegiatan::where('is_active', true)->orderBy('kode')->get();
        $indikatorPkList = IndikatorPk::where('is_active', true)->orderBy('kode')->get();
        $arsipList = MasterKlasifikasiArsip::where('is_active', true)->orderBy('kode')->get();
        $makList = MakStruktur::where('is_active', true)->where('level', 'akun')->orderBy('kode')->get();

        $pegawaiList = User::with('role')
            ->where('is_active', true)
            ->whereHas('role', fn ($q) => $q->whereIn('name', ['staff', 'ketua_tim']))
            ->orderBy('name')
            ->get();

        $riwayatSingkat = RencanaKerja::with(['subKegiatan', 'klasifikasiArsip'])
            ->where('user_id', $user->id)
            ->latest()
            ->take(3)
            ->get();

        return view('ketua.rencana-kerja.create', compact(
            'user',
            'tahunDefault',
            'subKegiatanList',
            'indikatorPkList',
            'arsipList',
            'makList',
            'pegawaiList',
            'riwayatSingkat',
        ));
    }

    public function store(Request $request, BudgetService $budgetService): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'sub_kegiatan_id' => ['required', 'exists:sub_kegiatan,id'],
            'indikator_pk_id' => ['nullable', 'exists:indikator_pk,id'],
            'klasifikasi_arsip_id' => ['nullable', 'exists:master_klasifikasi_arsip,id'],
            'pic_user_id' => ['nullable', 'exists:users,id'],
            'jenis_periode' => ['required', 'in:harian,mingguan,bulanan,triwulanan'],
            'tahun' => ['required', 'integer', 'min:2024', 'max:2035'],
            'minggu_ke' => ['nullable', 'integer', 'min:1', 'max:53'],
            'bulan_ke' => ['nullable', 'integer', 'min:1', 'max:12'],
            'triwulan' => ['nullable', 'integer', 'min:1', 'max:4'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'estimasi_anggaran' => ['nullable', 'numeric', 'min:0'],
            'keterangan_anggaran' => ['nullable', 'string', 'max:1000'],
            'butuh_dinas_luar' => ['required', 'boolean'],
            'status_progres' => ['nullable', 'in:belum_mulai,berjalan,selesai,tertunda'],
            'link_bukti_dukung' => ['nullable', 'url', 'max:500'],
        ]);

        $mulai = Carbon::parse($validated['tanggal_mulai']);
        $estimasi = (float) ($validated['estimasi_anggaran'] ?? 0);
        $targetUserId = (int) ($validated['pic_user_id'] ?? $request->user()->id);
        $statusProgres = $validated['status_progres'] ?? 'belum_mulai';

        $data = [
            'user_id' => $targetUserId,
            'sub_kegiatan_id' => (int) $validated['sub_kegiatan_id'],
            'indikator_pk_id' => $validated['indikator_pk_id'] ?? null,
            'klasifikasi_arsip_id' => $validated['klasifikasi_arsip_id'] ?? null,
            'nama_kegiatan' => $validated['nama_kegiatan'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'jenis_periode' => $validated['jenis_periode'],
            'tahun' => (int) $validated['tahun'],
            'minggu_ke' => $validated['minggu_ke'] ?? null,
            'bulan_ke' => $validated['bulan_ke'] ?? $mulai->month,
            'triwulan' => $validated['triwulan'] ?? (int) ceil($mulai->month / 3),
            'tanggal_mulai' => $validated['tanggal_mulai'],
            'tanggal_selesai' => $validated['tanggal_selesai'],
            'estimasi_anggaran' => $estimasi,
            'nominal_komitmen' => $estimasi,
            'keterangan_anggaran' => $validated['keterangan_anggaran'] ?? null,
            'butuh_dinas_luar' => (bool) $validated['butuh_dinas_luar'],
            'status_dokumen' => 'disetujui',
            'status_progres' => $statusProgres,
            'progres_persen' => match ($statusProgres) {
                'selesai' => 100,
                'berjalan' => 40,
                'tertunda' => 20,
                default => 0,
            },
            'link_bukti_dukung' => $validated['link_bukti_dukung'] ?? null,
            'catatan_pimpinan' => 'Ditambahkan & disetujui langsung oleh Ketua Tim.',
        ];

        $rk = DB::transaction(function () use ($data, $estimasi, $budgetService, $request, $targetUserId) {
            if ($estimasi > 0) {
                $budgetService->adjustCommitment(
                    $data['sub_kegiatan_id'],
                    $data['tahun'],
                    0.0,
                    $estimasi,
                    'Rencana Kerja Ketua: ' . $data['nama_kegiatan']
                );
            }

            $created = RencanaKerja::create($data);

            if ($targetUserId !== $request->user()->id) {
                Notifikasi::create([
                    'user_id' => $targetUserId,
                    'tipe' => 'rencana_kerja',
                    'judul' => 'Penugasan Rencana Kerja Baru',
                    'pesan' => "Ketua Tim menugaskan rencana kerja \"{$created->nama_kegiatan}\" kepada Anda.",
                    'tautan' => route('rencana-kerja.show', $created->id),
                    'referensi_tipe' => 'rencana_kerja',
                    'referensi_id' => $created->id,
                    'level' => 'info',
                ]);
            }

            AuditService::log(
                'buat_rencana_kerja_ketua',
                'rencana_kerja',
                $created->id,
                null,
                $created->only(['nama_kegiatan', 'sub_kegiatan_id', 'estimasi_anggaran', 'status_dokumen']),
                'Ketua Tim membuat rencana kerja: ' . $created->nama_kegiatan
            );

            return $created;
        });

        return redirect()->route('ketua.rencana-kerja.success', $rk);
    }

    public function success(RencanaKerja $rencanaKerja): View
    {
        $rencanaKerja->load(['user', 'subKegiatan', 'indikatorPk', 'klasifikasiArsip']);

        return view('ketua.rencana-kerja.success', compact('rencanaKerja'));
    }
}
