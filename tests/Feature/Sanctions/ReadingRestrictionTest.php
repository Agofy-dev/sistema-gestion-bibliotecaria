<?php

declare(strict_types=1);

namespace Tests\Feature\Sanctions;

use App\Models\Ejemplar;
use App\Models\Incident;
use App\Models\Permiso;
use App\Models\Reading;
use App\Models\Rol;
use App\Models\Sanction;
use App\Models\SanctionRule;
use App\Models\Usuario;
use App\Services\SanctionService;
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

    private function applySanction(Usuario $reader, Usuario $director, string $permissionName): Sanction
    {
        $permission = Permiso::query()->where('codigo', $permissionName)->firstOrFail();
        $rule = SanctionRule::factory()->restricting($permission)->create();
        $incident = Incident::factory()->pendingIncident()->create([
            'lector_id' => $reader->id,
        ]);

        return app(SanctionService::class)->apply($incident, $rule, $director);
    }

    public function test_a_reader_with_an_active_restriction_cannot_start_a_reading(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');
        $ejemplar = Ejemplar::factory()->create();

        $this->applySanction($reader, $director, 'leer_en_sala');

        $this->actingAs($librarian)->post('/readings', [
            'lector_id' => $reader->id,
            'ejemplar_id' => $ejemplar->id,
        ])->assertSessionHasErrors('lector_id');

        $this->assertSame(0, Reading::count());
    }

    public function test_the_reading_is_allowed_after_the_sanction_is_lifted(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');
        $ejemplar = Ejemplar::factory()->create();

        $sanction = $this->applySanction($reader, $director, 'leer_en_sala');

        app(SanctionService::class)->close($sanction, $director, Sanction::STATUS_LEVANTADA);

        $this->actingAs($librarian)->post('/readings', [
            'lector_id' => $reader->id,
            'ejemplar_id' => $ejemplar->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Reading::count());
    }

    public function test_the_reading_is_allowed_after_the_sanction_expires(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');
        $ejemplar = Ejemplar::factory()->create();

        $sanction = $this->applySanction($reader, $director, 'leer_en_sala');
        $sanction->update([
            'medida_instantanea' => SanctionRule::MEASURE_SUSPENSION_TEMPORAL,
            'dias_duracion_instantanea' => 30,
            'vence_en' => now()->subDay(),
        ]);

        app(SanctionService::class)->expireOverdue();

        $this->actingAs($librarian)->post('/readings', [
            'lector_id' => $reader->id,
            'ejemplar_id' => $ejemplar->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Reading::count());
    }

    public function test_a_restriction_on_another_permission_does_not_block_reading(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');
        $ejemplar = Ejemplar::factory()->create();

        $this->applySanction($reader, $director, 'consultar_disponibilidad');

        $this->actingAs($librarian)->post('/readings', [
            'lector_id' => $reader->id,
            'ejemplar_id' => $ejemplar->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Reading::count());
    }

    public function test_the_reading_form_marks_the_restricted_reader_and_blocks_the_option(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');
        Ejemplar::factory()->create();

        $this->applySanction($reader, $director, 'leer_en_sala');

        $this->actingAs($librarian)->get('/readings/create')
            ->assertOk()
            ->assertSee('RESTRINGIDO por sanción')
            ->assertSee('disabled', false);
    }
}
