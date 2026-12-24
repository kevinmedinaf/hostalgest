<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UsuarioController extends Controller
{
    private const CAMPOS = ['id', 'nombre', 'email', 'rol', 'activo', 'created_at'];

    // GET /api/usuarios
    public function index()
    {
        return response()->json(User::orderBy('nombre')->get(self::CAMPOS), 200);
    }

    // POST /api/usuarios
    public function store(Request $request)
    {
        $datos = $request->validate([
            'nombre'   => 'required|string|max:120',
            'email'    => 'required|email|max:120|unique:users,email',
            'password' => 'required|string|min:8|max:100',
            'rol'      => ['required', Rule::in(['admin', 'recepcion'])],
            'activo'   => 'sometimes|boolean',
        ]);

        $usuario = User::create($datos); // el cast "hashed" cifra la contraseña

        return response()->json($usuario->only(self::CAMPOS), 201);
    }

    // PUT /api/usuarios/{usuario}   (también sirve para activar y desactivar)
    public function update(Request $request, User $usuario)
    {
        $datos = $request->validate([
            'nombre'   => 'required|string|max:120',
            'email'    => ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($usuario->id)],
            'password' => 'nullable|string|min:8|max:100',
            'rol'      => ['required', Rule::in(['admin', 'recepcion'])],
            'activo'   => 'sometimes|boolean',
        ]);

        // El admin no puede quitarse a sí mismo el acceso
        if ($request->user()->id === $usuario->id) {
            if ($datos['rol'] !== 'admin' || (array_key_exists('activo', $datos) && !$datos['activo'])) {
                return response()->json([
                    'message' => 'No puedes cambiar tu propio rol ni desactivar tu propia cuenta.',
                ], 409);
            }
        }

        if (empty($datos['password'])) {
            unset($datos['password']); // no cambiar la contraseña si viene vacía
        }

        $usuario->update($datos);

        // Un usuario desactivado pierde sus sesiones abiertas
        if ($usuario->activo === false) {
            $usuario->tokens()->delete();
        }

        return response()->json($usuario->fresh()->only(self::CAMPOS), 200);
    }
}