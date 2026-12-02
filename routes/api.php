<?php

use App\Http\Controllers\Api\AdminTipsController;
use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\EcoTipsController;
use App\Http\Controllers\Api\KalkulasiController;
use App\Http\Controllers\Api\PerangkatController;
use App\Http\Controllers\Api\RiwayatController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public API Routes (Volt Energy Calculator REST API)
|--------------------------------------------------------------------------
*/
Route::post('/login', [AuthController::class, 'login'])->name('api.login');
Route::post('/register', [AuthController::class, 'register'])
    ->middleware('throttle:register')
    ->name('api.register');

/*
|--------------------------------------------------------------------------
| Protected API Routes (Bearer Token atau Cookie Session via Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me'])->name('api.me');
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('api.dashboard');
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('api.analytics');
    Route::get('/eco-tips', [EcoTipsController::class, 'index'])->name('api.eco-tips');

    // CRUD Perangkat
    Route::apiResource('perangkat', PerangkatController::class)->names('api.perangkat');

    // Kalkulasi Energi
    Route::post('/kalkulasi/hitung', [KalkulasiController::class, 'hitung'])->name('api.kalkulasi.hitung');
    Route::post('/kalkulasi/simpan', [KalkulasiController::class, 'simpan'])->name('api.kalkulasi.simpan');

    // Riwayat & Rekapitulasi
    Route::get('/riwayat', [RiwayatController::class, 'index'])->name('api.riwayat');
    Route::get('/riwayat/export', [RiwayatController::class, 'ekspor'])->name('api.riwayat.export');

    // Area Khusus Administrator (admin@gmail.com)
    Route::middleware('admin')->prefix('admin')->name('api.admin.')->group(function () {
        Route::apiResource('tips', AdminTipsController::class)->names('tips');
    });
});
