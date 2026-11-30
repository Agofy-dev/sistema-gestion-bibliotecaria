<?php

declare(strict_types=1);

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
            'rol_id' => Role::byKey($roleKey)->id,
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
            ->post('/donors', [
                'tipo_donante' => Donor::TYPE_PERSONA_NATURAL,
                'nombre' => 'Donante Inválido',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('donantes', 0);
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
                'tipo_donante' => Donor::TYPE_PERSONA_JURIDICA,
                'nombre' => 'Fundación Biblioteca',
                'telefono' => '0412-555-0101',
                'correo' => 'contacto@fundacion.test',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/donors')
            ->assertSessionHas('success', 'Donante creado exitosamente.');

        $this->assertDatabaseHas('donantes', [
            'tipo_donante' => Donor::TYPE_PERSONA_JURIDICA,
            'nombre' => 'Fundación Biblioteca',
            'telefono' => '0412-555-0101',
            'correo' => 'contacto@fundacion.test',
        ]);
    }

    public function test_name_and_type_are_required_on_creation(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/donors', [])
            ->assertSessionHasErrors(['nombre', 'tipo_donante']);

        $this->assertDatabaseCount('donantes', 0);
    }

    public function test_donor_type_must_be_valid(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/donors', [
                'tipo_donante' => 'EMPRESA',
                'nombre' => 'Donante con tipo inválido',
            ])
            ->assertSessionHasErrors('tipo_donante');
    }

    public function test_email_must_be_valid_when_present(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/donors', [
                'tipo_donante' => Donor::TYPE_PERSONA_NATURAL,
                'nombre' => 'Donante con correo inválido',
                'correo' => 'no-es-un-correo',
            ])
            ->assertSessionHasErrors('correo');
    }

    public function test_admin_can_update_a_donor(): void
    {
        $donor = Donor::factory()->create([
            'tipo_donante' => Donor::TYPE_PERSONA_NATURAL,
            'telefono' => null,
            'correo' => null,
        ]);
        $admin = $this->createUserWithRole('admin');

        $response = $this->actingAs($admin)
            ->put("/donors/{$donor->id}", [
                'tipo_donante' => Donor::TYPE_PERSONA_JURIDICA,
                'nombre' => 'Donante Actualizado',
                'telefono' => '0424-111-2233',
                'correo' => 'nuevo@donante.test',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/donors')
            ->assertSessionHas('success', 'Donante actualizado correctamente.');

        $donor->refresh();

        $this->assertSame('Donante Actualizado', $donor->nombre);
        $this->assertSame(Donor::TYPE_PERSONA_JURIDICA, $donor->tipo_donante);
        $this->assertSame('0424-111-2233', $donor->telefono);
        $this->assertSame('nuevo@donante.test', $donor->correo);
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
        $donor = Donor::factory()->create([
            'nombre' => 'Donante Visible',
            'telefono' => '0416-000-1122',
            'correo' => 'visible@donante.test',
        ]);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get("/donors/{$donor->id}")
            ->assertOk()
            ->assertSee('Donante Visible')
            ->assertSee('0416-000-1122')
            ->assertSee('visible@donante.test');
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
        Donor::factory()->create([
            'nombre' => 'Fundación Lectura',
            'correo' => 'lectura@fundacion.test',
        ]);
        Donor::factory()->create(['nombre' => 'Editorial Horizonte']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/donors?search=fundación')
            ->assertOk()
            ->assertSee('Fundación Lectura')
            ->assertDontSee('Editorial Horizonte');
    }

    public function test_index_supports_donor_type_filter(): void
    {
        Donor::factory()->juridica()->create(['nombre' => 'Fundación Jurídica']);
        Donor::factory()->natural()->create(['nombre' => 'Donante Natural']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/donors?tipo_donante='.Donor::TYPE_PERSONA_JURIDICA)
            ->assertOk()
            ->assertSee('Fundación Jurídica')
            ->assertDontSee('Donante Natural');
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
