<?php

namespace Tests\Feature;

use App\Models\BookCase;
use App\Models\Location;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookCaseControllerTest extends TestCase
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
        $this->get('/book-cases')->assertRedirect('/login');
    }

    public function test_lector_cannot_access_the_module(): void
    {
        $lector = $this->createUserWithRole('lector');

        $this->actingAs($lector)
            ->get('/book-cases')
            ->assertForbidden();

        $location = Location::factory()->create();

        $this->actingAs($lector)
            ->post('/book-cases', [
                'location_id' => $location->id,
                'name' => 'Estante Inválido',
                'code' => 'BC-9999',
                'type' => 'abierto',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('book_cases', 0);
    }

    public function test_admin_can_view_the_cases_index(): void
    {
        BookCase::factory()->count(3)->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/book-cases')
            ->assertOk()
            ->assertSee('Gestión de Estantes');
    }

    public function test_super_admin_can_create_a_case(): void
    {
        $location = Location::factory()->create();
        $superAdmin = $this->createUserWithRole('super_admin');

        $response = $this->actingAs($superAdmin)
            ->post('/book-cases', [
                'location_id' => $location->id,
                'name' => 'Estante A',
                'code' => 'BC-0001',
                'type' => 'abierto',
                'status' => 1,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/book-cases')
            ->assertSessionHas('success', 'Estante creado exitosamente.');

        $this->assertDatabaseHas('book_cases', [
            'location_id' => $location->id,
            'name' => 'Estante A',
            'code' => 'BC-0001',
            'type' => 'abierto',
            'status' => true,
        ]);
    }

    public function test_location_id_and_fields_are_required_on_creation(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/book-cases', [])
            ->assertSessionHasErrors(['location_id', 'name', 'code', 'type']);

        $this->assertDatabaseCount('book_cases', 0);
    }

    public function test_location_must_be_active(): void
    {
        $deleted = Location::factory()->create();
        $deleted->delete();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/book-cases', [
                'location_id' => $deleted->id,
                'name' => 'Estante Huérfano',
                'code' => 'BC-0002',
                'type' => 'abierto',
            ])
            ->assertSessionHasErrors('location_id');

        $this->actingAs($admin)
            ->post('/book-cases', [
                'location_id' => 999999,
                'name' => 'Estante Inexistente',
                'code' => 'BC-0003',
                'type' => 'abierto',
            ])
            ->assertSessionHasErrors('location_id');
    }

    public function test_code_is_unique_per_location(): void
    {
        $locationA = Location::factory()->create();
        $locationB = Location::factory()->create();
        BookCase::factory()->create(['location_id' => $locationA->id, 'code' => 'BC-0001']);
        $admin = $this->createUserWithRole('admin');

        // Mismo código en la misma ubicación falla...
        $this->actingAs($admin)
            ->post('/book-cases', [
                'location_id' => $locationA->id,
                'name' => 'Estante Duplicado',
                'code' => 'BC-0001',
                'type' => 'abierto',
            ])
            ->assertSessionHasErrors('code');

        // ...pero en otra ubicación es válido.
        $this->actingAs($admin)
            ->post('/book-cases', [
                'location_id' => $locationB->id,
                'name' => 'Estante Homónimo',
                'code' => 'BC-0001',
                'type' => 'abierto',
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_code_can_be_reused_after_soft_delete(): void
    {
        $location = Location::factory()->create();
        BookCase::factory()->create(['location_id' => $location->id, 'code' => 'BC-0009'])->delete();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/book-cases', [
                'location_id' => $location->id,
                'name' => 'Estante Reutilizado',
                'code' => 'BC-0009',
                'type' => 'abierto',
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_admin_can_update_a_case(): void
    {
        $case = BookCase::factory()->create();
        $admin = $this->createUserWithRole('admin');

        $response = $this->actingAs($admin)
            ->put("/book-cases/{$case->id}", [
                'location_id' => $case->location_id,
                'name' => 'Estante Actualizado',
                'code' => $case->code,
                'type' => $case->type,
                'status' => 0,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/book-cases')
            ->assertSessionHas('success', 'Estante actualizado correctamente.');

        $this->assertSame('Estante Actualizado', $case->refresh()->name);
        $this->assertFalse($case->refresh()->status);
    }

    public function test_update_validates_code_within_location(): void
    {
        $location = Location::factory()->create();
        $other = BookCase::factory()->create(['location_id' => $location->id, 'code' => 'BC-1111']);
        $case = BookCase::factory()->create(['location_id' => $location->id, 'code' => 'BC-2222']);
        $admin = $this->createUserWithRole('admin');

        // Mantener su propio código es válido...
        $this->actingAs($admin)
            ->put("/book-cases/{$case->id}", [
                'location_id' => $location->id,
                'name' => $case->name,
                'code' => 'BC-2222',
                'type' => $case->type,
                'status' => 1,
            ])
            ->assertSessionHasNoErrors();

        // ...pero apropiarse del código ajeno en la misma ubicación no lo es.
        $this->actingAs($admin)
            ->put("/book-cases/{$case->id}", [
                'location_id' => $location->id,
                'name' => $other->name,
                'code' => 'BC-1111',
                'type' => $case->type,
                'status' => 1,
            ])
            ->assertSessionHasErrors('code');
    }

    public function test_admin_can_delete_a_case_with_soft_delete(): void
    {
        $case = BookCase::factory()->create();
        $superAdmin = $this->createUserWithRole('super_admin');

        $response = $this->actingAs($superAdmin)
            ->delete("/book-cases/{$case->id}");

        $response
            ->assertRedirect('/book-cases')
            ->assertSessionHas('success', 'Estante eliminado correctamente.');

        $this->assertSoftDeleted($case);
    }

    public function test_admin_can_view_a_case_with_trashed_location(): void
    {
        $location = Location::factory()->create(['name' => 'Sede Borrada']);
        $case = BookCase::factory()->create(['location_id' => $location->id, 'name' => 'Estante Visible']);
        $location->delete();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get("/book-cases/{$case->id}")
            ->assertOk()
            ->assertSee('Estante Visible')
            ->assertSee('Sede Borrada');
    }

    public function test_show_returns_404_for_soft_deleted_case(): void
    {
        $case = BookCase::factory()->create();
        $case->delete();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get("/book-cases/{$case->id}")
            ->assertNotFound();
    }

    public function test_index_supports_search_filter(): void
    {
        BookCase::factory()->create(['name' => 'Estante Norte', 'code' => 'BC-NOR', 'type' => 'abierto']);
        BookCase::factory()->create(['name' => 'Estante Sur', 'code' => 'BC-SUR', 'type' => 'cerrado']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/book-cases?search=norte')
            ->assertOk()
            ->assertSee('Estante Norte')
            ->assertDontSee('Estante Sur');
    }

    public function test_index_paginates_fifteen_records_per_page(): void
    {
        BookCase::factory()->count(16)->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/book-cases')
            ->assertOk()
            ->assertViewHas('cases', function ($paginator) {
                return $paginator->perPage() === 15 && $paginator->total() === 16;
            });
    }

    public function test_index_validates_search(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/book-cases?search='.str_repeat('a', 256))
            ->assertSessionHasErrors('search');
    }
}
