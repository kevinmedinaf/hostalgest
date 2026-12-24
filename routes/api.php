<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\HabitacionController;
use App\Http\Controllers\Api\HuespedController;
use App\Http\Controllers\Api\ReservaController;
use App\Http\Controllers\Api\CajaController;
use App\Http\Controllers\Api\UsuarioController;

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
    Route::get('/caja/resumen', [CajaController::class, 'resumen']);
Route::get('/usuarios', [UsuarioController::class, 'index']);
Route::post('/usuarios', [UsuarioController::class, 'store']);
Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update']);
    
});    

Route::middleware('rol:admin,recepcion')->group(function () {
    Route::get('/huespedes', [HuespedController::class, 'index']);
    Route::post('/huespedes', [HuespedController::class, 'store']);
    Route::get('/huespedes/{huesped}', [HuespedController::class, 'show']);

    Route::get('/reservas', [ReservaController::class, 'index']);
    Route::post('/reservas', [ReservaController::class, 'store']);
    Route::get('/reservas/{reserva}', [ReservaController::class, 'show']);
    Route::put('/reservas/{reserva}', [ReservaController::class, 'update']);
    Route::delete('/reservas/{reserva}', [ReservaController::class, 'destroy']);
    Route::post('/reservas/{reserva}/checkin', [ReservaController::class, 'checkin']);
Route::post('/reservas/{reserva}/checkout', [ReservaController::class, 'checkout']);
Route::get('/caja/movimientos', [CajaController::class, 'movimientos']);
Route::post('/caja/gastos', [CajaController::class, 'storeGasto']);
});

Route::put('/huespedes/{huesped}', [HuespedController::class, 'update'])->middleware('rol:admin'); 
});

Route::get('/disponibilidad', [ReservaController::class, 'disponibilidad'])->middleware('throttle:30,1');
Route::post('/reservas/publica', [ReservaController::class, 'storePublica'])->middleware('throttle:10,1');
Route::get('/reservas/consulta/{codigo}', [ReservaController::class, 'consulta'])->middleware('throttle:30,1');