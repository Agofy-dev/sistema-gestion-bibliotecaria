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

        $superAdminRole->permissions()->sync(Permission::all()->pluck('id'));
    }

    private function populateAdminPermissions(): void
    {
        $adminRole = Role::byKey('admin');

        if (! $adminRole) {
            return;
        }

        $adminPermissions = Permission::where(function ($query) {
            $query->where('module', 'users')->whereIn('action', ['read', 'update'])
                ->orWhere('module', 'authors')
                ->orWhere('module', 'roles')->where('action', 'read')
                ->orWhere('module', 'permissions')->where('action', 'read')
                ->orWhere('module', 'book_collections')
                ->orWhere('module', 'locations')
                ->orWhere('module', 'book_categories')
                ->orWhere('module', 'book_cases')
                ->orWhere('module', 'donors')
                ->orWhere('module', 'books')
                ->orWhere('module', 'transactions')
                ->orWhere('module', 'book_copies')
                ->orWhere('module', 'fines');
        })->pluck('id');

        $adminRole->permissions()->sync($adminPermissions);
    }

    private function populateLectorPermissions(): void
    {
        $lectorRole = Role::byKey('lector');

        if (! $lectorRole) {
            return;
        }

        $lectorPermissions = Permission::where(function ($query) {
            $query->where('module', 'users')->where('action', 'read')
                ->orWhere('module', 'authors')->where('action', 'read');
        })->pluck('id');

        $lectorRole->permissions()->sync($lectorPermissions);
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->populateSuperAdminPermissions();
        $this->populateAdminPermissions();
        $this->populateLectorPermissions();
    }
}
