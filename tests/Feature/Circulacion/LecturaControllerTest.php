<?php

declare(strict_types=1);

namespace Tests\Feature\Circulacion;

use App\Models\Ejemplar;
use App\Models\Inspeccion;
use App\Models\Lectura;
use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolPermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LecturaControllerTest extends TestCase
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

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/lecturas')->assertRedirect('/login');
        $this->post('/lecturas', [])->assertRedirect('/login');
    }

    public function test_a_lector_cannot_access_the_reading_management(): void
    {
        $lector = $this->userWithRole('lector');
        $reader = $this->userWithRole('lector');
        $ejemplar = Ejemplar::factory()->create();

        $this->actingAs($lector)->get('/lecturas')->assertForbidden();
        $this->actingAs($lector)->get('/lecturas/crear')->assertForbidden();
        $this->actingAs($lector)->post('/lecturas', [
            'lector_id' => $reader->id,
            'ejemplar_id' => $ejemplar->id,
        ])->assertForbidden();

        $this->assertSame(0, Lectura::count());
    }

    public function test_a_bibliotecario_registers_a_reading(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reader = $this->userWithRole('lector');
        $ejemplar = Ejemplar::factory()->create();

        $response = $this->actingAs($librarian)->post('/lecturas', [
            'lector_id' => $reader->id,
            'ejemplar_id' => $ejemplar->id,
        ]);

        $reading = Lectura::firstOrFail();

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('lecturas.mostrar', $reading));

        $this->assertSame($reader->id, $reading->lector_id);
        $this->assertSame($ejemplar->id, $reading->ejemplar_id);
        $this->assertSame($librarian->id, $reading->registrado_por_id);
        $this->assertTrue($reading->estaActiva());
    }

    public function test_a_fourth_active_reading_of_the_same_reader_returns_422(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reader = $this->userWithRole('lector');

        foreach ([1, 2, 3] as $sequence) {
            $this->actingAs($librarian)->post('/lecturas', [
                'lector_id' => $reader->id,
                'ejemplar_id' => Ejemplar::factory()->create()->id,
            ])->assertRedirect();
        }

        $this->actingAs($librarian)->post('/lecturas', [
            'lector_id' => $reader->id,
            'ejemplar_id' => Ejemplar::factory()->create()->id,
        ])->assertSessionHasErrors([
            'lector_id' => 'Estimado lector, ha alcanzado el máximo de 3 lecturas activas. Para solicitar otro libro, debe devolver al menos uno.',
        ]);

        $this->assertSame(3, Lectura::count());
    }

    public function test_a_second_active_reading_of_the_same_copy_returns_422(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $ejemplar = Ejemplar::factory()->create();

        $this->actingAs($librarian)->post('/lecturas', [
            'lector_id' => $this->userWithRole('lector')->id,
            'ejemplar_id' => $ejemplar->id,
        ])->assertRedirect();

        $this->actingAs($librarian)->post('/lecturas', [
            'lector_id' => $this->userWithRole('lector')->id,
            'ejemplar_id' => $ejemplar->id,
        ])->assertSessionHasErrors('ejemplar_id');

        $this->assertSame(1, Lectura::count());
    }

    public function test_a_bibliotecario_cannot_register_a_restricted_copy(): void
    {
        $librarian = $this->userWithRole('bibliotecario');

        $this->actingAs($librarian)->post('/lecturas', [
            'lector_id' => $this->userWithRole('lector')->id,
            'ejemplar_id' => Ejemplar::factory()->restringido()->create()->id,
        ])->assertForbidden();

        $this->assertSame(0, Lectura::count());
    }

    public function test_the_director_can_register_a_restricted_copy(): void
    {
        $director = $this->userWithRole('director');

        $response = $this->actingAs($director)->post('/lecturas', [
            'lector_id' => $this->userWithRole('lector')->id,
            'ejemplar_id' => Ejemplar::factory()->restringido()->create()->id,
        ]);

        $response->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(1, Lectura::count());
    }

    public function test_a_reading_is_finalized_with_its_inspection(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reading = Lectura::factory()->create();

        $response = $this->actingAs($librarian)->patch("/lecturas/{$reading->id}/finalizar", [
            'resultado' => Inspeccion::RESULTADO_CON_DANOS,
            'observaciones' => 'Cubierta deteriorada.',
        ]);

        $response->assertSessionHasNoErrors()->assertRedirect(route('lecturas.mostrar', $reading));

        $reading->refresh();

        $this->assertFalse($reading->estaActiva());
        $this->assertSame(1, $reading->inspecciones()->count());
        $this->assertSame(Inspeccion::RESULTADO_CON_DANOS, $reading->inspecciones()->first()->resultado);
    }

    public function test_finalizing_requires_an_inspection_result(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reading = Lectura::factory()->create();

        $this->actingAs($librarian)
            ->patch("/lecturas/{$reading->id}/finalizar", [])
            ->assertSessionHasErrors('resultado');

        $this->assertTrue($reading->refresh()->estaActiva());
    }

    public function test_a_lector_cannot_finalize_a_reading(): void
    {
        $lector = $this->userWithRole('lector');
        $reading = Lectura::factory()->create();

        $this->actingAs($lector)
            ->patch("/lecturas/{$reading->id}/finalizar", ['resultado' => Inspeccion::RESULTADO_BUENAS_CONDICIONES])
            ->assertForbidden();

        $this->assertTrue($reading->refresh()->estaActiva());
    }

    public function test_a_bibliotecario_cannot_finalize_a_restricted_copy(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reading = Lectura::factory()
            ->paraEjemplar(Ejemplar::factory()->restringido()->create())
            ->create();

        $this->actingAs($librarian)
            ->patch("/lecturas/{$reading->id}/finalizar", ['resultado' => Inspeccion::RESULTADO_BUENAS_CONDICIONES])
            ->assertForbidden();

        $this->assertTrue($reading->refresh()->estaActiva());
    }

    public function test_an_inspection_correction_is_registered(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reading = Lectura::factory()->finalizada()->create();
        $original = Inspeccion::factory()->conDanios()->create(['lectura_id' => $reading->id]);

        $response = $this->actingAs($librarian)->patch("/inspecciones/{$original->id}/corregir", [
            'resultado' => Inspeccion::RESULTADO_BUENAS_CONDICIONES,
            'observaciones' => 'El daño era superficial.',
        ]);

        $response->assertSessionHasNoErrors()->assertRedirect(route('lecturas.mostrar', $reading));

        $this->assertDatabaseHas('inspecciones', [
            'lectura_id' => $reading->id,
            'corrige_inspeccion_id' => $original->id,
            'resultado' => Inspeccion::RESULTADO_BUENAS_CONDICIONES,
        ]);
    }

    public function test_an_inspection_cannot_be_corrected_twice(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reading = Lectura::factory()->finalizada()->create();
        $original = Inspeccion::factory()->conDanios()->create(['lectura_id' => $reading->id]);

        $this->actingAs($librarian)
            ->patch("/inspecciones/{$original->id}/corregir", ['resultado' => Inspeccion::RESULTADO_BUENAS_CONDICIONES])
            ->assertRedirect();

        $this->actingAs($librarian)
            ->patch("/inspecciones/{$original->id}/corregir", ['resultado' => Inspeccion::RESULTADO_BUENAS_CONDICIONES])
            ->assertSessionHasErrors('resultado');

        $this->assertSame(2, Inspeccion::count());
    }

    public function test_a_lector_cannot_correct_an_inspection(): void
    {
        $lector = $this->userWithRole('lector');
        $reading = Lectura::factory()->finalizada()->create();
        $original = Inspeccion::factory()->create(['lectura_id' => $reading->id]);

        $this->actingAs($lector)
            ->patch("/inspecciones/{$original->id}/corregir", ['resultado' => Inspeccion::RESULTADO_CON_DANOS])
            ->assertForbidden();

        $this->assertSame(1, Inspeccion::count());
    }
}
