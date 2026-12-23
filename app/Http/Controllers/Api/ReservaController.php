<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Huesped;
use App\Models\Reserva;
use App\Services\ReservaService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReservaController extends Controller
{
    public function __construct(private ReservaService $service) {}

    // GET /api/disponibilidad?inicio=&fin=   (público)
    public function disponibilidad(Request $request)
    {
        $datos = $request->validate([
            'inicio' => 'required|date',
            'fin'    => 'required|date|after:inicio',
        ]);

        $libres = $this->service->habitacionesLibres(
            Carbon::parse($datos['inicio']),
            Carbon::parse($datos['fin'])
        );

        return response()->json($libres, 200);
    }

    // POST /api/reservas/publica   (público: el huésped reserva desde la web)
    public function storePublica(Request $request)
    {
        $datos = $request->validate([
            'huesped'           => 'required|array',
            'huesped.nombre'    => 'required|string|max:120',
            'huesped.documento' => 'required|string|max:30',
            'huesped.telefono'  => 'required|string|max:30',
            'huesped.email'     => 'nullable|email|max:120',
            'habitacion_id'     => 'required|exists:habitaciones,id',
            'fecha_inicio'      => 'required|date|after_or_equal:now',
            'fecha_fin'         => 'required|date|after:fecha_inicio',
            'tipo_tarifa'       => ['required', Rule::in(['noche', 'hora'])],
        ]);

        $reserva = DB::transaction(function () use ($datos) {
            // No se modifican los datos de un huésped existente desde un formulario público
            $huesped = Huesped::firstOrCreate(
                ['documento' => $datos['huesped']['documento']],
                $datos['huesped']
            );

            return $this->service->crear(
                $huesped, $datos['habitacion_id'], $datos['fecha_inicio'],
                $datos['fecha_fin'], $datos['tipo_tarifa'], 'web', null
            );
        });

        $reserva->load('habitacion:id,numero,tipo');

        return response()->json($this->resumenPublico($reserva), 201);
    }

    // GET /api/reservas/consulta/{codigo}   (público)
    public function consulta(string $codigo)
    {
        $reserva = Reserva::with(['habitacion:id,numero,tipo', 'huesped:id,nombre'])
            ->where('codigo', strtoupper($codigo))
            ->firstOrFail();

        return response()->json($this->resumenPublico($reserva) + [
            'huesped' => $reserva->huesped->nombre,
        ], 200);
    }

    // GET /api/reservas?estado=&fecha=&habitacion_id=&huesped_id=
    public function index(Request $request)
    {
        $request->validate(['fecha' => 'nullable|date']);

        $query = Reserva::with(['huesped:id,nombre,documento', 'habitacion:id,numero,tipo']);

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }
        if ($request->filled('habitacion_id')) {
            $query->where('habitacion_id', $request->habitacion_id);
        }
        if ($request->filled('huesped_id')) {
            $query->where('huesped_id', $request->huesped_id);
        }
        if ($request->filled('fecha')) {
            $query->whereDate('fecha_inicio', '<=', $request->fecha)
                  ->whereDate('fecha_fin', '>=', $request->fecha);
        }

        return response()->json($query->orderByDesc('fecha_inicio')->paginate(15), 200);
    }

    // POST /api/reservas   (mostrador: recepción/admin)
    public function store(Request $request)
    {
        $datos = $request->validate([
            'huesped_id'        => 'nullable|exists:huespedes,id|required_without:huesped',
            'huesped'           => 'nullable|array|required_without:huesped_id',
            'huesped.nombre'    => 'required_with:huesped|string|max:120',
            'huesped.documento' => 'required_with:huesped|string|max:30',
            'huesped.telefono'  => 'required_with:huesped|string|max:30',
            'huesped.email'     => 'nullable|email|max:120',
            'habitacion_id'     => 'required|exists:habitaciones,id',
            'fecha_inicio'      => 'required|date',
            'fecha_fin'         => 'required|date|after:fecha_inicio',
            'tipo_tarifa'       => ['required', Rule::in(['noche', 'hora'])],
        ]);

        $reserva = DB::transaction(function () use ($datos, $request) {
            $huesped = isset($datos['huesped_id'])
                ? Huesped::findOrFail($datos['huesped_id'])
                : Huesped::firstOrCreate(
                    ['documento' => $datos['huesped']['documento']],
                    $datos['huesped']
                );

            return $this->service->crear(
                $huesped, $datos['habitacion_id'], $datos['fecha_inicio'],
                $datos['fecha_fin'], $datos['tipo_tarifa'], 'mostrador', $request->user()->id
            );
        });

        return response()->json($reserva->load(['huesped', 'habitacion']), 201);
    }

    // GET /api/reservas/{reserva}
    public function show(Reserva $reserva)
    {
        return response()->json($reserva->load(['huesped', 'habitacion', 'usuario:id,nombre']), 200);
    }

    // PUT /api/reservas/{reserva}   (solo si aún no inicia)
    public function update(Request $request, Reserva $reserva)
    {
        if (!in_array($reserva->estado, ['pendiente', 'confirmada'])) {
            return response()->json([
                'message' => 'Solo se pueden modificar reservas que aún no han iniciado.',
            ], 409);
        }

        $datos = $request->validate([
            'habitacion_id' => 'required|exists:habitaciones,id',
            'fecha_inicio'  => 'required|date',
            'fecha_fin'     => 'required|date|after:fecha_inicio',
            'tipo_tarifa'   => ['required', Rule::in(['noche', 'hora'])],
        ]);

        $reserva = $this->service->actualizar($reserva, $datos);

        return response()->json($reserva->load(['huesped', 'habitacion']), 200);
    }

    // DELETE /api/reservas/{reserva}   (cancelar)
    public function destroy(Request $request, Reserva $reserva)
    {
        if (in_array($reserva->estado, ['finalizada', 'cancelada'])) {
            return response()->json(['message' => 'La reserva ya está finalizada o cancelada.'], 409);
        }

        if ($reserva->estado === 'en_curso') {
            if ($request->user()->rol !== 'admin') {
                return response()->json(['message' => 'Solo el administrador puede cancelar una reserva en curso.'], 403);
            }
            $reserva->habitacion->update(['estado' => 'limpieza']);
        }

        $reserva->update(['estado' => 'cancelada']);

        return response()->json(['message' => 'Reserva cancelada'], 200);
    }

    // Datos mínimos que se muestran públicamente (sin información personal)
    private function resumenPublico(Reserva $reserva): array
    {
        return [
            'codigo'       => $reserva->codigo,
            'estado'       => $reserva->estado,
            'fecha_inicio' => $reserva->fecha_inicio,
            'fecha_fin'    => $reserva->fecha_fin,
            'tipo_tarifa'  => $reserva->tipo_tarifa,
            'total'        => $reserva->total,
            'habitacion'   => $reserva->habitacion->only(['numero', 'tipo']),
        ];
    }

    // POST /api/reservas/{reserva}/checkin
public function checkin(Reserva $reserva)
{
    $reserva = $this->service->checkin($reserva);

    return response()->json($reserva->load(['huesped', 'habitacion']), 200);
}

// POST /api/reservas/{reserva}/checkout
public function checkout(Request $request, Reserva $reserva)
{
    $reserva = $this->service->checkout($reserva, $request->user()->id);

    return response()->json($reserva->load(['huesped', 'habitacion', 'movimientos']), 200);
}
}