<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Api\AnalisisController;
use App\Http\Controllers\Api\BerandaController;
use App\Http\Controllers\Api\KesesuaianController;
use App\Http\Controllers\Api\LahanController;
use App\Http\Controllers\Api\ProfilController;
use App\Http\Controllers\Api\RekomendasiController;
use App\Http\Controllers\Api\RiwayatController;
use App\Http\Controllers\Api\TanamanController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\AuthController;
use App\Http\Middleware\AdminOnly;
use App\Http\Middleware\PlantionAuth;
use App\Http\Middleware\PlantionOpsional;
use Illuminate\Support\Facades\Route;

Route::middleware([PlantionOpsional::class])->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    // Analisis tanpa menyimpan: boleh untuk tamu (diatur PLANTION_TAMU_BOLEH_ANALISIS).
    Route::post('/api/analisis', [AnalisisController::class, 'publik'])->middleware('throttle:30,1');
});


Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.store');

Route::middleware([PlantionAuth::class])->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
    // Alamat lama; seluruh aplikasi sekarang ada di halaman utama.
    Route::redirect('/app', '/')->name('app');

    Route::prefix('api')->group(function () {
        Route::get('/beranda', [BerandaController::class, 'index']);

        Route::post('/analisis/simpan', [AnalisisController::class, 'simpan'])->middleware('throttle:30,1');
        Route::post('/lahan/{id}/analisis', [AnalisisController::class, 'ulang'])->middleware('throttle:30,1');

        Route::get('/lahan', [LahanController::class, 'index']);
        Route::post('/lahan', [LahanController::class, 'store']);
        Route::get('/lahan/{id}', [LahanController::class, 'show']);
        Route::get('/lahan/{id}/hasil', [LahanController::class, 'hasil']);
        Route::put('/lahan/{id}', [LahanController::class, 'update']);
        Route::delete('/lahan/{id}', [LahanController::class, 'destroy']);
        Route::get('/elevasi', [LahanController::class, 'elevasi']);

        Route::get('/tanaman', [TanamanController::class, 'index']);
        Route::post('/kesesuaian', [KesesuaianController::class, 'proses']);
        Route::post('/rekomendasi', [RekomendasiController::class, 'proses']);

        Route::get('/riwayat', [RiwayatController::class, 'index']);
        Route::get('/riwayat/kesesuaian/{id}', [RiwayatController::class, 'kesesuaian']);
        Route::get('/riwayat/rekomendasi/{id}', [RiwayatController::class, 'rekomendasi']);

        Route::get('/profil', [ProfilController::class, 'show']);
        Route::put('/profil', [ProfilController::class, 'update']);
        Route::put('/profil/sandi', [ProfilController::class, 'sandi']);
    });

    Route::middleware([AdminOnly::class])->prefix('admin')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('admin.index');
        Route::get('/status-api', [AdminController::class, 'statusApi'])->name('admin.status');
        Route::put('/pengguna/{id}/peran', [AdminController::class, 'ubahRole'])->name('admin.peran');
        Route::delete('/pengguna/{id}', [AdminController::class, 'hapusUser'])->name('admin.pengguna.hapus');
        Route::get('/tanaman/baru', [AdminController::class, 'tanamanBaru'])->name('admin.tanaman.baru');
        Route::post('/tanaman', [AdminController::class, 'simpanTanaman'])->name('admin.tanaman.simpan');
        Route::get('/tanaman/{id}/edit', [AdminController::class, 'editTanaman'])->name('admin.tanaman.edit');
        Route::put('/tanaman/{id}', [AdminController::class, 'perbaruiTanaman'])->name('admin.tanaman.perbarui');
        Route::delete('/tanaman/{id}', [AdminController::class, 'hapusTanaman'])->name('admin.tanaman.hapus');
    });
});
