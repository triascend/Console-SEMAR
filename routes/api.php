<?php

use App\Http\Controllers\Api\Gr14ApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Mobile Android (Flutter & React Native / Expo)
|--------------------------------------------------------------------------
|
| Endpoint REST API resmi untuk aplikasi Mobile Android Warga & Pengurus RT.
| Mendukung multi-tenancy via header X-RT-Slug atau query parameter ?rt={slug}.
| Dilengkapi perlindungan privasi data pribadi dan anti-spam berbasis NIK.
|
*/

$defineApiRoutes = function () {
    // 0. Pilihan Unit RT Terdaftar (Multi-Tenancy)
    Route::get('/rts', [Gr14ApiController::class, 'listRts'])->name('rts');

    // 1. Overview & Ringkasan Beranda
    Route::get('/overview', [Gr14ApiController::class, 'overview'])->name('overview');

    // 2. Transparansi Kas & Keuangan RT
    Route::get('/keuangan', [Gr14ApiController::class, 'keuangan'])->name('keuangan');

    // 3. Bank Sampah (Katalog Harga & Jadwal Penimbangan)
    Route::get('/bank-sampah', [Gr14ApiController::class, 'bankSampah'])->name('bank-sampah');

    // 4. Iuran Transparan Warga & Cek Status Mandiri via NIK
    Route::get('/iuran', [Gr14ApiController::class, 'iuran'])->name('iuran');
    Route::post('/iuran/cek-nik', [Gr14ApiController::class, 'cekIuranNik'])
        ->middleware('throttle:60,1')
        ->name('iuran.cek-nik');

    // 5. Pengumuman & Agenda Warga
    Route::get('/pengumuman', [Gr14ApiController::class, 'pengumuman'])->name('pengumuman');

    // 6. Pendaftaran Warga Pendatang (Kos, Kontrakan, Rumah Sewa)
    Route::post('/pendatang/daftar', [Gr14ApiController::class, 'daftarPendatang'])
        ->middleware('throttle:20,1')
        ->name('pendatang.daftar');

    // 7. Cek Status Registrasi Pendatang
    Route::get('/pendatang/status/{kodeRegistrasi}', [Gr14ApiController::class, 'cekStatusPendatang'])
        ->middleware('throttle:60,1')
        ->name('pendatang.status');

    // 8. Auth & Akses Khusus Pengurus RT
    Route::post('/auth/login', [Gr14ApiController::class, 'loginPengurus'])->name('auth.login');
    Route::get('/pengurus/pendatang', [Gr14ApiController::class, 'getPengurusPendatang'])->name('pengurus.pendatang');
    Route::post('/pengurus/pendatang/{id}/verifikasi', [Gr14ApiController::class, 'verifikasiPendatang'])->name('pengurus.pendatang.verifikasi');
    Route::post('/pengurus/keuangan', [Gr14ApiController::class, 'storeKeuanganPengurus'])->name('pengurus.keuangan.store');
    Route::post('/pengurus/pengumuman', [Gr14ApiController::class, 'storePengumumanPengurus'])->name('pengurus.pengumuman.store');

    // 9. Pengaduan Warga Berbasis NIK Anti-Spam
    Route::post('/pengaduan/check-nik', [Gr14ApiController::class, 'checkNikPengaduan'])
        ->middleware('throttle:60,1')
        ->name('pengaduan.check-nik');
    Route::post('/pengaduan', [Gr14ApiController::class, 'storePengaduan'])
        ->middleware('throttle:30,1')
        ->name('pengaduan.store');
    Route::get('/pengaduan/status/{trackingId}', [Gr14ApiController::class, 'statusPengaduan'])
        ->name('pengaduan.status');
    Route::get('/pengaduan/riwayat/{nik}', [Gr14ApiController::class, 'riwayatPengaduan'])
        ->name('pengaduan.riwayat');
};

// Route group dengan prefix v1/gr14 (kompatibilitas penuh klien mobile yang ada)
Route::prefix('v1/gr14')->name('api.gr14.')->group($defineApiRoutes);

// Route group dengan prefix standar v1 (standar REST API universal)
Route::prefix('v1')->name('api.v1.')->group($defineApiRoutes);
