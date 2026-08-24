<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    private function populateSuperAdminPermissions(): void
    {
        $superAdminRole = Role::where('key', 'super_admin')->first();
        $permissions = Permission::all();

        // syncWithoutDetaching hace el seeder idempotente: adjunta los
        // permisos faltantes sin duplicar filas en la tabla pivote.
        $superAdminRole->permissions()->syncWithoutDetaching($permissions->pluck('id'));
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->populateSuperAdminPermissions();
    }
}
