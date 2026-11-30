<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserControllerTest extends TestCase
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

    public function test_users_index_requires_authentication(): void
    {
        $this->get('/users')->assertRedirect('/login');
    }

    public function test_lector_can_view_users_index_but_cannot_create(): void
    {
        $this->actingAs($this->userWithRole($this->lectorRole))
            ->get('/users')
            ->assertOk();

        $this->actingAs($this->userWithRole($this->lectorRole))
            ->get('/users/create')
            ->assertForbidden();
    }

    public function test_super_admin_can_view_users_index(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/users')
            ->assertOk();
    }

    public function test_super_admin_can_store_a_user(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/users', [
                'name' => 'Nuevo',
                'second_name' => 'Usuario',
                'last_name' => 'Ejemplo',
                'second_last_name' => 'Prueba',
                'cedula' => '99999999',
                'telefono' => '0414-5555555',
                'email' => 'nuevo@example.com',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'role_id' => $this->lectorRole->id,
            ])
            ->assertRedirect('/users')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'email' => 'nuevo@example.com',
            'identification_number' => '99999999',
            'role_id' => $this->lectorRole->id,
        ]);
    }

    public function test_non_super_admin_cannot_create_users(): void
    {
        $this->actingAs($this->userWithRole($this->adminRole))
            ->post('/users', [
                'name' => 'Nuevo',
                'last_name' => 'Ejemplo',
                'cedula' => '88888888',
                'email' => 'nuevo2@example.com',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'role_id' => $this->lectorRole->id,
            ])
            ->assertForbidden();
    }

    public function test_user_cedula_must_be_unique_on_store(): void
    {
        $this->userWithRole($this->superAdminRole);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/users', [
                'name' => 'Nuevo',
                'last_name' => 'Ejemplo',
                'cedula' => $this->superAdminRole->users()->first()->cedula,
                'email' => 'nuevo3@example.com',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'role_id' => $this->lectorRole->id,
            ])
            ->assertSessionHasErrors('cedula');
    }

    public function test_super_admin_can_update_a_user_preserving_unique_fields(): void
    {
        $target = $this->userWithRole($this->lectorRole);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->put("/users/{$target->id}", [
                'name' => 'Modificado',
                'last_name' => $target->last_name,
                'cedula' => $target->cedula,
                'telefono' => $target->telefono,
                'email' => $target->email,
                'role_id' => $this->adminRole->id,
            ])
            ->assertRedirect('/users')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', ['id' => $target->id, 'first_name' => 'Modificado', 'role_id' => $this->adminRole->id]);
    }

    public function test_super_admin_can_soft_delete_a_user(): void
    {
        $target = $this->userWithRole($this->lectorRole);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->delete("/users/{$target->id}")
            ->assertRedirect('/users')
            ->assertSessionHas('success');

        $this->assertSoftDeleted('users', ['id' => $target->id]);
    }

    public function test_non_super_admin_update_preserves_role(): void
    {
        $target = $this->userWithRole($this->lectorRole);

        $this->actingAs($this->userWithRole($this->adminRole))
            ->put("/users/{$target->id}", [
                'name' => 'Intento',
                'last_name' => $target->last_name,
                'cedula' => $target->cedula,
                'email' => $target->email,
                'role_id' => $this->superAdminRole->id,
            ])
            ->assertRedirect('/users')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', ['id' => $target->id, 'role_id' => $this->lectorRole->id]);
    }

    public function test_users_index_paginates_fifteen_records_per_page(): void
    {
        \App\Models\User::factory()->count(16)->create(['role_id' => $this->lectorRole->id]);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/users')
            ->assertOk()
            ->assertViewHas('users', function ($paginator) {
                return $paginator->perPage() === 15;
            });
    }

    public function test_store_hashes_password(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/users', [
                'name' => 'Hash',
                'last_name' => 'Prueba',
                'cedula' => 'V-77777777',
                'email' => 'hash@example.com',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'role_id' => $this->lectorRole->id,
            ])
            ->assertRedirect('/users');

        $user = \App\Models\User::where('email', 'hash@example.com')->first();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('secret123', $user->password));
    }

    public function test_update_without_password_keeps_current_password(): void
    {
        $target = $this->userWithRole($this->lectorRole);
        $originalHash = $target->password;

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->put("/users/{$target->id}", [
                'name' => 'SinClave',
                'last_name' => $target->last_name,
                'cedula' => $target->cedula,
                'email' => $target->email,
                'role_id' => $this->lectorRole->id,
            ])
            ->assertRedirect('/users');

        $this->assertEquals($originalHash, $target->refresh()->password);
    }

    public function test_soft_deleted_user_excluded_from_index(): void
    {
        $target = $this->userWithRole($this->lectorRole);
        $target->delete();

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/users')
            ->assertOk()
            ->assertDontSee($target->email);
    }

    public function test_admin_can_view_edit_form(): void
    {
        $target = $this->userWithRole($this->lectorRole);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get("/users/{$target->id}/edit")
            ->assertOk();
    }

}
