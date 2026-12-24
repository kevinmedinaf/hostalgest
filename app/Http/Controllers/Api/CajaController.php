<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MovimientoCaja;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CajaController extends Controller
{
    // GET /api/caja/movimientos?fecha=2026-12-24&tipo=ingreso   (recepción y admin)
    public function movimientos(Request $request)
    {
        $request->validate([
            'fecha' => 'nullable|date',
            'tipo'  => ['nullable', Rule::in(['ingreso', 'gasto'])],
        ]);

        $fecha = $request->input('fecha', now()->toDateString());

        $movimientos = MovimientoCaja::with(['usuario:id,nombre', 'reserva:id,codigo'])
            ->whereDate('fecha', $fecha)
            ->when($request->filled('tipo'), fn ($q) => $q->where('tipo', $request->tipo))
            ->orderByDesc('fecha')
            ->get();

        return response()->json($movimientos, 200);
    }

    // POST /api/caja/gastos   (recepción y admin)
    public function storeGasto(Request $request)
    {
        $datos = $request->validate([
            'descripcion' => 'required|string|max:255',
            'monto'       => 'required|numeric|gt:0',
            'fecha'       => 'nullable|date',
        ]);

        $gasto = MovimientoCaja::create([
            'tipo'        => 'gasto',
            'monto'       => $datos['monto'],
            'descripcion' => $datos['descripcion'],
            'fecha'       => $datos['fecha'] ?? now(),
            'user_id'     => $request->user()->id,
        ]);

        return response()->json($gasto->load('usuario:id,nombre'), 201);
    }

    // GET /api/caja/resumen?fecha=...   o   ?desde=...&hasta=...   (solo admin)
    public function resumen(Request $request)
    {
        $request->validate([
            'fecha' => 'nullable|date',
            'desde' => 'nullable|date',
            'hasta' => 'nullable|date|after_or_equal:desde',
        ]);

        $query = MovimientoCaja::query();

        if ($request->filled('desde') && $request->filled('hasta')) {
            $query->whereDate('fecha', '>=', $request->desde)
                  ->whereDate('fecha', '<=', $request->hasta);
            $periodo = ['desde' => $request->desde, 'hasta' => $request->hasta];
        } else {
            $fecha = $request->input('fecha', now()->toDateString());
            $query->whereDate('fecha', $fecha);
            $periodo = ['fecha' => $fecha];
        }

        $ingresos = (float) (clone $query)->where('tipo', 'ingreso')->sum('monto');
        $gastos = (float) (clone $query)->where('tipo', 'gasto')->sum('monto');

        return response()->json($periodo + [
            'ingresos'          => $ingresos,
            'gastos'            => $gastos,
            'saldo'             => $ingresos - $gastos,
            'total_movimientos' => (clone $query)->count(),
        ], 200);
    }
}