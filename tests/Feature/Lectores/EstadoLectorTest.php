<?php

declare(strict_types=1);

namespace Tests\Feature\Lectores;

use App\Models\Usuario;
use App\Models\Rol;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolPermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F8 · CU-07: estado de un lector visto por el personal.
 */
class EstadoLectorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolSeeder::class);
        $this->seed(PermisoSeeder::class);
        $this->seed(RolPermisoSeeder::class);
    }

    private function userWithRole(string $roleKey): Usuario
    {
        return Usuario::factory()->create([
            'rol_id' => Rol::porClave($roleKey)->id,
        ]);
    }

    public function test_a_reader_cannot_open_another_reader_status(): void
    {
        $reader = $this->userWithRole('lector');
        $other = $this->userWithRole('lector');

        $this->actingAs($reader)
            ->get('/lectores/'.$other->id.'/estado')
            ->assertForbidden();
    }

    public function test_staff_can_open_a_reader_status_from_the_reader_file(): void
    {
        $reader = $this->userWithRole('lector');

        foreach (['bibliotecario', 'director'] as $roleKey) {
            $staff = $this->userWithRole($roleKey);

            $this->actingAs($staff)
                ->get('/lectores/'.$reader->id.'/estado')
                ->assertOk()
                ->assertSee('Estado del lector')
                ->assertSee($reader->nombre_completo);
        }
    }
}
