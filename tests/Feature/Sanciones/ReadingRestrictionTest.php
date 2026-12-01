<?php

declare(strict_types=1);

namespace Tests\Feature\Sanciones;

use App\Models\Ejemplar;
use App\Models\Incidencia;
use App\Models\Permiso;
use App\Models\Lectura;
use App\Models\Rol;
use App\Models\Sancion;
use App\Models\ReglaSancion;
use App\Models\Usuario;
use App\Services\ServicioSanciones;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolPermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F5-T8 · Una sanción VIGENTE bloquea la lectura en sala del Lector (RF-20).
 */
class ReadingRestrictionTest extends TestCase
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

    private function applySancion(Usuario $reader, Usuario $director, string $permissionName): Sancion
    {
        $permission = Permiso::query()->where('codigo', $permissionName)->firstOrFail();
        $rule = ReglaSancion::factory()->restringiendo($permission)->create();
        $incident = Incidencia::factory()->pendiente()->create([
            'lector_id' => $reader->id,
        ]);

        return app(ServicioSanciones::class)->aplicar($incident, $rule, $director);
    }

    public function test_a_reader_with_an_active_restriction_cannot_start_a_reading(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');
        $ejemplar = Ejemplar::factory()->create();

        $this->applySancion($reader, $director, 'leer_en_sala');

        $this->actingAs($librarian)->post('/lecturas', [
            'lector_id' => $reader->id,
            'ejemplar_id' => $ejemplar->id,
        ])->assertSessionHasErrors('lector_id');

        $this->assertSame(0, Lectura::count());
    }

    public function test_the_reading_is_allowed_after_the_sanction_is_lifted(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');
        $ejemplar = Ejemplar::factory()->create();

        $sanction = $this->applySancion($reader, $director, 'leer_en_sala');

        app(ServicioSanciones::class)->cerrar($sanction, $director, Sancion::ESTADO_LEVANTADA);

        $this->actingAs($librarian)->post('/lecturas', [
            'lector_id' => $reader->id,
            'ejemplar_id' => $ejemplar->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Lectura::count());
    }

    public function test_the_reading_is_allowed_after_the_sanction_expires(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');
        $ejemplar = Ejemplar::factory()->create();

        $sanction = $this->applySancion($reader, $director, 'leer_en_sala');
        $sanction->update([
            'medida_instantanea' => ReglaSancion::MEDIDA_SUSPENSION_TEMPORAL,
            'dias_duracion_instantanea' => 30,
            'vence_en' => now()->subDay(),
        ]);

        app(ServicioSanciones::class)->expirarVencidas();

        $this->actingAs($librarian)->post('/lecturas', [
            'lector_id' => $reader->id,
            'ejemplar_id' => $ejemplar->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Lectura::count());
    }

    public function test_a_restriction_on_another_permission_does_not_block_reading(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');
        $ejemplar = Ejemplar::factory()->create();

        $this->applySancion($reader, $director, 'consultar_disponibilidad');

        $this->actingAs($librarian)->post('/lecturas', [
            'lector_id' => $reader->id,
            'ejemplar_id' => $ejemplar->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Lectura::count());
    }

    public function test_the_reading_form_marks_the_restricted_reader_and_blocks_the_option(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');
        Ejemplar::factory()->create();

        $this->applySancion($reader, $director, 'leer_en_sala');

        $this->actingAs($librarian)->get('/lecturas/crear')
            ->assertOk()
            ->assertSee('RESTRINGIDO por sanción')
            ->assertSee('disabled', false);
    }
}
