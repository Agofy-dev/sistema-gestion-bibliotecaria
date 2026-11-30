<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Matriz de permisos por rol del RF v1.5.4.
     *
     * @var array<string, array<int, string>>
     */
    private const MATRIX = [
        'lector' => [
            'consult_catalog',
            'consult_availability',
            'consult_institutional_info',
            'consult_own_status',
            'read_in_room',
        ],
        'bibliotecario' => [
            'consult_catalog',
            'consult_availability',
            'consult_institutional_info',
            'consult_own_status',
            'read_in_room',
            'manage_readings',
            'manage_returns',
            'manage_books',
            'manage_book_copies',
            'manage_categories',
            'register_donations',
        ],
        'director' => [
            'consult_catalog',
            'consult_availability',
            'consult_institutional_info',
            'consult_own_status',
            'read_in_room',
            'manage_readings',
            'manage_returns',
            'manage_books',
            'manage_book_copies',
            'manage_categories',
            'register_donations',
            'decide_donations',
            'manage_users',
            'manage_user_roles',
            'manage_role_permissions',
            'manage_reports',
            'consult_history',
            'manage_incidents_sanctions',
            'manage_sanction_rules',
        ],
    ];

    public function run(): void
    {
        foreach (self::MATRIX as $roleName => $permissions) {
            $role = Role::byKey($roleName);

            if ($role === null) {
                continue;
            }

            $role->permissions()->sync(
                Permission::whereIn('codigo', $permissions)->pluck('id')->all()
            );
        }
    }
}
