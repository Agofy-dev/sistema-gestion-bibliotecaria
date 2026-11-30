<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /**
     * Catálogo fijo de 19 permisos del RF v1.5.4.
     *
     * Los códigos se mantienen temporalmente en inglés hasta F3.
     *
     * @var array<string, string>
     */
    private const PERMISSIONS = [
        'consult_catalog' => 'Consultar el catálogo bibliográfico.',
        'consult_availability' => 'Consultar la disponibilidad de ejemplares.',
        'consult_institutional_info' => 'Consultar la información institucional.',
        'consult_own_status' => 'Consultar el estado propio del lector.',
        'read_in_room' => 'Ser asignado a una lectura en sala.',
        'manage_readings' => 'Gestionar lecturas en sala.',
        'manage_returns' => 'Gestionar devoluciones e inspecciones.',
        'manage_books' => 'Gestionar obras y autores.',
        'manage_book_copies' => 'Gestionar ejemplares.',
        'manage_categories' => 'Gestionar categorías y colecciones.',
        'register_donations' => 'Registrar donaciones.',
        'decide_donations' => 'Aprobar o rechazar donaciones.',
        'manage_users' => 'Gestionar usuarios.',
        'manage_user_roles' => 'Asignar roles a usuarios.',
        'manage_role_permissions' => 'Asignar permisos a roles.',
        'manage_reports' => 'Generar reportes.',
        'consult_history' => 'Consultar información histórica.',
        'manage_incidents_sanctions' => 'Gestionar incidencias y sanciones.',
        'manage_sanction_rules' => 'Administrar reglas de sanción.',
    ];

    public function run(): void
    {
        foreach (self::PERMISSIONS as $codigo => $descripcion) {
            Permission::updateOrCreate(
                ['codigo' => $codigo],
                ['descripcion' => $descripcion]
            );
        }

        Permission::whereNotIn('codigo', array_keys(self::PERMISSIONS))->delete();
    }
}
