<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminIndikatorPkController;
use App\Http\Controllers\AdminJadwalLayananController;
use App\Http\Controllers\AdminMakController;
use App\Http\Controllers\AdminPegawaiController;
use App\Http\Controllers\AdminProfilController;
use App\Http\Controllers\AdminSubKegiatanController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DinasLuarController;
use App\Http\Controllers\KartuKendaliSpjController;
use App\Http\Controllers\Ketua\AnggaranController as KetuaAnggaranController;
use App\Http\Controllers\Ketua\DashboardController as KetuaDashboardController;
use App\Http\Controllers\Ketua\DinasLuarController as KetuaDinasLuarController;
use App\Http\Controllers\Ketua\LayananPublikController as KetuaLayananPublikController;
use App\Http\Controllers\Ketua\ProfilController as KetuaProfilController;
use App\Http\Controllers\Ketua\RekapController as KetuaRekapController;
use App\Http\Controllers\Ketua\RencanaKerjaController as KetuaRencanaKerjaController;
use App\Http\Controllers\Ketua\SpjController as KetuaSpjController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\RencanaKerjaController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check()
    ? redirect()->route(match (true) {
        auth()->user()->hasRole('admin_sistem') => 'admin.dashboard',
        auth()->user()->hasRole('ketua_tim') => 'ketua.dashboard',
        default => 'dashboard',
    })
    : redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'role:admin_sistem'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // 1. Dashboard Admin Sistem
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // 2a. Data Master — Pegawai & Akun Pengguna
        Route::prefix('pegawai')->name('pegawai.')->group(function () {
            Route::get('/', [AdminPegawaiController::class, 'index'])->name('index');
            Route::post('/', [AdminPegawaiController::class, 'store'])->name('store');
            Route::put('/{user}', [AdminPegawaiController::class, 'update'])->whereNumber('user')->name('update');
            Route::patch('/{user}/status', [AdminPegawaiController::class, 'toggleStatus'])->whereNumber('user')->name('status');
            Route::delete('/{user}', [AdminPegawaiController::class, 'destroy'])->whereNumber('user')->name('destroy');
        });

        // 2b. Data Master — Kegiatan & Sub-Kegiatan (Klasifikasi Arsip OT, PM, HM)
        Route::prefix('sub-kegiatan')->name('sub-kegiatan.')->group(function () {
            Route::get('/', [AdminSubKegiatanController::class, 'index'])->name('index');
            Route::post('/', [AdminSubKegiatanController::class, 'store'])->name('store');
            Route::put('/{subKegiatan}', [AdminSubKegiatanController::class, 'update'])->whereNumber('subKegiatan')->name('update');
            Route::delete('/{subKegiatan}', [AdminSubKegiatanController::class, 'destroy'])->whereNumber('subKegiatan')->name('destroy');
        });

        // 2c. Data Master — MAK & Struktur Anggaran
        Route::prefix('mak')->name('mak.')->group(function () {
            Route::get('/', [AdminMakController::class, 'index'])->name('index');
            Route::post('/', [AdminMakController::class, 'store'])->name('store');
            Route::put('/{mak}', [AdminMakController::class, 'update'])->whereNumber('mak')->name('update');
            Route::delete('/{mak}', [AdminMakController::class, 'destroy'])->whereNumber('mak')->name('destroy');
        });

        // 2d. Data Master — Indikator Perjanjian Kinerja
        Route::prefix('indikator-pk')->name('indikator-pk.')->group(function () {
            Route::get('/', [AdminIndikatorPkController::class, 'index'])->name('index');
            Route::post('/', [AdminIndikatorPkController::class, 'store'])->name('store');
            Route::put('/{indikatorPk}', [AdminIndikatorPkController::class, 'update'])->whereNumber('indikatorPk')->name('update');
            Route::delete('/{indikatorPk}', [AdminIndikatorPkController::class, 'destroy'])->whereNumber('indikatorPk')->name('destroy');
        });

        // 3. Jadwal Petugas Layanan Publik (Tatap Muka, CMB, MPP)
        Route::prefix('layanan/{jenis}')
            ->whereIn('jenis', ['tatap-muka', 'cmb', 'mpp'])
            ->name('layanan.')
            ->group(function () {
                Route::get('/', [AdminJadwalLayananController::class, 'index'])->name('index');
                Route::post('/', [AdminJadwalLayananController::class, 'store'])->name('store');
                Route::put('/{jadwal}', [AdminJadwalLayananController::class, 'update'])->whereNumber('jadwal')->name('update');
                Route::put('/{jadwal}/ganti-petugas', [AdminJadwalLayananController::class, 'replaceOfficers'])->whereNumber('jadwal')->name('replace');
                Route::delete('/{jadwal}', [AdminJadwalLayananController::class, 'destroy'])->whereNumber('jadwal')->name('destroy');
            });

        // 4. Profil Admin Sistem
        Route::prefix('profil')->name('profil.')->group(function () {
            Route::get('/', [AdminProfilController::class, 'show'])->name('index');
            Route::put('/', [AdminProfilController::class, 'update'])->name('update');
            Route::put('/password', [AdminProfilController::class, 'updatePassword'])->name('password');
        });

        // Pengalihan route Admin lama ke modul resmi baru
        Route::redirect('/users', '/admin/pegawai', 301);
        Route::redirect('/employees', '/admin/pegawai', 301);
        Route::redirect('/master-data', '/admin/mak', 301);
        Route::redirect('/budgets', '/admin/mak', 301);
        Route::redirect('/settings', '/admin/profil', 301);
        Route::redirect('/activities', '/admin/dashboard', 301);
        Route::redirect('/trips', '/admin/dashboard', 301);
        Route::redirect('/spj', '/admin/dashboard', 301);
        Route::redirect('/reports', '/admin/dashboard', 301);
    });

Route::middleware(['auth', 'role:ketua_tim'])
    ->prefix('ketua')
    ->name('ketua.')
    ->group(function () {
        Route::get('/dashboard', [KetuaDashboardController::class, 'index'])->name('dashboard');

        // Rencana Kerja & Indikator PK
        Route::prefix('rencana-kerja')->name('rencana-kerja.')->group(function () {
            Route::get('/', [KetuaRencanaKerjaController::class, 'index'])->name('index');
            Route::get('/tambah', [KetuaRencanaKerjaController::class, 'create'])->name('create');
            Route::post('/', [KetuaRencanaKerjaController::class, 'store'])->name('store');
            Route::get('/{rencanaKerja}/berhasil', [KetuaRencanaKerjaController::class, 'success'])->whereNumber('rencanaKerja')->name('success');
            Route::get('/{rencanaKerja}', [KetuaRencanaKerjaController::class, 'show'])->whereNumber('rencanaKerja')->name('show');
            Route::post('/{rencanaKerja}/approve', [KetuaRencanaKerjaController::class, 'approve'])->whereNumber('rencanaKerja')->name('approve');
            Route::post('/{rencanaKerja}/reject', [KetuaRencanaKerjaController::class, 'reject'])->whereNumber('rencanaKerja')->name('reject');
        });

        // Dinas Luar
        Route::prefix('dinas-luar')->name('dinas-luar.')->group(function () {
            Route::get('/', [KetuaDinasLuarController::class, 'index'])->name('index');
            Route::get('/menunggu-validasi', [KetuaDinasLuarController::class, 'pending'])->name('pending');
            Route::get('/tambah', [KetuaDinasLuarController::class, 'create'])->name('create');
            Route::post('/cek-bentrok', [KetuaDinasLuarController::class, 'checkConflict'])->name('check-conflict');
            Route::post('/', [KetuaDinasLuarController::class, 'store'])->name('store');
            Route::get('/{dinasLuar}/berhasil', [KetuaDinasLuarController::class, 'success'])->whereNumber('dinasLuar')->name('success');
            Route::get('/{dinasLuar}', [KetuaDinasLuarController::class, 'show'])->whereNumber('dinasLuar')->name('show');
            Route::post('/{dinasLuar}/approve', [KetuaDinasLuarController::class, 'approve'])->whereNumber('dinasLuar')->name('approve');
            Route::post('/{dinasLuar}/reject', [KetuaDinasLuarController::class, 'reject'])->whereNumber('dinasLuar')->name('reject');
        });

        // Layanan Publik (terintegrasi penuh dengan Admin Sistem)
        Route::prefix('layanan')->name('layanan.')->group(function () {
            Route::get('/tambah', [KetuaLayananPublikController::class, 'create'])->name('create');
            Route::post('/cek-bentrok', [KetuaLayananPublikController::class, 'checkConflict'])->name('check-conflict');
            Route::post('/', [KetuaLayananPublikController::class, 'store'])->name('store');
            Route::prefix('{jenis}')
                ->whereIn('jenis', ['tatap-muka', 'cmb', 'mpp'])
                ->group(function () {
                    Route::get('/', [KetuaLayananPublikController::class, 'index'])->name('index');
                    Route::put('/{jadwal}/ganti-petugas', [KetuaLayananPublikController::class, 'replaceOfficers'])->whereNumber('jadwal')->name('replace');
                    Route::delete('/{jadwal}', [KetuaLayananPublikController::class, 'destroy'])->whereNumber('jadwal')->name('destroy');
                });
        });

        // Kartu Kendali SPJ
        Route::prefix('spj')->name('spj.')->group(function () {
            Route::get('/', [KetuaSpjController::class, 'index'])->name('index');
            Route::get('/belum-lengkap', [KetuaSpjController::class, 'overdue'])->name('overdue');
            Route::get('/{spj}', [KetuaSpjController::class, 'show'])->whereNumber('spj')->name('show');
            Route::put('/{spj}/drive', [KetuaSpjController::class, 'updateDrive'])->whereNumber('spj')->name('drive');
            Route::post('/{spj}/remind', [KetuaSpjController::class, 'remind'])->whereNumber('spj')->name('remind');
            Route::post('/{spj}/revisi', [KetuaSpjController::class, 'revisi'])->whereNumber('spj')->name('revisi');
            Route::post('/{spj}/forward', [KetuaSpjController::class, 'forward'])->whereNumber('spj')->name('forward');
        });

        // Pemantauan Anggaran & Realisasi
        Route::prefix('anggaran')->name('anggaran.')->group(function () {
            Route::get('/', [KetuaAnggaranController::class, 'index'])->name('index');
            Route::get('/sub-kegiatan/{subKegiatan}', [KetuaAnggaranController::class, 'subKegiatan'])->whereNumber('subKegiatan')->name('sub-kegiatan');
        });

        // Rekap Kegiatan & Unduh
        Route::prefix('rekap')->name('rekap.')->group(function () {
            Route::get('/', [KetuaRekapController::class, 'index'])->name('index');
            Route::get('/export-excel', [KetuaRekapController::class, 'exportExcel'])->name('export.excel');
            Route::get('/export-pdf', [KetuaRekapController::class, 'exportPdf'])->name('export.pdf');
        });

        // Profil & Pengaturan Akun
        Route::prefix('profil')->name('profil.')->group(function () {
            Route::get('/', [KetuaProfilController::class, 'show'])->name('index');
            Route::put('/', [KetuaProfilController::class, 'update'])->name('update');
            Route::put('/password', [KetuaProfilController::class, 'updatePassword'])->name('password');
            Route::put('/preferensi', [KetuaProfilController::class, 'updatePreferences'])->name('preferences');
        });
    });

Route::middleware(['auth', 'role:staff'])->group(function () {
    // Dashboard Staff
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Rencana Kerja
    Route::prefix('rencana-kerja')->name('rencana-kerja.')->group(function () {
        Route::get('/', [RencanaKerjaController::class, 'index'])->name('index');
        Route::get('/tambah', [RencanaKerjaController::class, 'create'])->name('create');
        Route::get('/pagu-summary', [RencanaKerjaController::class, 'paguSummary'])->name('pagu-summary');
        Route::post('/', [RencanaKerjaController::class, 'store'])->name('store');
        Route::get('/{rencanaKerja}/berhasil', [RencanaKerjaController::class, 'success'])->name('success');
        Route::get('/{rencanaKerja}', [RencanaKerjaController::class, 'show'])->name('show');
        Route::get('/{rencanaKerja}/edit', [RencanaKerjaController::class, 'edit'])->name('edit');
        Route::put('/{rencanaKerja}', [RencanaKerjaController::class, 'update'])->name('update');
        Route::delete('/{rencanaKerja}', [RencanaKerjaController::class, 'destroy'])->name('destroy');
    });

    // Dinas Luar
    Route::prefix('dinas-luar')->name('dinas-luar.')->group(function () {
        Route::get('/tambah', [DinasLuarController::class, 'create'])->name('create');
        Route::post('/cek-bentrok', [DinasLuarController::class, 'checkConflict'])->name('check-conflict');
        Route::post('/', [DinasLuarController::class, 'store'])->name('store');
        Route::get('/jadwal-saya', [DinasLuarController::class, 'jadwalSaya'])->name('jadwal-saya');
        Route::get('/kalender-tim', [DinasLuarController::class, 'kalenderTim'])->name('kalender-tim');
        Route::get('/{dinasLuar}/berhasil', [DinasLuarController::class, 'success'])->name('success');
        Route::get('/{dinasLuar}/persiapan', [DinasLuarController::class, 'persiapan'])->name('persiapan');
        Route::put('/{dinasLuar}/persiapan', [DinasLuarController::class, 'updatePersiapan'])->name('persiapan.update');
        Route::put('/{dinasLuar}/nomor-st', [DinasLuarController::class, 'updateNomorSt'])->name('nomor-st.update');
        Route::get('/{dinasLuar}', [DinasLuarController::class, 'show'])->name('show');
        Route::delete('/{dinasLuar}', [DinasLuarController::class, 'destroy'])->name('destroy');
    });

    // Kartu Kendali SPJ
    Route::prefix('spj')->name('spj.')->group(function () {
        Route::get('/', [KartuKendaliSpjController::class, 'index'])->name('index');
        Route::get('/{spj}', [KartuKendaliSpjController::class, 'show'])->name('show');
        Route::put('/{spj}', [KartuKendaliSpjController::class, 'update'])->name('update');
        Route::post('/{spj}/pengeluaran', [KartuKendaliSpjController::class, 'storePengeluaran'])->name('pengeluaran.store');
        Route::delete('/{spj}/pengeluaran/{pengeluaran}', [KartuKendaliSpjController::class, 'destroyPengeluaran'])->name('pengeluaran.destroy');
    });

    // Rekap Triwulan & Unduh
    Route::prefix('rekap')->name('rekap.')->group(function () {
        Route::get('/', [RekapController::class, 'index'])->name('index');
        Route::get('/export-excel', [RekapController::class, 'exportExcel'])->name('export.excel');
        Route::get('/export-pdf', [RekapController::class, 'exportPdf'])->name('export.pdf');
    });

    // Notifikasi
    Route::prefix('notifikasi')->name('notifikasi.')->group(function () {
        Route::get('/', [NotifikasiController::class, 'index'])->name('index');
        Route::post('/baca-semua', [NotifikasiController::class, 'markAllRead'])->name('read-all');
        Route::post('/{notifikasi}/baca', [NotifikasiController::class, 'markRead'])->name('read');
    });

    // Profil & Pengaturan
    Route::prefix('profil')->name('profil.')->group(function () {
        Route::get('/', [ProfileController::class, 'show'])->name('index');
        Route::put('/', [ProfileController::class, 'update'])->name('update');
        Route::put('/password', [ProfileController::class, 'updatePassword'])->name('password');
        Route::put('/preferensi', [ProfileController::class, 'updatePreferences'])->name('preferences');
    });
});
