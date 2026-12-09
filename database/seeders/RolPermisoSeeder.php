<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Permiso;
use App\Models\Rol;
use Illuminate\Database\Seeder;

class RolPermisoSeeder extends Seeder
{
    /**
     * Matriz de permisos por rol del RF v1.5.4.
     *
     * @var array<string, array<int, string>>
     */
    private const MATRIZ = [
        'lector' => [
            'consultar_catalogo',
            'consultar_disponibilidad',
            'consultar_informacion_institucional',
            'consultar_estado_propio',
            'leer_en_sala',
        ],
        'bibliotecario' => [
            'consultar_catalogo',
            'consultar_disponibilidad',
            'consultar_informacion_institucional',
            'consultar_estado_propio',
            'leer_en_sala',
            'gestionar_lecturas',
            'gestionar_devoluciones',
            'gestionar_libros',
            'gestionar_ejemplares',
            'gestionar_categorias',
            'registrar_donaciones',
            'gestionar_incidencias_sanciones',
        ],
        'director' => [
            'consultar_catalogo',
            'consultar_disponibilidad',
            'consultar_informacion_institucional',
            'consultar_estado_propio',
            'leer_en_sala',
            'gestionar_lecturas',
            'gestionar_devoluciones',
            'gestionar_libros',
            'gestionar_ejemplares',
            'gestionar_categorias',
            'registrar_donaciones',
            'decidir_donaciones',
            'gestionar_usuarios',
            'gestionar_roles_usuarios',
            'gestionar_permisos_roles',
            'gestionar_reportes',
            'consultar_historial',
            'gestionar_incidencias_sanciones',
            'administrar_reglas_sancion',
        ],
    ];

    public function run(): void
    {
        foreach (self::MATRIZ as $nombreRol => $permisos) {
            $rol = Rol::porClave($nombreRol);

            if ($rol === null) {
                continue;
            }

            $rol->permisos()->sync(
                Permiso::whereIn('codigo', $permisos)->pluck('id')->all()
            );
        }
    }
}
