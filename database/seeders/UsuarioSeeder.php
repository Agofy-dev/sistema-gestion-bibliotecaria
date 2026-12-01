<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Crea/actualiza la cuenta directiva inicial.
     */
    public function run(): void
    {
        $director = Role::byKey('director');

        User::updateOrCreate(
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
