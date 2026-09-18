<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionControllerTest extends TestCase
{
    use RefreshDatabase;

    protected Role $superAdminRole;

    protected Role $adminRole;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdminRole = Role::create(['key' => 'super_admin', 'name' => 'SuperAdmin (Director)', 'description' => 'Acceso total', 'status' => true]);
        $this->adminRole = Role::create(['key' => 'admin', 'name' => 'Admin (Bibliotecario)', 'description' => 'Gestión', 'status' => true]);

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
    }

    private function userWithRole(Role $role): User
    {
        return User::factory()->create(['role_id' => $role->id]);
    }

    public function test_permissions_index_requires_authentication(): void
    {
        $this->get('/permissions')->assertRedirect('/login');
    }

    public function test_admin_can_view_permissions_index_but_cannot_create(): void
    {
        $this->actingAs($this->userWithRole($this->adminRole))
            ->get('/permissions')
            ->assertOk();

        $this->actingAs($this->userWithRole($this->adminRole))
            ->get('/permissions/create')
            ->assertForbidden();
    }

    public function test_super_admin_can_view_permissions_index(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/permissions')
            ->assertOk();
    }

    public function test_super_admin_can_view_permission_creation_form(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/permissions/create')
            ->assertOk();
    }

    public function test_super_admin_can_store_a_permission(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/permissions', [
                'name' => 'Crear préstamo',
                'module' => 'loans',
                'action' => 'create',
            ])
            ->assertRedirect('/permissions')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('permissions', ['module' => 'loans', 'action' => 'create']);
    }

    public function test_permission_module_and_action_must_be_unique(): void
    {
        Permission::create(['name' => 'Leer libros', 'module' => 'books', 'action' => 'read']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/permissions', [
                'name' => 'Leer libros duplicado',
                'module' => 'books',
                'action' => 'read',
            ])
            ->assertSessionHasErrors('module');
    }

    public function test_super_admin_can_view_permission_edit_form(): void
    {
        $permission = Permission::create(['name' => 'Leer libros', 'module' => 'books', 'action' => 'read']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get("/permissions/{$permission->id}/edit")
            ->assertOk();
    }

    public function test_super_admin_can_soft_delete_a_permission(): void
    {
        $permission = Permission::create(['name' => 'Leer libros', 'module' => 'books', 'action' => 'read']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->delete("/permissions/{$permission->id}")
            ->assertRedirect('/permissions')
            ->assertSessionHas('success');

        $this->assertSoftDeleted('permissions', ['id' => $permission->id]);
    }

    public function test_index_paginates_fifteen_records_per_page(): void
    {
        for ($i = 1; $i <= 8; $i++) {
            Permission::create(['name' => "extra.pag{$i}", 'module' => 'extra', 'action' => "pag{$i}"]);
        }

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/permissions')
            ->assertOk()
            ->assertViewHas('permissions', function ($paginator) {
                return $paginator->perPage() === 15 && $paginator->total() === 24;
            });
    }

    public function test_user_has_permission_memoizes_repeated_checks(): void
    {
        $user = $this->userWithRole($this->superAdminRole);

        $this->assertTrue($user->hasPermission('users', 'read'));
        $this->assertTrue($user->hasPermission('users', 'read'));
        $this->assertFalse($user->hasPermission('inexistente', 'read'));
    }

    public function test_user_has_any_permission_with_string_notation(): void
    {
        $user = $this->userWithRole($this->superAdminRole);

        $this->assertTrue($user->hasAnyPermission(['users.read', 'inexistente.read']));
        $this->assertFalse($user->hasAnyPermission(['inexistente.read']));
    }

    public function test_user_has_any_permission_with_array_pairs(): void
    {
        $user = $this->userWithRole($this->superAdminRole);

        $this->assertTrue($user->hasAnyPermission([['users', 'read']]));
        $this->assertFalse($user->hasAnyPermission([['inexistente', 'read']]));
    }

    public function test_guest_cannot_access_permissions_index(): void
    {
        $this->get('/permissions')->assertRedirect('/login');
    }

}
