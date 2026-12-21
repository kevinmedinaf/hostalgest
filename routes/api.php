<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Ruta de prueba solo para admin (se puede borrar luego)
    Route::get('/admin/ping', fn () => response()->json(['message' => 'Hola admin']))
        ->middleware('rol:admin');
});