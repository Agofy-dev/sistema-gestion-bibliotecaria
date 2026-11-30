<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Bootstrap mínimo para la suite E2E de casos de uso.
 *
 * Crea un Director con credenciales conocidas. El Bibliotecario se crea por la
 * UI (CU-15) y el Lector por el registro público (CU-01), para que la propia
 * suite demuestre esos flujos.
 *
 * Solo se invoca manualmente desde `e2e/global-setup.ts`; no está en
 * `DatabaseSeeder`.
 */
class E2eSeeder extends Seeder
{
    public const DIRECTOR_EMAIL = 'e2e.director@example.com';

    public const DIRECTOR_PASSWORD = 'E2e-Password-2026!';

    public function run(): void
    {
        $director = Role::byKey('director');

        User::updateOrCreate(
            ['email' => self::DIRECTOR_EMAIL],
            [
                'first_name' => 'E2E',
                'middle_name' => null,
                'first_surname' => 'Director',
                'second_surname' => null,
                'identification_number' => 'V-90000001',
                'password' => self::DIRECTOR_PASSWORD,
                'role_id' => $director?->id,
            ]
        );
    }
}
