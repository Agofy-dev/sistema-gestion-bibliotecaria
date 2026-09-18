<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleControllerTest extends TestCase
{
    use RefreshDatabase;

    protected Role $superAdminRole;

    protected Role $adminRole;

    protected Role $lectorRole;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdminRole = Role::create(['key' => 'super_admin', 'name' => 'SuperAdmin (Director)', 'description' => 'Acceso total', 'status' => true]);
        $this->adminRole = Role::create(['key' => 'admin', 'name' => 'Admin (Bibliotecario)', 'description' => 'Gestión', 'status' => true]);
        $this->lectorRole = Role::create(['key' => 'lector', 'name' => 'Lector (Usuario Normal)', 'description' => 'Consulta', 'status' => true]);

        $this->seedPermissions();
    }

    private function seedPermissions(): void
    {
        $modules = ['users', 'authors', 'roles', 'permissions'];
        $actions = ['create', 'read', 'update', 'delete'];
        $allPermissions = [];

        foreach ($modules as $module) {
            foreach ($actions as $action) {
                $perm = Permission::create(['name' => "{$module}.{$action}", 'module' => $module, 'action' => $action]);
                $allPermissions[] = $perm->id;
            }
        }

        $this->superAdminRole->permissions()->sync($allPermissions);

        $adminPerms = Permission::where('module', 'users')->whereIn('action', ['read', 'update'])
            ->orWhere('module', 'authors')
            ->orWhere(function ($q) {
                $q->where('module', 'roles')->where('action', 'read');
            })
            ->orWhere(function ($q) {
                $q->where('module', 'permissions')->where('action', 'read');
            })->pluck('id');
        $this->adminRole->permissions()->sync($adminPerms);

        $lectorPerms = Permission::where('module', 'users')->where('action', 'read')
            ->orWhere(function ($q) {
                $q->where('module', 'authors')->where('action', 'read');
            })->pluck('id');
        $this->lectorRole->permissions()->sync($lectorPerms);
    }

    private function userWithRole(Role $role): User
    {
        return User::factory()->create(['role_id' => $role->id]);
    }

    public function test_roles_index_requires_authentication(): void
    {
        $this->get('/roles')->assertRedirect('/login');
    }

    public function test_lector_cannot_access_roles_module(): void
    {
        $this->actingAs($this->userWithRole($this->lectorRole))
            ->get('/roles')
            ->assertForbidden();
    }

    public function test_admin_can_view_roles_index_but_cannot_create(): void
    {
        $this->actingAs($this->userWithRole($this->adminRole))
            ->get('/roles')
            ->assertOk();

        $this->actingAs($this->userWithRole($this->adminRole))
            ->get('/roles/create')
            ->assertForbidden();
    }

    public function test_super_admin_can_view_roles_index(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/roles')
            ->assertOk();
    }

    public function test_super_admin_can_view_role_creation_form(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/roles/create')
            ->assertOk();
    }

    public function test_super_admin_can_view_role_edit_form(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get("/roles/{$this->adminRole->id}/edit")
            ->assertOk();
    }

    public function test_super_admin_can_create_a_role_with_permissions(): void
    {
        $permission = Permission::create(['name' => 'Crear libro', 'module' => 'books', 'action' => 'create']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/roles', [
                'key' => 'encargado_catalogo',
                'name' => 'Encargado de Catálogo',
                'description' => 'Gestiona el catálogo de libros',
                'status' => true,
                'permissions' => [$permission->id],
            ])
            ->assertRedirect('/roles')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('roles', ['key' => 'encargado_catalogo']);
        $this->assertDatabaseHas('role_permissions', ['permission_id' => $permission->id]);
    }

    public function test_role_key_validation_requires_lowercase_underscores(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/roles', [
                'key' => 'Key Invalida!',
                'name' => 'Rol',
                'description' => 'Descripción',
            ])
            ->assertSessionHasErrors('key');
    }

    public function test_super_admin_cannot_delete_super_admin_role(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->delete("/roles/{$this->superAdminRole->id}")
            ->assertForbidden();
    }

    public function test_role_with_users_cannot_be_deleted(): void
    {
        $this->userWithRole($this->adminRole);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->from('/roles')
            ->delete("/roles/{$this->adminRole->id}")
            ->assertRedirect('/roles')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('roles', ['id' => $this->adminRole->id]);
    }

    public function test_super_admin_can_soft_delete_an_unassigned_role(): void
    {
        $orphanRole = Role::create(['key' => 'catalogo', 'name' => 'Catálogo', 'description' => 'Rol temporal', 'status' => true]);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->delete("/roles/{$orphanRole->id}")
            ->assertRedirect('/roles')
            ->assertSessionHas('success');

        $this->assertSoftDeleted('roles', ['id' => $orphanRole->id]);
    }

    public function test_index_paginates_fifteen_records_per_page(): void
    {
        for ($i = 1; $i <= 13; $i++) {
            Role::create(['key' => "extra_{$i}", 'name' => "Extra {$i}", 'description' => 'Paginación', 'status' => true]);
        }

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/roles')
            ->assertOk()
            ->assertViewHas('roles', function ($paginator) {
                return $paginator->perPage() === 15 && $paginator->total() === 16;
            });
    }
}
