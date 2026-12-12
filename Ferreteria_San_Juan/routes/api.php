<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

// Laravel agrega el prefijo /api automáticamente a este archivo.

// Login público, limitado a 6 intentos por minuto.
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:6,1')
    ->name('api.login');

// Rutas protegidas: requieren token Bearer de Sanctum.
Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    Route::get('/me', [AuthController::class, 'me'])->name('api.me');
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');

    // Aquí se registrarán las rutas API de cada entidad de negocio.
});
