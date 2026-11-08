<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicLaporController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Public Portal Pengaduan & Tracking Warga
Route::get('/', function () {
    return redirect()->route('public.lapor.index');
});

Route::get('/lapor', [PublicLaporController::class, 'index'])->name('public.lapor.index');
Route::post('/lapor', [PublicLaporController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('public.lapor.store');

Route::get('/api/public/search-penduduk', [PublicLaporController::class, 'searchPenduduk'])
    ->middleware('throttle:60,1')
    ->name('public.penduduk.search');

Route::get('/tracking', [PublicLaporController::class, 'trackingIndex'])->name('public.tracking.index');
Route::get('/tracking/{tracking_id}', [PublicLaporController::class, 'trackingShow'])->name('public.tracking.show');

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

