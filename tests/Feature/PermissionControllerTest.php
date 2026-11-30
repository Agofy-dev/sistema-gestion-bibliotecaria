<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionControllerTest extends TestCase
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
            Permission::create(['codigo' => $code, 'descripcion' => "Descripción de {$code}"]);
        }

        $this->director->permissions()->sync(Permission::pluck('id'));
        $this->bibliotecario->permissions()->sync(
            Permission::whereIn('codigo', ['manage_books', 'manage_readings', 'manage_returns'])->pluck('id')
        );
        $this->lector->permissions()->sync(
            Permission::whereIn('codigo', ['consult_catalog', 'consult_own_status'])->pluck('id')
        );
    }

    private function userWithRole(Role $role): User
    {
        return User::factory()->create(['rol_id' => $role->id]);
    }

    public function test_permissions_index_requires_authentication(): void
    {
        $this->get('/permissions')->assertRedirect('/login');
    }

    public function test_director_can_view_permissions_index(): void
    {
        $this->actingAs($this->userWithRole($this->director))
            ->get('/permissions')
            ->assertOk()
            ->assertSee('Consultar catálogo')
            ->assertSee('Administrar reglas de sanción');
    }

    public function test_bibliotecario_cannot_view_permissions_index(): void
    {
        $this->actingAs($this->userWithRole($this->bibliotecario))
            ->get('/permissions')
            ->assertForbidden();
    }

    public function test_lector_cannot_view_permissions_index(): void
    {
        $this->actingAs($this->userWithRole($this->lector))
            ->get('/permissions')
            ->assertForbidden();
    }

    public function test_catalog_has_19_permissions(): void
    {
        $this->assertSame(19, Permission::count());
    }

    public function test_permission_crud_routes_are_removed(): void
    {
        $this->actingAs($this->userWithRole($this->director))
            ->get('/permissions/create')
            ->assertNotFound();

        $this->actingAs($this->userWithRole($this->director))
            ->post('/permissions', ['nombre' => 'nuevo'])
            ->assertStatus(405);
    }
}
