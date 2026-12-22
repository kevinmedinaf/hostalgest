<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\HabitacionController;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Ruta de prueba solo para admin (se puede borrar luego)
    Route::get('/admin/ping', fn () => response()->json(['message' => 'Hola admin']))
        ->middleware('rol:admin');

    // Habitaciones: lectura y cambio de estado para ambos roles
Route::get('/habitaciones', [HabitacionController::class, 'index']);
Route::get('/habitaciones/{habitacion}', [HabitacionController::class, 'show']);
Route::patch('/habitaciones/{habitacion}/estado', [HabitacionController::class, 'cambiarEstado'])
    ->middleware('rol:admin,recepcion');

// Habitaciones: gestión solo admin
Route::middleware('rol:admin')->group(function () {
    Route::post('/habitaciones', [HabitacionController::class, 'store']);
    Route::put('/habitaciones/{habitacion}', [HabitacionController::class, 'update']);
    Route::delete('/habitaciones/{habitacion}', [HabitacionController::class, 'destroy']);
});    
});