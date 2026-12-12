<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductoController;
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

    // Productos. La papelera se consulta con GET /productos?ver=eliminados.
    Route::get('/productos', [ProductoController::class, 'index'])->name('api.productos.index');
    Route::post('/productos', [ProductoController::class, 'store'])->name('api.productos.store');
    Route::get('/productos/{producto}', [ProductoController::class, 'show'])->whereNumber('producto')->name('api.productos.show');
    Route::put('/productos/{producto}', [ProductoController::class, 'update'])->whereNumber('producto')->name('api.productos.update');
    Route::delete('/productos/{producto}', [ProductoController::class, 'destroy'])->whereNumber('producto')->name('api.productos.destroy');
    Route::post('/productos/{producto}/restaurar', [ProductoController::class, 'restore'])->whereNumber('producto')->name('api.productos.restore');

    // Aquí se registrarán las rutas API de cada entidad de negocio.
});
