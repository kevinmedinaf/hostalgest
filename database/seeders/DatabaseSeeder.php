<?php

namespace Database\Seeders;

use App\Models\Habitacion;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'nombre' => 'Administrador',
            'email' => 'admin@hostalgest.test',
            'password' => 'Admin12345',
            'rol' => 'admin',
        ]);

        User::create([
            'nombre' => 'Recepcionista',
            'email' => 'recepcion@hostalgest.test',
            'password' => 'Recep12345',
            'rol' => 'recepcion',
        ]);

        for ($i = 1; $i <= 12; $i++) {
            Habitacion::create([
                'numero' => (string) $i,
                'tipo' => $i <= 8 ? 'Sencilla' : 'Doble',
                'tarifa_noche' => $i <= 8 ? 50000 : 80000,
                'tarifa_hora' => $i <= 8 ? 15000 : 25000,
                'estado' => 'disponible',
            ]);
        }
    }
}