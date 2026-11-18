<?php

use App\Http\Controllers\Api\Gr14ApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - GR14 Mobile App
|--------------------------------------------------------------------------
|
| Endpoint publik dan terverifikasi untuk Warga RT 14 pada aplikasi GR14.
| Dirancang dengan standar keamanan dan perlindungan data pribadi warga.
|
*/

Route::prefix('v1/gr14')->name('api.gr14.')->group(function () {
    // 1. Overview & Ringkasan Beranda
    Route::get('/overview', [Gr14ApiController::class, 'overview'])->name('overview');

    // 2. Transparansi Kas & Keuangan RT 14
    Route::get('/keuangan', [Gr14ApiController::class, 'keuangan'])->name('keuangan');

    // 3. Bank Sampah (Katalog Harga & Jadwal Penimbangan)
    Route::get('/bank-sampah', [Gr14ApiController::class, 'bankSampah'])->name('bank-sampah');

    // 4. Iuran Transparan & Cek Status
    Route::get('/iuran', [Gr14ApiController::class, 'iuran'])->name('iuran');

    // 5. Pengumuman & Agenda RT 14
    Route::get('/pengumuman', [Gr14ApiController::class, 'pengumuman'])->name('pengumuman');

    // 6. Pendaftaran Warga Pendatang (Kos, Kontrakan, dll.)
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

    // 9. Pengaduan Warga Berbasis NIK (Integrasi Mobile App)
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
});

