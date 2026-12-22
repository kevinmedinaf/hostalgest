<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Huesped;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HuespedController extends Controller
{
    // GET /api/huespedes?buscar=...
    public function index(Request $request)
    {
        $query = Huesped::query();

        if ($request->filled('buscar')) {
            $t = $request->buscar;
            $query->where(fn ($w) => $w->where('documento', 'like', "%{$t}%")
                                       ->orWhere('nombre', 'like', "%{$t}%"));
        }

        return response()->json($query->orderBy('nombre')->limit(50)->get(), 200);
    }

    // POST /api/huespedes: si el documento ya existe, reutiliza el registro (RF-13)
    public function store(Request $request)
    {
        $datos = $request->validate([
            'nombre'    => 'required|string|max:120',
            'documento' => 'required|string|max:30',
            'telefono'  => 'required|string|max:30',
            'email'     => 'nullable|email|max:120',
        ]);

        $huesped = Huesped::firstOrCreate(['documento' => $datos['documento']], $datos);

        return response()->json($huesped, $huesped->wasRecentlyCreated ? 201 : 200);
    }

    // GET /api/huespedes/{huesped}: incluye historial de reservas (RF-14)
    public function show(Huesped $huesped)
    {
        return response()->json($huesped->load('reservas.habitacion:id,numero,tipo'), 200);
    }

    // PUT /api/huespedes/{huesped} (admin)
    public function update(Request $request, Huesped $huesped)
    {
        $datos = $request->validate([
            'nombre'    => 'required|string|max:120',
            'documento' => ['required', 'string', 'max:30',
                            Rule::unique('huespedes', 'documento')->ignore($huesped->id)],
            'telefono'  => 'required|string|max:30',
            'email'     => 'nullable|email|max:120',
        ]);

        $huesped->update($datos);

        return response()->json($huesped, 200);
    }
}