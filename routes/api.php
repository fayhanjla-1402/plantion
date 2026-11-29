
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Api\BerandaController;
use App\Http\Controllers\Api\LahanController;
use App\Http\Controllers\Api\KesesuaianController;
use App\Http\Controllers\Api\ProfilController;
use App\Http\Controllers\Api\RekomendasiController;
use App\Http\Controllers\Api\RiwayatController;
use App\Http\Controllers\Api\TanamanController;

// Autentikasi
Route::post('/daftar', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Elevasi (tidak membutuhkan login)
Route::get('/elevasi', [LahanController::class, 'elevasi']);

// Endpoint yang membutuhkan login
Route::middleware('auth:sanctum')->group(function () {

    // Beranda
    Route::get('/beranda', [BerandaController::class, 'index']);

    Route::get('/tanaman', [TanamanController::class, 'index']);

    // Lahan
    Route::get('/lahan', [LahanController::class, 'index']);
    Route::post('/lahan', [LahanController::class, 'store']);
    Route::put('/lahan/{id}', [LahanController::class, 'update']);
    Route::delete('/lahan/{id}', [LahanController::class, 'destroy']);

    // Kesesuaian Lahan
    Route::post('/kesesuaian', [KesesuaianController::class, 'proses']);

    // Profil
    Route::get('/profil', [ProfilController::class, 'show']);
    Route::put('/profil', [ProfilController::class, 'update']);
    Route::put('/profil/sandi', [ProfilController::class, 'sandi']);

    // Rekomendasi
    Route::post('/rekomendasi', [RekomendasiController::class, 'proses']);

    // Riwayat
    Route::get('/riwayat', [RiwayatController::class, 'index']);
    Route::get('/riwayat/kesesuaian/{id}', [RiwayatController::class, 'kesesuaian']);
    Route::get('/riwayat/rekomendasi/{id}', [RiwayatController::class, 'rekomendasi']);
});
