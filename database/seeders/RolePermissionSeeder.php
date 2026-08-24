<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    private function populateSuperAdminPermissions(): void
    {
        $superAdminRole = Role::byKey('super_admin');

        if (! $superAdminRole) {
            return;
        }

        // Sincroniza de forma idempotente todos los permisos existentes al rol SuperAdmin
        $superAdminRole->permissions()->sync(Permission::all()->pluck('id'));
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->populateSuperAdminPermissions();
    }
}
