<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MovimientoCaja extends Model
{
    protected $table = 'movimientos_caja';
    protected $fillable = ['tipo', 'monto', 'descripcion', 'fecha', 'reserva_id', 'user_id'];

    protected $casts = ['fecha' => 'datetime'];

    public function reserva() { return $this->belongsTo(Reserva::class); }
    public function usuario() { return $this->belongsTo(User::class, 'user_id'); }
}