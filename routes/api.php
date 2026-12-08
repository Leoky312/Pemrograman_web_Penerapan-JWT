<?php

use App\Http\Controllers\ApiController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// ==========================================
// Rute API Autentikasi JWT (Prefix otomatis: /api)
// ==========================================
Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'apiLogin']);
    Route::post('/register', [AuthController::class, 'apiRegister']);
    Route::get('/me', [AuthController::class, 'apiMe'])->middleware('jwt.auth:api');
});

// ==========================================
// Rute REST API JSON Terproteksi JWT (Anggota 3)
// ==========================================
Route::middleware('jwt.auth:api')->group(function () {
    Route::get('/dashboard', [ApiController::class, 'dashboard']);

    Route::get('/kamar', [ApiController::class, 'listKamar']);
    Route::post('/kamar', [ApiController::class, 'storeKamar']);

    Route::get('/penghuni', [ApiController::class, 'listPenghuni']);
    Route::post('/penghuni', [ApiController::class, 'storePenghuni']);
    Route::post('/penghuni/checkout/{id}', [ApiController::class, 'checkoutPenghuni'])
        ->whereNumber('id');
});
