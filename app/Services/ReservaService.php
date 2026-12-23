<?php

namespace App\Services;

use App\Models\Habitacion;
use App\Models\Huesped;
use App\Models\MovimientoCaja;
use App\Models\Reserva;
use Carbon\Carbon;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservaService
{
    public const ESTADOS_ACTIVOS = ['pendiente', 'confirmada', 'en_curso'];

    public function habitacionesLibres(Carbon $inicio, Carbon $fin)
    {
        return Habitacion::where('estado', '!=', 'mantenimiento')
            ->whereDoesntHave('reservas', function ($q) use ($inicio, $fin) {
                $q->whereIn('estado', self::ESTADOS_ACTIVOS)
                  ->where('fecha_inicio', '<', $fin)
                  ->where('fecha_fin', '>', $inicio);
            })
            ->orderByRaw('CAST(numero AS UNSIGNED)')
            ->get();
    }

    public function validarDisponible(Habitacion $habitacion, Carbon $inicio, Carbon $fin, ?int $ignorarId = null): void
    {
        if ($habitacion->estado === 'mantenimiento') {
            $this->conflicto('La habitación está en mantenimiento.');
        }

        $choca = Reserva::where('habitacion_id', $habitacion->id)
            ->whereIn('estado', self::ESTADOS_ACTIVOS)
            ->where('fecha_inicio', '<', $fin)
            ->where('fecha_fin', '>', $inicio)
            ->when($ignorarId, fn ($q) => $q->where('id', '!=', $ignorarId))
            ->exists();

        if ($choca) {
            $this->conflicto('La habitación ya está reservada en ese rango de fechas.');
        }
    }

    // Total estimado al reservar
    public function calcularTotal(Habitacion $habitacion, Carbon $inicio, Carbon $fin, string $tipo): float
    {
        $minutos = max(1, abs($inicio->diffInMinutes($fin)));

        if ($tipo === 'hora') {
            if ((float) $habitacion->tarifa_hora <= 0) {
                throw ValidationException::withMessages([
                    'tipo_tarifa' => ['Esta habitación no tiene tarifa por hora.'],
                ]);
            }
            return max(1, (int) ceil($minutos / 60)) * (float) $habitacion->tarifa_hora;
        }

        return max(1, (int) ceil($minutos / 1440)) * (float) $habitacion->tarifa_noche;
    }

    // Total real al hacer check-out (RF-31 y RF-32)
    private function calcularTotalReal(Reserva $reserva, Habitacion $habitacion, Carbon $entrada, Carbon $salida): float
    {
        $minutos = max(1, abs($entrada->diffInMinutes($salida)));

        if ($reserva->tipo_tarifa === 'hora') {
            return max(1, (int) ceil($minutos / 60)) * (float) $habitacion->tarifa_hora;
        }

        return max(1, (int) ceil($minutos / 1440)) * (float) $habitacion->tarifa_noche;
    }

    public function crear(Huesped $huesped, int $habitacionId, string $inicio, string $fin,
                          string $tipo, string $origen, ?int $userId): Reserva
    {
        $inicio = Carbon::parse($inicio);
        $fin = Carbon::parse($fin);

        return DB::transaction(function () use ($huesped, $habitacionId, $inicio, $fin, $tipo, $origen, $userId) {
            $habitacion = Habitacion::lockForUpdate()->findOrFail($habitacionId);

            $this->validarDisponible($habitacion, $inicio, $fin);

            return Reserva::create([
                'huesped_id'    => $huesped->id,
                'habitacion_id' => $habitacion->id,
                'user_id'       => $userId,
                'fecha_inicio'  => $inicio,
                'fecha_fin'     => $fin,
                'tipo_tarifa'   => $tipo,
                'total'         => $this->calcularTotal($habitacion, $inicio, $fin, $tipo),
                'estado'        => 'confirmada',
                'origen'        => $origen,
            ]);
        });
    }

    public function actualizar(Reserva $reserva, array $datos): Reserva
    {
        $inicio = Carbon::parse($datos['fecha_inicio']);
        $fin = Carbon::parse($datos['fecha_fin']);

        return DB::transaction(function () use ($reserva, $datos, $inicio, $fin) {
            $habitacion = Habitacion::lockForUpdate()->findOrFail($datos['habitacion_id']);

            $this->validarDisponible($habitacion, $inicio, $fin, $reserva->id);

            $reserva->update([
                'habitacion_id' => $habitacion->id,
                'fecha_inicio'  => $inicio,
                'fecha_fin'     => $fin,
                'tipo_tarifa'   => $datos['tipo_tarifa'],
                'total'         => $this->calcularTotal($habitacion, $inicio, $fin, $datos['tipo_tarifa']),
            ]);

            return $reserva;
        });
    }

    // Check-in: reserva confirmada -> en_curso, habitación -> ocupada (RN-07)
    public function checkin(Reserva $reserva): Reserva
    {
        return DB::transaction(function () use ($reserva) {
            $reserva = Reserva::lockForUpdate()->findOrFail($reserva->id);
            $habitacion = Habitacion::lockForUpdate()->findOrFail($reserva->habitacion_id);

            if ($reserva->estado !== 'confirmada') {
                $this->conflicto('Solo se puede hacer check-in sobre reservas confirmadas.');
            }

            if ($habitacion->estado !== 'disponible') {
                $this->conflicto(
                    "La habitación {$habitacion->numero} no está lista para el ingreso (estado: {$habitacion->estado})."
                );
            }

            $reserva->update(['estado' => 'en_curso', 'checkin_real' => now()]);
            $habitacion->update(['estado' => 'ocupada']);

            return $reserva;
        });
    }

    // Check-out: reserva en_curso -> finalizada, ingreso en caja, habitación -> limpieza (RN-05)
    public function checkout(Reserva $reserva, int $userId): Reserva
    {
        return DB::transaction(function () use ($reserva, $userId) {
            $reserva = Reserva::lockForUpdate()->findOrFail($reserva->id);
            $habitacion = Habitacion::lockForUpdate()->findOrFail($reserva->habitacion_id);

            if ($reserva->estado !== 'en_curso') {
                $this->conflicto('Solo se puede hacer check-out sobre reservas en curso.');
            }

            $salida = now();
            $entrada = $reserva->checkin_real ?? $reserva->fecha_inicio;
            $total = $this->calcularTotalReal($reserva, $habitacion, $entrada, $salida);

            $reserva->update([
                'estado'        => 'finalizada',
                'checkout_real' => $salida,
                'total'         => $total,
            ]);

            MovimientoCaja::create([
                'tipo'        => 'ingreso',
                'monto'       => $total,
                'descripcion' => "Cobro reserva {$reserva->codigo} - Hab. {$habitacion->numero}",
                'fecha'       => $salida,
                'reserva_id'  => $reserva->id,
                'user_id'     => $userId,
            ]);

            $habitacion->update(['estado' => 'limpieza']);

            return $reserva;
        });
    }

    private function conflicto(string $mensaje): never
    {
        throw new HttpResponseException(response()->json(['message' => $mensaje], 409));
    }
}