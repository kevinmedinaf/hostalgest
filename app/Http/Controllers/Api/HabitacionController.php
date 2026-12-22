<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Habitacion;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HabitacionController extends Controller
{
    // GET /api/habitaciones?estado=disponible
    public function index(Request $request)
    {
        $query = Habitacion::query();

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        return response()->json($query->orderByRaw('CAST(numero AS UNSIGNED)')->get(), 200);
    }

    // POST /api/habitaciones (admin)
    public function store(Request $request)
    {
        $datos = $request->validate([
            'numero'       => 'required|string|max:10|unique:habitaciones,numero',
            'tipo'         => 'required|string|max:50',
            'descripcion'  => 'nullable|string|max:500',
            'tarifa_noche' => 'required|numeric|min:0',
            'tarifa_hora'  => 'required|numeric|min:0',
        ]);

        $habitacion = Habitacion::create($datos); // estado: disponible por defecto

        return response()->json($habitacion->fresh(), 201);
    }

    // GET /api/habitaciones/{habitacion}
    public function show(Habitacion $habitacion)
    {
        return response()->json($habitacion, 200);
    }

    // PUT /api/habitaciones/{habitacion} (admin)
    public function update(Request $request, Habitacion $habitacion)
    {
        $datos = $request->validate([
            'numero'       => ['required', 'string', 'max:10',
                               Rule::unique('habitaciones', 'numero')->ignore($habitacion->id)],
            'tipo'         => 'required|string|max:50',
            'descripcion'  => 'nullable|string|max:500',
            'tarifa_noche' => 'required|numeric|min:0',
            'tarifa_hora'  => 'required|numeric|min:0',
        ]);

        $habitacion->update($datos);

        return response()->json($habitacion, 200);
    }

    // PATCH /api/habitaciones/{habitacion}/estado (admin y recepcion)
    public function cambiarEstado(Request $request, Habitacion $habitacion)
    {
        $datos = $request->validate([
            'estado' => ['required', Rule::in(['disponible', 'limpieza', 'mantenimiento'])],
        ]);

        // Una habitación reservada u ocupada solo cambia por check-in/check-out
        if (in_array($habitacion->estado, ['reservada', 'ocupada'])) {
            return response()->json([
                'message' => 'No se puede cambiar manualmente una habitación reservada u ocupada.',
            ], 409);
        }

        $habitacion->update($datos);

        return response()->json($habitacion, 200);
    }

    // DELETE /api/habitaciones/{habitacion} (admin)
    public function destroy(Habitacion $habitacion)
    {
        $activas = $habitacion->reservas()
            ->whereIn('estado', ['pendiente', 'confirmada', 'en_curso'])
            ->exists();

        if ($activas) {
            return response()->json([
                'message' => 'La habitación tiene reservas activas o futuras y no puede eliminarse.',
            ], 409);
        }

        if ($habitacion->reservas()->exists()) {
            return response()->json([
                'message' => 'La habitación tiene historial de reservas. Cámbiala a mantenimiento en lugar de eliminarla.',
            ], 409);
        }

        $habitacion->delete();

        return response()->json(['message' => 'Habitación eliminada'], 200);
    }
}