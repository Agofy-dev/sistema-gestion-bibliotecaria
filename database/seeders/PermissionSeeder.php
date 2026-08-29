<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    private function createPermission(string $name, string $module, string $action): void
    {
        Permission::updateOrCreate(
            ['module' => $module, 'action' => $action],
            ['name' => $name]
        );
    }

    private function createUsersPermissions(): void
    {
        $this->createPermission(name: 'Crear usuario', module: 'users', action: 'create');
        $this->createPermission(name: 'Leer usuarios', module: 'users', action: 'read');
        $this->createPermission(name: 'Actualizar usuario', module: 'users', action: 'update');
        $this->createPermission(name: 'Eliminar usuario', module: 'users', action: 'delete');
    }

    private function createAuthorsPermissions(): void
    {
        $this->createPermission(name: 'Crear autor', module: 'authors', action: 'create');
        $this->createPermission(name: 'Leer autores', module: 'authors', action: 'read');
        $this->createPermission(name: 'Actualizar autor', module: 'authors', action: 'update');
        $this->createPermission(name: 'Eliminar autor', module: 'authors', action: 'delete');
    }

    private function createRolesPermissions(): void
    {
        $this->createPermission(name: 'Crear rol', module: 'roles', action: 'create');
        $this->createPermission(name: 'Leer roles', module: 'roles', action: 'read');
        $this->createPermission(name: 'Actualizar rol', module: 'roles', action: 'update');
        $this->createPermission(name: 'Eliminar rol', module: 'roles', action: 'delete');
    }

    private function createPermissionsPermissions(): void
    {
        $this->createPermission(name: 'Crear permiso', module: 'permissions', action: 'create');
        $this->createPermission(name: 'Leer permisos', module: 'permissions', action: 'read');
        $this->createPermission(name: 'Actualizar permiso', module: 'permissions', action: 'update');
        $this->createPermission(name: 'Eliminar permiso', module: 'permissions', action: 'delete');
    }

    private function createBookCollectionsPermissions(): void
    {
        $this->createPermission(name: 'Crear colección bibliográfica', module: 'book_collections', action: 'create');
        $this->createPermission(name: 'Leer colecciones bibliográficas', module: 'book_collections', action: 'read');
        $this->createPermission(name: 'Actualizar colección bibliográfica', module: 'book_collections', action: 'update');
        $this->createPermission(name: 'Eliminar colección bibliográfica', module: 'book_collections', action: 'delete');
    }

    private function createLocationsPermissions(): void
    {
        $this->createPermission(name: 'Crear ubicación', module: 'locations', action: 'create');
        $this->createPermission(name: 'Leer ubicaciones', module: 'locations', action: 'read');
        $this->createPermission(name: 'Actualizar ubicación', module: 'locations', action: 'update');
        $this->createPermission(name: 'Eliminar ubicación', module: 'locations', action: 'delete');
    }

    private function createBookCategoriesPermissions(): void
    {
        $this->createPermission(name: 'Crear categoría bibliográfica', module: 'book_categories', action: 'create');
        $this->createPermission(name: 'Leer categorías bibliográficas', module: 'book_categories', action: 'read');
        $this->createPermission(name: 'Actualizar categoría bibliográfica', module: 'book_categories', action: 'update');
        $this->createPermission(name: 'Eliminar categoría bibliográfica', module: 'book_categories', action: 'delete');
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->createUsersPermissions();
        $this->createAuthorsPermissions();
        $this->createRolesPermissions();
        $this->createPermissionsPermissions();
        $this->createBookCollectionsPermissions();
        $this->createLocationsPermissions();
        $this->createBookCategoriesPermissions();
    }
}
