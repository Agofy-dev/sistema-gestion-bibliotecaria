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

        $this->superAdminRole = Role::create(['nombre' => 'director', 'descripcion' => 'Acceso total']);
        $this->adminRole = Role::create(['nombre' => 'bibliotecario', 'descripcion' => 'Gestión']);
        $this->lectorRole = Role::create(['nombre' => 'lector', 'descripcion' => 'Consulta']);

        $this->seedPermissions();
    }

    private function seedPermissions(): void
    {
        $lector = [
            'consult_catalog', 'consult_availability', 'consult_institutional_info',
            'consult_own_status', 'read_in_room',
        ];

        $bibliotecario = array_merge($lector, [
            'manage_readings', 'manage_returns', 'manage_books',
            'manage_book_copies', 'manage_categories', 'register_donations',
        ]);

        $director = array_merge($bibliotecario, [
            'decide_donations', 'manage_users', 'manage_user_roles',
            'manage_role_permissions', 'manage_reports', 'consult_history',
            'manage_incidents_sanctions', 'manage_sanction_rules',
        ]);

        foreach ($director as $code) {
            Permission::firstOrCreate(['codigo' => $code], ['descripcion' => $code]);
        }

        $this->superAdminRole->permissions()->sync(Permission::whereIn('codigo', $director)->pluck('id'));
        $this->adminRole->permissions()->sync(Permission::whereIn('codigo', $bibliotecario)->pluck('id'));
        $this->lectorRole->permissions()->sync(Permission::whereIn('codigo', $lector)->pluck('id'));
    }


    private function userWithRole(Role $role): User
    {
        return User::factory()->create(['rol_id' => $role->id]);
    }

    public function test_users_index_requires_authentication(): void
    {
        $this->get('/users')->assertRedirect('/login');
    }

    public function test_lector_cannot_access_users_management(): void
    {
        $this->actingAs($this->userWithRole($this->lectorRole))
            ->get('/users')
            ->assertForbidden();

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
                'primer_nombre' => 'Nuevo',
                'segundo_nombre' => 'Usuario',
                'primer_apellido' => 'Ejemplo',
                'segundo_apellido' => 'Prueba',
                'cedula' => '99999999',
                'telefono' => '0414-5555555',
                'email' => 'nuevo@example.com',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'rol_id' => $this->lectorRole->id,
            ])
            ->assertRedirect('/users')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('usuarios', [
            'email' => 'nuevo@example.com',
            'cedula' => '99999999',
            'rol_id' => $this->lectorRole->id,
        ]);
    }

    public function test_non_super_admin_cannot_create_users(): void
    {
        $this->actingAs($this->userWithRole($this->adminRole))
            ->post('/users', [
                'primer_nombre' => 'Nuevo',
                'primer_apellido' => 'Ejemplo',
                'cedula' => '88888888',
                'email' => 'nuevo2@example.com',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'rol_id' => $this->lectorRole->id,
            ])
            ->assertForbidden();
    }

    public function test_user_cedula_must_be_unique_on_store(): void
    {
        $this->userWithRole($this->superAdminRole);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/users', [
                'primer_nombre' => 'Nuevo',
                'primer_apellido' => 'Ejemplo',
                'cedula' => $this->superAdminRole->users()->first()->cedula,
                'email' => 'nuevo3@example.com',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'rol_id' => $this->lectorRole->id,
            ])
            ->assertSessionHasErrors('cedula');
    }

    public function test_super_admin_can_update_a_user_preserving_unique_fields(): void
    {
        $target = $this->userWithRole($this->lectorRole);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->put("/users/{$target->id}", [
                'primer_nombre' => 'Modificado',
                'primer_apellido' => $target->primer_apellido,
                'cedula' => $target->cedula,
                'telefono' => $target->telefono,
                'email' => $target->email,
                'rol_id' => $this->adminRole->id,
            ])
            ->assertRedirect('/users')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('usuarios', ['id' => $target->id, 'primer_nombre' => 'Modificado', 'rol_id' => $this->adminRole->id]);
    }

    public function test_super_admin_can_soft_delete_a_user(): void
    {
        $target = $this->userWithRole($this->lectorRole);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->delete("/users/{$target->id}")
            ->assertRedirect('/users')
            ->assertSessionHas('success');

        $this->assertSoftDeleted('usuarios', ['id' => $target->id]);
    }

    public function test_bibliotecario_cannot_update_users(): void
    {
        $target = $this->userWithRole($this->lectorRole);

        $this->actingAs($this->userWithRole($this->adminRole))
            ->put("/users/{$target->id}", [
                'primer_nombre' => 'Intento',
                'primer_apellido' => $target->primer_apellido,
                'cedula' => $target->cedula,
                'email' => $target->email,
                'rol_id' => $this->superAdminRole->id,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('usuarios', ['id' => $target->id, 'rol_id' => $this->lectorRole->id]);
    }

    public function test_users_index_paginates_fifteen_records_per_page(): void
    {
        \App\Models\User::factory()->count(16)->create(['rol_id' => $this->lectorRole->id]);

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
                'primer_nombre' => 'Hash',
                'primer_apellido' => 'Prueba',
                'cedula' => 'V-77777777',
                'email' => 'hash@example.com',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
                'rol_id' => $this->lectorRole->id,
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
                'primer_nombre' => 'SinClave',
                'primer_apellido' => $target->primer_apellido,
                'cedula' => $target->cedula,
                'email' => $target->email,
                'rol_id' => $this->lectorRole->id,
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
