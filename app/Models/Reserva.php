<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reserva extends Model
{
    protected $fillable = [
        'codigo', 'huesped_id', 'habitacion_id', 'user_id',
        'fecha_inicio', 'fecha_fin', 'tipo_tarifa', 'total', 'estado', 'origen',
    ];

    protected $casts = ['fecha_inicio' => 'datetime', 'fecha_fin' => 'datetime'];

    public function huesped() { return $this->belongsTo(Huesped::class); }
    public function habitacion() { return $this->belongsTo(Habitacion::class); }
    public function usuario() { return $this->belongsTo(User::class, 'user_id'); }
    public function movimientos() { return $this->hasMany(MovimientoCaja::class); }
}