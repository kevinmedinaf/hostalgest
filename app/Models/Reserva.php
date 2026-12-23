<?php

namespace App\Models;
use Illuminate\Support\Str;

use Illuminate\Database\Eloquent\Model;

class Reserva extends Model
{
    protected $fillable = [
        'codigo', 'huesped_id', 'habitacion_id', 'user_id',
        'fecha_inicio', 'fecha_fin', 'tipo_tarifa', 'total', 'estado', 'origen',
        'checkin_real', 'checkout_real',
    ];

    protected $casts = [
        'fecha_inicio' => 'datetime',
        'fecha_fin' => 'datetime',
        'checkin_real' => 'datetime',
        'checkout_real' => 'datetime',
    ];

    public function huesped() { return $this->belongsTo(Huesped::class); }
    public function habitacion() { return $this->belongsTo(Habitacion::class); }
    public function usuario() { return $this->belongsTo(User::class, 'user_id'); }
    public function movimientos() { return $this->hasMany(MovimientoCaja::class); }

     protected static function booted()
    {
         static::creating(function ($reserva) {
             do {
                 $codigo = 'HG-' . strtoupper(Str::random(6));
             } while (self::where('codigo', $codigo)->exists());

             $reserva->codigo = $codigo;
         });
     }}
     