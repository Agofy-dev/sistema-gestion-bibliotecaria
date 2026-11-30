<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleControllerTest extends TestCase
{
    use RefreshDatabase;

    private Role $director;

    private Role $bibliotecario;

    private Role $lector;

    protected function setUp(): void
    {
        parent::setUp();

        $this->director = Role::create(['nombre' => 'director', 'descripcion' => 'Acceso total']);
        $this->bibliotecario = Role::create(['nombre' => 'bibliotecario', 'descripcion' => 'Gestión']);
        $this->lector = Role::create(['nombre' => 'lector', 'descripcion' => 'Consulta']);

        $codes = [
            'consult_catalog', 'consult_availability', 'consult_institutional_info',
            'consult_own_status', 'read_in_room', 'manage_readings', 'manage_returns',
            'manage_books', 'manage_book_copies', 'manage_categories',
            'register_donations', 'decide_donations', 'manage_users',
            'manage_user_roles', 'manage_role_permissions', 'manage_reports',
            'consult_history', 'manage_incidents_sanctions', 'manage_sanction_rules',
        ];

        foreach ($codes as $code) {
            Permission::create(['codigo' => $code, 'descripcion' => $code]);
        }

        $this->director->permissions()->sync(Permission::pluck('id'));
        $this->bibliotecario->permissions()->sync(
            Permission::whereIn('codigo', [
                'consult_catalog', 'consult_availability', 'consult_institutional_info',
                'consult_own_status', 'read_in_room', 'manage_readings', 'manage_returns',
                'manage_books', 'manage_book_copies', 'manage_categories', 'register_donations',
            ])->pluck('id')
        );
        $this->lector->permissions()->sync(
            Permission::whereIn('codigo', [
                'consult_catalog', 'consult_availability', 'consult_institutional_info',
                'consult_own_status', 'read_in_room',
            ])->pluck('id')
        );
    }

    private function userWithRole(Role $role): User
    {
        return User::factory()->create(['rol_id' => $role->id]);
    }

    public function test_roles_index_requires_authentication(): void
    {
        $this->get('/roles')->assertRedirect('/login');
    }

    public function test_director_can_view_roles_index(): void
    {
        $this->actingAs($this->userWithRole($this->director))
            ->get('/roles')
            ->assertOk()
            ->assertSee('director')
            ->assertSee('bibliotecario')
            ->assertSee('lector');
    }

    public function test_bibliotecario_cannot_view_roles_index(): void
    {
        $this->actingAs($this->userWithRole($this->bibliotecario))
            ->get('/roles')
            ->assertForbidden();
    }

    public function test_lector_cannot_view_roles_index(): void
    {
        $this->actingAs($this->userWithRole($this->lector))
            ->get('/roles')
            ->assertForbidden();
    }

    public function test_director_can_edit_role_permissions(): void
    {
        $this->actingAs($this->userWithRole($this->director))
            ->get("/roles/{$this->lector->id}/edit")
            ->assertOk()
            ->assertSee('Consultar catálogo')
            ->assertSee('Lectura en sala');
    }

    public function test_bibliotecario_cannot_edit_role_permissions(): void
    {
        $this->actingAs($this->userWithRole($this->bibliotecario))
            ->get("/roles/{$this->lector->id}/edit")
            ->assertForbidden();
    }

    public function test_director_can_update_description_and_sync_permissions(): void
    {
        $selected = Permission::whereIn('codigo', ['consult_catalog', 'consult_own_status'])->pluck('id')->all();

        $this->actingAs($this->userWithRole($this->director))
            ->put("/roles/{$this->lector->id}", [
                'descripcion' => 'Lector con consulta básica.',
                'permissions' => $selected,
            ])
            ->assertRedirect('/roles')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('roles', [
            'id' => $this->lector->id,
            'descripcion' => 'Lector con consulta básica.',
        ]);

        $this->assertEqualsCanonicalizing($selected, $this->lector->fresh()->permissions->pluck('id')->all());
    }

    public function test_update_requires_description(): void
    {
        $this->actingAs($this->userWithRole($this->director))
            ->put("/roles/{$this->lector->id}", ['descripcion' => ''])
            ->assertSessionHasErrors('descripcion');
    }

    public function test_roles_are_fixed_and_crud_routes_are_removed(): void
    {
        $this->actingAs($this->userWithRole($this->director))
            ->post('/roles', ['nombre' => 'nuevo'])
            ->assertStatus(405);

        $this->actingAs($this->userWithRole($this->director))
            ->delete("/roles/{$this->lector->id}")
            ->assertStatus(405);
    }
}
