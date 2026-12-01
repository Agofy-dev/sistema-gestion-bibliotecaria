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
                'nombre' => 'lector',
                'descripcion' => 'Consulta de catálogo, disponibilidad, información institucional y estado propio; lectura en sala.',
            ],
            [
                'nombre' => 'bibliotecario',
                'descripcion' => 'Gestión de catálogo, lecturas, devoluciones y registro de donaciones.',
            ],
            [
                'nombre' => 'director',
                'descripcion' => 'Acceso total: usuarios, roles, permisos, reportes, historial y sanciones.',
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['nombre' => $role['nombre']],
                ['descripcion' => $role['descripcion']]
            );
        }
    }
}
