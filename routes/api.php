<?php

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
