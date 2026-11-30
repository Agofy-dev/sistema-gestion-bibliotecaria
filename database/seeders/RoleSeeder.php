<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Siembra los tres roles fijos del sistema.
     */
    public function run(): void
    {
        $roles = [
            [
                'name' => 'lector',
                'description' => 'Consulta de catálogo, disponibilidad, información institucional y estado propio; lectura en sala.',
            ],
            [
                'name' => 'bibliotecario',
                'description' => 'Gestión de catálogo, lecturas, devoluciones y registro de donaciones.',
            ],
            [
                'name' => 'director',
                'description' => 'Acceso total: usuarios, roles, permisos, reportes, historial y sanciones.',
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['name' => $role['name']],
                ['description' => $role['description']]
            );
        }
    }
}
