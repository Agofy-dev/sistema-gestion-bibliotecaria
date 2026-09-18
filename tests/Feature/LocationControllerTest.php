<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationControllerTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $roleKey): User
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);

        return User::factory()->create([
            'role_id' => Role::where('key', $roleKey)->first()->id,
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/locations')->assertRedirect('/login');
    }

    public function test_lector_cannot_access_the_module(): void
    {
        $lector = $this->createUserWithRole('lector');

        $this->actingAs($lector)
            ->get('/locations')
            ->assertForbidden();

        $this->actingAs($lector)
            ->post('/locations', [
                'name' => 'Ubicación Inválida',
                'code' => 'LOC-9999',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('locations', 0);
    }

    public function test_admin_can_view_the_locations_index(): void
    {
        Location::factory()->count(3)->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/locations')
            ->assertOk()
            ->assertSee('Gestión de Ubicaciones');
    }

    public function test_super_admin_can_create_a_location(): void
    {
        $superAdmin = $this->createUserWithRole('super_admin');

        $response = $this->actingAs($superAdmin)
            ->post('/locations', [
                'name' => 'Sala de Lectura',
                'code' => 'LOC-0001',
                'status' => 1,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/locations')
            ->assertSessionHas('success', 'Ubicación creada exitosamente.');

        $this->assertDatabaseHas('locations', [
            'name' => 'Sala de Lectura',
            'code' => 'LOC-0001',
            'status' => true,
        ]);
    }

    public function test_name_and_code_are_required_on_creation(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/locations', [])
            ->assertSessionHasErrors(['name', 'code']);

        $this->assertDatabaseCount('locations', 0);
    }

    public function test_code_must_be_unique_ignoring_soft_deleted_records(): void
    {
        Location::factory()->create(['code' => 'LOC-0001']);
        Location::factory()->create(['code' => 'LOC-0002'])->delete();

        $admin = $this->createUserWithRole('admin');

        // Un código activo duplicado falla...
        $this->actingAs($admin)
            ->post('/locations', [
                'name' => 'Ubicación Duplicada',
                'code' => 'LOC-0001',
                'status' => 1,
            ])
            ->assertSessionHasErrors('code');

        // ...pero el código de un registro eliminado (soft delete) puede reutilizarse.
        $this->actingAs($admin)
            ->post('/locations', [
                'name' => 'Ubicación Reutilizada',
                'code' => 'LOC-0002',
                'status' => 1,
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_admin_can_update_a_location(): void
    {
        $location = Location::factory()->create();
        $admin = $this->createUserWithRole('admin');

        $response = $this->actingAs($admin)
            ->put("/locations/{$location->id}", [
                'name' => 'Ubicación Actualizada',
                'code' => $location->code,
                'status' => 0,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/locations')
            ->assertSessionHas('success', 'Ubicación actualizada correctamente.');

        $this->assertSame('Ubicación Actualizada', $location->refresh()->name);
        $this->assertFalse($location->refresh()->status);
    }

    public function test_update_validates_code_against_other_records(): void
    {
        $other = Location::factory()->create(['code' => 'LOC-1111']);
        $location = Location::factory()->create(['code' => 'LOC-2222']);
        $admin = $this->createUserWithRole('admin');

        // Mantener su propio código es válido...
        $this->actingAs($admin)
            ->put("/locations/{$location->id}", [
                'name' => $location->name,
                'code' => 'LOC-2222',
                'status' => 1,
            ])
            ->assertSessionHasNoErrors();

        // ...pero apropiarse del código ajeno no lo es.
        $this->actingAs($admin)
            ->put("/locations/{$location->id}", [
                'name' => $other->name,
                'code' => 'LOC-1111',
                'status' => 1,
            ])
            ->assertSessionHasErrors('code');
    }

    public function test_admin_can_delete_a_location_with_soft_delete(): void
    {
        $location = Location::factory()->create();
        $superAdmin = $this->createUserWithRole('super_admin');

        $response = $this->actingAs($superAdmin)
            ->delete("/locations/{$location->id}");

        $response
            ->assertRedirect('/locations')
            ->assertSessionHas('success', 'Ubicación eliminada correctamente.');

        $this->assertSoftDeleted($location);
    }

    public function test_admin_can_view_a_location(): void
    {
        $location = Location::factory()->create(['name' => 'Sala Visible']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get("/locations/{$location->id}")
            ->assertOk()
            ->assertSee('Sala Visible')
            ->assertSee($location->code);
    }

    public function test_show_returns_404_for_soft_deleted_location(): void
    {
        $location = Location::factory()->create();
        $location->delete();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get("/locations/{$location->id}")
            ->assertNotFound();
    }

    public function test_index_supports_search_filter(): void
    {
        Location::factory()->create(['name' => 'Sala de Lectura', 'code' => 'LOC-SAL']);
        Location::factory()->create(['name' => 'Depósito General', 'code' => 'LOC-DEP']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/locations?search=lectura')
            ->assertOk()
            ->assertSee('Sala de Lectura')
            ->assertDontSee('Depósito General');
    }

    public function test_index_paginates_fifteen_records_per_page(): void
    {
        Location::factory()->count(16)->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/locations')
            ->assertOk()
            ->assertViewHas('locations', function ($paginator) {
                return $paginator->perPage() === 15 && $paginator->total() === 16;
            });
    }

    public function test_index_validates_search(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/locations?search='.str_repeat('a', 256))
            ->assertSessionHasErrors('search');
    }
}
