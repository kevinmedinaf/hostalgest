<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Habitacion extends Model
{
    protected $table = 'habitaciones';
    protected $fillable = ['numero', 'tipo', 'descripcion', 'tarifa_noche', 'tarifa_hora', 'estado'];

    public function reservas() { return $this->hasMany(Reserva::class); }
}