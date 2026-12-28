<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminWorkspaceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DinasLuarController;
use App\Http\Controllers\KartuKendaliSpjController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\RencanaKerjaController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check()
    ? redirect()->route(auth()->user()->hasRole('admin_sistem') ? 'admin.dashboard' : 'dashboard')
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
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])
            ->name('dashboard');
        Route::get('/{section}', [AdminWorkspaceController::class, 'index'])
            ->whereIn('section', [
                'users',
                'employees',
                'master-data',
                'budgets',
                'activities',
                'trips',
                'spj',
                'reports',
                'settings',
            ])
            ->name('workspace');
        Route::post('/{section}', [AdminWorkspaceController::class, 'store'])
            ->whereIn('section', ['users', 'employees', 'master-data', 'budgets'])
            ->name('records.store');
        Route::put('/settings', [AdminWorkspaceController::class, 'updateSettings'])
            ->name('settings.update');
        Route::put('/{section}/{record}', [AdminWorkspaceController::class, 'update'])
            ->whereIn('section', ['users', 'employees', 'master-data', 'budgets'])
            ->whereNumber('record')
            ->name('records.update');
        Route::patch('/{section}/{record}/status', [AdminWorkspaceController::class, 'toggleStatus'])
            ->whereIn('section', ['users', 'master-data'])
            ->whereNumber('record')
            ->name('records.status');
        Route::post('/users/{user}/reset-password', [AdminWorkspaceController::class, 'resetPassword'])
            ->whereNumber('user')
            ->name('users.reset-password');
        Route::get('/reports/export/{format}', [AdminWorkspaceController::class, 'exportReport'])
            ->whereIn('format', ['excel', 'pdf'])
            ->name('reports.export');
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
