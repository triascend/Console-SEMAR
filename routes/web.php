<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicLaporController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Root URL: Redirect langsung ke halaman Login Konsol SEMAR (interaksi warga dipusatkan via Mobile Android)
Route::get('/', function () {
    return redirect()->route('login');
})->name('home');

// Direktori RT Mitra Publik (Daftar RT terdaftar di platform SEMAR)
Route::get('/directory', [\App\Http\Controllers\PublicDirectoryController::class, 'index'])->name('public.directory');

// Tenant Public Portal Scoped by Slug (/{rt:slug}/lapor, /{rt:slug}/tracking, /{rt:slug}/cek-iuran)
Route::prefix('{rt:slug}')
    ->where(['rt' => '^(?!admin|login|logout|register|profile|dashboard|api|build|images|up).*$'])
    ->name('tenant.')
    ->group(function () {
        Route::get('/lapor', [PublicLaporController::class, 'index'])->name('lapor.index');
        Route::post('/lapor', [PublicLaporController::class, 'store'])
            ->middleware('throttle:30,1')
            ->name('lapor.store');

        Route::post('/api/check-nik', [PublicLaporController::class, 'checkNik'])
            ->middleware('throttle:15,1')
            ->name('nik.check');

        Route::get('/api/search-penduduk', [PublicLaporController::class, 'searchPenduduk'])
            ->middleware('throttle:60,1')
            ->name('penduduk.search');

        Route::get('/tracking', [PublicLaporController::class, 'trackingIndex'])->name('tracking.index');
        Route::get('/tracking/{tracking_id}', [PublicLaporController::class, 'trackingShow'])->name('tracking.show');

        Route::get('/cek-iuran', [\App\Http\Controllers\PublicIuranController::class, 'index'])->name('iuran.index');
    });

// Legacy Public Routes (Default to RT 14 / System Default)
Route::get('/lapor', [PublicLaporController::class, 'index'])->name('public.lapor.index');
Route::post('/lapor', [PublicLaporController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('public.lapor.store');

Route::post('/api/public/check-nik', [PublicLaporController::class, 'checkNik'])
    ->middleware('throttle:15,1')
    ->name('public.nik.check');

Route::get('/api/public/search-penduduk', [PublicLaporController::class, 'searchPenduduk'])
    ->middleware('throttle:60,1')
    ->name('public.penduduk.search');

Route::get('/tracking', [PublicLaporController::class, 'trackingIndex'])->name('public.tracking.index');
Route::get('/tracking/{tracking_id}', [PublicLaporController::class, 'trackingShow'])->name('public.tracking.show');

// Public Portal Cek Iuran Warga (Transparansi Iuran)
Route::middleware('module.enabled:iuran')->group(function () {
    Route::get('/cek-iuran', [\App\Http\Controllers\PublicIuranController::class, 'index'])->name('public.iuran.index');
});

Route::get('/dashboard', function () {
    return redirect()->route('admin.dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');

    // Modul Penduduk
    Route::middleware('permission:penduduk')->group(function () {
        Route::get('/penduduk', [\App\Http\Controllers\Admin\PendudukController::class, 'index'])->name('penduduk.index');
        Route::post('/penduduk', [\App\Http\Controllers\Admin\PendudukController::class, 'store'])->name('penduduk.store');
        Route::put('/penduduk/{penduduk}', [\App\Http\Controllers\Admin\PendudukController::class, 'update'])->name('penduduk.update');
        Route::delete('/penduduk/{penduduk}', [\App\Http\Controllers\Admin\PendudukController::class, 'destroy'])->name('penduduk.destroy');
        Route::put('/penduduk/{penduduk}/validasi', [\App\Http\Controllers\Admin\PendudukController::class, 'validasi'])->name('penduduk.validasi');
        Route::put('/penduduk/{penduduk}/mutasi', [\App\Http\Controllers\Admin\PendudukController::class, 'mutasi'])->name('penduduk.mutasi');
        Route::get('/penduduk/{penduduk}/dokumen/{type}', [\App\Http\Controllers\Admin\PendudukController::class, 'dokumen'])
            ->name('penduduk.dokumen')
            ->where('type', 'ktp|kk');
        Route::post('/penduduk/{penduduk}/log-unmask', [\App\Http\Controllers\Admin\PendudukController::class, 'logUnmask'])
            ->name('penduduk.log-unmask');
        Route::get('/pendatang/{pendatang}/dokumen', [\App\Http\Controllers\Admin\PendudukController::class, 'dokumenPendatang'])
            ->name('pendatang.dokumen');
    });

    // Modul Keuangan (Kas RT) - Optional Add-on Module
    Route::middleware(['module.enabled:keuangan', 'permission:keuangan'])->group(function () {
        Route::get('/keuangan', [\App\Http\Controllers\Admin\KeuanganController::class, 'index'])->name('keuangan.index');
        Route::post('/keuangan', [\App\Http\Controllers\Admin\KeuanganController::class, 'store'])->name('keuangan.store');
        Route::delete('/keuangan/{keuangan}', [\App\Http\Controllers\Admin\KeuanganController::class, 'destroy'])->name('keuangan.destroy');
    });

    // Modul Iuran Warga - Optional Add-on Module
    Route::middleware(['module.enabled:iuran', 'permission:iuran'])->group(function () {
        Route::get('/iuran', [\App\Http\Controllers\Admin\IuranController::class, 'index'])->name('iuran.index');
        Route::post('/iuran/bayar', [\App\Http\Controllers\Admin\IuranController::class, 'bayar'])->name('iuran.bayar');
        Route::delete('/iuran/{iuran}/batal', [\App\Http\Controllers\Admin\IuranController::class, 'batal'])->name('iuran.batal');

        // Iuran Harian Warga
        Route::post('/iuran/harian/bayar', [\App\Http\Controllers\Admin\IuranController::class, 'bayarHarian'])->name('iuran.harian.bayar');
        Route::delete('/iuran/harian/{iuran}/batal', [\App\Http\Controllers\Admin\IuranController::class, 'batalHarian'])->name('iuran.harian.batal');

        // Kelola Kategori & Tarif Iuran
        Route::post('/iuran/tarif', [\App\Http\Controllers\Admin\TarifIuranController::class, 'store'])->name('iuran.tarif.store');
        Route::put('/iuran/tarif/{tarif}', [\App\Http\Controllers\Admin\TarifIuranController::class, 'update'])->name('iuran.tarif.update');
        Route::delete('/iuran/tarif/{tarif}', [\App\Http\Controllers\Admin\TarifIuranController::class, 'destroy'])->name('iuran.tarif.destroy');
        Route::put('/iuran/warga/{penduduk}/tarif', [\App\Http\Controllers\Admin\IuranController::class, 'updateTarifWarga'])->name('iuran.warga.tarif');
    });

    // Modul Pengaduan - Optional Add-on Module
    Route::middleware(['module.enabled:pengaduan', 'permission:pengaduan'])->group(function () {
        Route::get('/pengaduan', [\App\Http\Controllers\Admin\PengaduanController::class, 'index'])->name('pengaduan.index');
        Route::put('/pengaduan/{pengaduan}/status', [\App\Http\Controllers\Admin\PengaduanController::class, 'updateStatus'])->name('pengaduan.update-status');
        Route::delete('/pengaduan/{pengaduan}', [\App\Http\Controllers\Admin\PengaduanController::class, 'destroy'])->name('pengaduan.destroy');
    });

    // Modul Bank Sampah - Optional Add-on Module
    Route::middleware(['module.enabled:bank_sampah', 'permission:bank_sampah'])->group(function () {
        Route::get('/bank-sampah', [\App\Http\Controllers\Admin\BankSampahController::class, 'index'])->name('bank-sampah.index');
        Route::put('/bank-sampah/setting', [\App\Http\Controllers\Admin\BankSampahController::class, 'updateSetting'])->name('bank-sampah.setting');

        Route::post('/bank-sampah/kategori', [\App\Http\Controllers\Admin\BankSampahController::class, 'storeKategori'])->name('bank-sampah.kategori.store');
        Route::put('/bank-sampah/kategori/{kategori}', [\App\Http\Controllers\Admin\BankSampahController::class, 'updateKategori'])->name('bank-sampah.kategori.update');
        Route::delete('/bank-sampah/kategori/{kategori}', [\App\Http\Controllers\Admin\BankSampahController::class, 'destroyKategori'])->name('bank-sampah.kategori.destroy');

        Route::post('/bank-sampah/setoran', [\App\Http\Controllers\Admin\BankSampahController::class, 'storeSetoran'])->name('bank-sampah.setoran.store');
        Route::delete('/bank-sampah/setoran/{setoran}', [\App\Http\Controllers\Admin\BankSampahController::class, 'destroySetoran'])->name('bank-sampah.setoran.destroy');

        Route::post('/bank-sampah/penarikan', [\App\Http\Controllers\Admin\BankSampahController::class, 'storePenarikan'])->name('bank-sampah.penarikan.store');
        Route::delete('/bank-sampah/penarikan/{penarikan}', [\App\Http\Controllers\Admin\BankSampahController::class, 'destroyPenarikan'])->name('bank-sampah.penarikan.destroy');

        Route::post('/bank-sampah/kas', [\App\Http\Controllers\Admin\BankSampahController::class, 'storeKas'])->name('bank-sampah.kas.store');
        Route::delete('/bank-sampah/kas/{kas}', [\App\Http\Controllers\Admin\BankSampahController::class, 'destroyKas'])->name('bank-sampah.kas.destroy');
    });

    // Modul Laporan & Ekspor Pertanggungjawaban (PDF/Excel) - Optional Add-on Module
    Route::middleware(['module.enabled:laporan', 'permission:laporan'])->group(function () {
        Route::get('/laporan', [\App\Http\Controllers\Admin\LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/export/csv', [\App\Http\Controllers\Admin\LaporanController::class, 'exportCsv'])->name('laporan.export.csv');
        Route::get('/laporan/cetak', [\App\Http\Controllers\Admin\LaporanController::class, 'cetak'])->name('laporan.cetak');
    });

    // Modul Kelola Pengurus RT (Core)
    Route::middleware('permission:pengurus')->group(function () {
        Route::get('/pengurus', [\App\Http\Controllers\Admin\PengurusController::class, 'index'])->name('pengurus.index');
        Route::post('/pengurus', [\App\Http\Controllers\Admin\PengurusController::class, 'store'])->name('pengurus.store');
        Route::put('/pengurus/{pengurus}', [\App\Http\Controllers\Admin\PengurusController::class, 'update'])->name('pengurus.update');
        Route::delete('/pengurus/{pengurus}', [\App\Http\Controllers\Admin\PengurusController::class, 'destroy'])->name('pengurus.destroy');
    });

    // Pengaturan Modul (Feature Flagging & Licensing - Super Admin Only)
    Route::middleware('super_admin')->group(function () {
        Route::get('/pengaturan/modul', [\App\Http\Controllers\Admin\ModuleSettingController::class, 'index'])->name('pengaturan.modul');
        Route::post('/pengaturan/modul/toggle', [\App\Http\Controllers\Admin\ModuleSettingController::class, 'toggle'])->name('pengaturan.modul.toggle');

        // Kelola RT Mitra (Multi-Tenancy - Super Admin Only)
        Route::prefix('super')->name('super.')->group(function () {
            Route::get('/rts', [\App\Http\Controllers\Admin\SuperRtController::class, 'index'])->name('rts.index');
            Route::post('/rts', [\App\Http\Controllers\Admin\SuperRtController::class, 'store'])->name('rts.store');
            Route::match(['put', 'post'], '/rts/{rt}', [\App\Http\Controllers\Admin\SuperRtController::class, 'update'])->name('rts.update');
            Route::put('/rts/{rt}/modules', [\App\Http\Controllers\Admin\SuperRtController::class, 'updateModules'])->name('rts.modules');
            Route::put('/rts/{rt}/status', [\App\Http\Controllers\Admin\SuperRtController::class, 'toggleStatus'])->name('rts.status');

            // Kelola Branding & Logo Aplikasi
            Route::get('/branding', [\App\Http\Controllers\Admin\SuperBrandingController::class, 'index'])->name('branding.index');
            Route::post('/branding', [\App\Http\Controllers\Admin\SuperBrandingController::class, 'update'])->name('branding.update');
        });
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

