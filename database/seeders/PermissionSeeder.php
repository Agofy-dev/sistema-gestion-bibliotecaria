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

    private function createBooksPermissions(): void
    {
        $this->createPermission(name: 'Crear libro', module: 'books', action: 'create');
        $this->createPermission(name: 'Leer libros', module: 'books', action: 'read');
        $this->createPermission(name: 'Actualizar libro', module: 'books', action: 'update');
        $this->createPermission(name: 'Eliminar libro', module: 'books', action: 'delete');
    }

    private function createBookCasesPermissions(): void
    {
        $this->createPermission(name: 'Crear estante', module: 'book_cases', action: 'create');
        $this->createPermission(name: 'Leer estantes', module: 'book_cases', action: 'read');
        $this->createPermission(name: 'Actualizar estante', module: 'book_cases', action: 'update');
        $this->createPermission(name: 'Eliminar estante', module: 'book_cases', action: 'delete');
    }

    private function createDonorsPermissions(): void
    {
        $this->createPermission(name: 'Crear donante', module: 'donors', action: 'create');
        $this->createPermission(name: 'Leer donantes', module: 'donors', action: 'read');
        $this->createPermission(name: 'Actualizar donante', module: 'donors', action: 'update');
        $this->createPermission(name: 'Eliminar donante', module: 'donors', action: 'delete');
    }

    private function createTransactionsPermissions(): void
    {
        $this->createPermission(name: 'Crear transacción', module: 'transactions', action: 'create');
        $this->createPermission(name: 'Leer transacciones', module: 'transactions', action: 'read');
        $this->createPermission(name: 'Actualizar transacción', module: 'transactions', action: 'update');
        $this->createPermission(name: 'Eliminar transacción', module: 'transactions', action: 'delete');
    }

    private function createBookCopiesPermissions(): void
    {
        $this->createPermission(name: 'Crear ejemplar', module: 'book_copies', action: 'create');
        $this->createPermission(name: 'Leer ejemplares', module: 'book_copies', action: 'read');
        $this->createPermission(name: 'Actualizar ejemplar', module: 'book_copies', action: 'update');
        $this->createPermission(name: 'Eliminar ejemplar', module: 'book_copies', action: 'delete');
    }

    private function createFinesPermissions(): void
    {
        $this->createPermission(name: 'Listar sanciones', module: 'fines', action: 'index');
        $this->createPermission(name: 'Crear sanción (form)', module: 'fines', action: 'create');
        $this->createPermission(name: 'Guardar sanción', module: 'fines', action: 'store');
        $this->createPermission(name: 'Ver sanción', module: 'fines', action: 'show');
        $this->createPermission(name: 'Editar sanción (form)', module: 'fines', action: 'edit');
        $this->createPermission(name: 'Actualizar sanción', module: 'fines', action: 'update');
        $this->createPermission(name: 'Eliminar sanción', module: 'fines', action: 'destroy');
        $this->createPermission(name: 'Pagar sanción', module: 'fines', action: 'pay');
        $this->createPermission(name: 'Condonar sanción', module: 'fines', action: 'waive');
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
        $this->createBooksPermissions();
        $this->createBookCasesPermissions();
        $this->createDonorsPermissions();
        $this->createTransactionsPermissions();
        $this->createBookCopiesPermissions();
        $this->createFinesPermissions();
    }
}
