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
                'first_name' => env('ADMIN_NAME', 'Admin'),
                'middle_name' => null,
                'first_surname' => env('ADMIN_LASTNAME', 'Sistema'),
                'second_surname' => null,
                'identification_number' => env('ADMIN_CEDULA', '00000000'),
                'password' => env('ADMIN_PASSWORD', env('ADMIN_INITIAL_PASSWORD', 'password')) ?: 'password',
                'role_id' => $director?->id,
            ]
        );
    }
}
