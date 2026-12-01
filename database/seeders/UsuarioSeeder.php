<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Database\Seeder;

class UsuarioSeeder extends Seeder
{
    /**
     * Crea/actualiza la cuenta directiva inicial.
     */
    public function run(): void
    {
        $director = Rol::porClave('director');

        Usuario::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'angelgabrielocquefigueroa123@gmail.com')],
            [
                'primer_nombre' => env('ADMIN_NAME', 'Admin'),
                'segundo_nombre' => null,
                'primer_apellido' => env('ADMIN_LASTNAME', 'Sistema'),
                'segundo_apellido' => null,
                'cedula' => env('ADMIN_CEDULA', '00000000'),
                'password' => env('ADMIN_PASSWORD', env('ADMIN_INITIAL_PASSWORD', 'password')) ?: 'password',
                'rol_id' => $director?->id,
            ]
        );
    }
}
