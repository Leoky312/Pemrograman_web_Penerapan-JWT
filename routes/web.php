<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\KamarController;
use App\Http\Controllers\PenghuniController;
use Illuminate\Support\Facades\Route;

// ==========================================
// Rute Autentikasi Web (Anggota 1 - JWT Auth)
// ==========================================
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ==========================================
// Rute Halaman Web Terproteksi JWT Session/Cookie
// ==========================================
Route::middleware('jwt.auth:web')->group(function () {
    // Rute Modul Dashboard (Tugas Anggota 3)
    Route::get('/', [DashboardController::class, 'index']);
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Rute Modul Kamar (Tugas Anggota 1)
    Route::get('/kamar', [KamarController::class, 'index']);
    Route::get('/kamar/tambah', [KamarController::class, 'create']);
    Route::post('/kamar/simpan', [KamarController::class, 'store']);
    Route::post('/kamar/tambah', [KamarController::class, 'store']);

    Route::get('/kamar/edit/{id}', [KamarController::class, 'edit']);
    Route::get('/kamar/edit', [KamarController::class, 'edit']);
    Route::post('/kamar/update/{id}', [KamarController::class, 'update']);
    Route::post('/kamar/update', [KamarController::class, 'update']);

    Route::post('/kamar/hapus/{id}', [KamarController::class, 'delete']);
    Route::post('/kamar/hapus', [KamarController::class, 'delete']);
    Route::get('/kamar/hapus/{id}', [KamarController::class, 'delete']);

    // Rute Modul Penghuni (Tugas Anggota 2)
    Route::get('/penghuni', [PenghuniController::class, 'index']);
    Route::get('/penghuni/tambah', [PenghuniController::class, 'create']);
    Route::post('/penghuni/simpan', [PenghuniController::class, 'store']);
    Route::post('/penghuni/tambah', [PenghuniController::class, 'store']);
    Route::post('/penghuni/checkout/{id}', [PenghuniController::class, 'checkout']);
    Route::post('/penghuni/checkout', [PenghuniController::class, 'checkout']);

    // Rute Penyajian File Upload (Tugas Anggota 2 - File Storage)
    Route::get('/files/{folder}/{filename}', [FileController::class, 'show'])
        ->where(['folder' => 'kamar|ktp', 'filename' => '[A-Za-z0-9._-]+']);
});
