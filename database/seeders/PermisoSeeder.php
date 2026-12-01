<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Permiso;
use Illuminate\Database\Seeder;

class PermisoSeeder extends Seeder
{
    /**
     * Catálogo fijo de 19 permisos del RF v1.5.4, con códigos en español.
     *
     * @var array<string, string>
     */
    private const PERMISOS = [
        'consultar_catalogo' => 'Consultar el catálogo bibliográfico.',
        'consultar_disponibilidad' => 'Consultar la disponibilidad de ejemplares.',
        'consultar_informacion_institucional' => 'Consultar la información institucional.',
        'consultar_estado_propio' => 'Consultar el estado propio del lector.',
        'leer_en_sala' => 'Ser asignado a una lectura en sala.',
        'gestionar_lecturas' => 'Gestionar lecturas en sala.',
        'gestionar_devoluciones' => 'Gestionar devoluciones e inspecciones.',
        'gestionar_libros' => 'Gestionar obras y autores.',
        'gestionar_ejemplares' => 'Gestionar ejemplares.',
        'gestionar_categorias' => 'Gestionar categorías y colecciones.',
        'registrar_donaciones' => 'Registrar donaciones.',
        'decidir_donaciones' => 'Aprobar o rechazar donaciones.',
        'gestionar_usuarios' => 'Gestionar usuarios.',
        'gestionar_roles_usuarios' => 'Asignar roles a usuarios.',
        'gestionar_permisos_roles' => 'Asignar permisos a roles.',
        'gestionar_reportes' => 'Generar reportes.',
        'consultar_historial' => 'Consultar información histórica.',
        'gestionar_incidencias_sanciones' => 'Gestionar incidencias y sanciones.',
        'administrar_reglas_sancion' => 'Administrar reglas de sanción.',
    ];

    public function run(): void
    {
        foreach (self::PERMISOS as $codigo => $descripcion) {
            Permiso::updateOrCreate(
                ['codigo' => $codigo],
                ['descripcion' => $descripcion]
            );
        }

        Permiso::whereNotIn('codigo', array_keys(self::PERMISOS))->delete();
    }
}
