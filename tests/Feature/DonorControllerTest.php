<?php

namespace Tests\Feature;

use App\Models\Donor;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonorControllerTest extends TestCase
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
        $this->get('/donors')->assertRedirect('/login');
    }

    public function test_lector_cannot_access_the_module(): void
    {
        $lector = $this->createUserWithRole('lector');

        $this->actingAs($lector)
            ->get('/donors')
            ->assertForbidden();

        $this->actingAs($lector)
            ->post('/donors', ['name' => 'Donante Inválido'])
            ->assertForbidden();

        $this->assertDatabaseCount('donors', 0);
    }

    public function test_admin_can_view_the_donors_index(): void
    {
        Donor::factory()->count(3)->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/donors')
            ->assertOk()
            ->assertSee('Gestión de Donantes');
    }

    public function test_super_admin_can_create_a_donor(): void
    {
        $superAdmin = $this->createUserWithRole('super_admin');

        $response = $this->actingAs($superAdmin)
            ->post('/donors', [
                'name' => 'Fundación Biblioteca',
                'status' => 1,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/donors')
            ->assertSessionHas('success', 'Donante creado exitosamente.');

        $this->assertDatabaseHas('donors', [
            'name' => 'Fundación Biblioteca',
            'status' => true,
        ]);
    }

    public function test_name_is_required_on_creation(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/donors', [])
            ->assertSessionHasErrors(['name']);

        $this->assertDatabaseCount('donors', 0);
    }

    public function test_admin_can_update_a_donor(): void
    {
        $donor = Donor::factory()->create();
        $admin = $this->createUserWithRole('admin');

        $response = $this->actingAs($admin)
            ->put("/donors/{$donor->id}", [
                'name' => 'Donante Actualizado',
                'status' => 0,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/donors')
            ->assertSessionHas('success', 'Donante actualizado correctamente.');

        $this->assertSame('Donante Actualizado', $donor->refresh()->name);
        $this->assertFalse($donor->refresh()->status);
    }

    public function test_admin_can_delete_a_donor_with_soft_delete(): void
    {
        $donor = Donor::factory()->create();
        $superAdmin = $this->createUserWithRole('super_admin');

        $response = $this->actingAs($superAdmin)
            ->delete("/donors/{$donor->id}");

        $response
            ->assertRedirect('/donors')
            ->assertSessionHas('success', 'Donante eliminado correctamente.');

        $this->assertSoftDeleted($donor);
    }

    public function test_admin_can_view_a_donor(): void
    {
        $donor = Donor::factory()->create(['name' => 'Donante Visible']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get("/donors/{$donor->id}")
            ->assertOk()
            ->assertSee('Donante Visible');
    }

    public function test_show_returns_404_for_soft_deleted_donor(): void
    {
        $donor = Donor::factory()->create();
        $donor->delete();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get("/donors/{$donor->id}")
            ->assertNotFound();
    }

    public function test_index_supports_search_filter(): void
    {
        Donor::factory()->create(['name' => 'Fundación Lectura']);
        Donor::factory()->create(['name' => 'Editorial Horizonte']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/donors?search=fundación')
            ->assertOk()
            ->assertSee('Fundación Lectura')
            ->assertDontSee('Editorial Horizonte');
    }

    public function test_index_paginates_fifteen_records_per_page(): void
    {
        Donor::factory()->count(16)->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/donors')
            ->assertOk()
            ->assertViewHas('donors', function ($paginator) {
                return $paginator->perPage() === 15 && $paginator->total() === 16;
            });
    }

    public function test_index_validates_search(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/donors?search='.str_repeat('a', 256))
            ->assertSessionHasErrors('search');
    }
}
