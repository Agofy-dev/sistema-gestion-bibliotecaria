<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Rol;
use App\Models\Usuario;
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
        $director = Rol::porClave('director');

        Usuario::updateOrCreate(
            ['email' => self::DIRECTOR_EMAIL],
            [
                'primer_nombre' => 'E2E',
                'segundo_nombre' => null,
                'primer_apellido' => 'Director',
                'segundo_apellido' => null,
                'cedula' => 'V-90000001',
                'password' => self::DIRECTOR_PASSWORD,
                'rol_id' => $director?->id,
            ]
        );
    }
}
