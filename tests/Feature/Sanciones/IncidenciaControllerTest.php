<?php

declare(strict_types=1);

namespace Tests\Feature\Sanciones;

use App\Models\Ejemplar;
use App\Models\Incidencia;
use App\Models\Lectura;
use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolPermisoSeeder;
use Database\Seeders\RolSeeder;
use Database\Seeders\ReglaSancionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F5-T5 · Incidencias: Director y Bibliotecario registran; el lector no
 * accede (RN-10, RN-11).
 */
class IncidenciaControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolSeeder::class);
        $this->seed(PermisoSeeder::class);
        $this->seed(RolPermisoSeeder::class);
        $this->seed(ReglaSancionSeeder::class);
    }

    private function userWithRole(string $roleKey): Usuario
    {
        return Usuario::factory()->create([
            'rol_id' => Rol::porClave($roleKey)->id,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Usuario $reader, array $overrides = []): array
    {
        return array_merge([
            'lector_id' => $reader->id,
            'ocurrida_en' => now()->format('Y-m-d H:i:s'),
            'descripcion' => 'El lector rayó la mesa de lectura.',
            'observaciones' => null,
        ], $overrides);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/incidencias')->assertRedirect('/login');
        $this->post('/incidencias', [])->assertRedirect('/login');
    }

    public function test_el_lector_no_accede_a_incidencias(): void
    {
        $lector = $this->userWithRole('lector');

        $this->actingAs($lector)->get('/incidencias')->assertForbidden();
        $this->actingAs($lector)->get('/incidencias/crear')->assertForbidden();
        $this->actingAs($lector)->post('/incidencias', $this->payload($lector))->assertForbidden();

        $this->assertSame(0, Incidencia::count());
    }

    public function test_el_bibliotecario_registra_incidencias(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reader = $this->userWithRole('lector');

        $this->actingAs($librarian)->get('/incidencias')
            ->assertOk()
            ->assertSee('Incidencias');

        $this->actingAs($librarian)->get('/incidencias/crear')
            ->assertOk()
            ->assertSee('Registrar incidencia');

        $this->actingAs($librarian)
            ->post('/incidencias', $this->payload($reader))
            ->assertSessionHasNoErrors();

        $incident = Incidencia::firstOrFail();

        $this->assertSame($reader->id, $incident->lector_id);
        $this->assertSame($librarian->id, $incident->registrado_por_id);
    }

    public function test_el_formulario_filtra_lectores_por_busqueda(): void
    {
        $director = $this->userWithRole('director');
        $buscado = Usuario::factory()->create([
            'rol_id' => Rol::porClave('lector')->id,
            'primer_nombre' => 'Zuleima',
            'primer_apellido' => 'Marcano',
        ]);
        Usuario::factory()->create([
            'rol_id' => Rol::porClave('lector')->id,
            'primer_nombre' => 'Ana',
            'primer_apellido' => 'Rojas',
        ]);

        $this->actingAs($director)
            ->get('/incidencias/crear?busqueda_lector=zuleima')
            ->assertOk()
            ->assertSee('Zuleima')
            ->assertDontSee('Rojas')
            ->assertViewHas(
                'lectores',
                fn ($lectores): bool => $lectores->pluck('id')->all() === [$buscado->id]
            );
    }

    public function test_el_formulario_filtra_ejemplares_por_busqueda(): void
    {
        $director = $this->userWithRole('director');
        $buscado = Ejemplar::factory()->create(['cota' => 'BC-BUSCADO-1']);
        Ejemplar::factory()->create(['cota' => 'BC-OTRO-2']);

        $this->actingAs($director)
            ->get('/incidencias/crear?busqueda_ejemplar=bc-buscado')
            ->assertOk()
            ->assertViewHas(
                'ejemplares',
                fn ($ejemplares): bool => $ejemplares->pluck('id')->all() === [$buscado->id]
            );
    }

    public function test_the_director_registers_an_incident_and_it_starts_pending(): void
    {
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');

        $response = $this->actingAs($director)->post('/incidencias', $this->payload($reader));

        $incident = Incidencia::firstOrFail();

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('incidencias.mostrar', $incident));

        $this->assertSame(Incidencia::ESTADO_PENDIENTE, $incident->estado);
        $this->assertSame($reader->id, $incident->lector_id);
        $this->assertSame($director->id, $incident->registrado_por_id);
        $this->assertNull($incident->sancion);
        $this->assertSame(
            1,
            \DB::table('activity_log')
                ->where('subject_type', Incidencia::class)
                ->where('subject_id', $incident->id)
                ->where('description', 'like', 'Incidencia registrada%')
                ->count()
        );
    }

    public function test_the_director_sees_the_index_create_and_show_views(): void
    {
        $director = $this->userWithRole('director');
        $incident = Incidencia::factory()->create([
            'registrado_por_id' => $director->id,
        ]);

        $this->actingAs($director)->get('/incidencias')
            ->assertOk()
            ->assertSee('Incidencias');

        $this->actingAs($director)->get('/incidencias/crear')
            ->assertOk()
            ->assertSee('Registrar incidencia');

        $this->actingAs($director)->get(route('incidencias.mostrar', $incident))
            ->assertOk()
            ->assertSee('Detalle de la incidencia');
    }

    public function test_una_incidencia_pendiente_puede_editarse_y_conserva_el_registro(): void
    {
        $bibliotecario = $this->userWithRole('bibliotecario');
        $lector = $this->userWithRole('lector');
        $incidencia = Incidencia::factory()->pendiente()->create([
            'registrado_por_id' => $bibliotecario->id,
            'descripcion' => 'Descripción original del hecho.',
        ]);

        $this->actingAs($bibliotecario)
            ->get(route('incidencias.editar', $incidencia))
            ->assertOk()
            ->assertSee('Editar incidencia')
            ->assertSee('Descripción original del hecho.');

        $this->actingAs($bibliotecario)
            ->put(route('incidencias.actualizar', $incidencia), [
                'lector_id' => $lector->id,
                'ocurrida_en' => now()->subDay()->format('Y-m-d\TH:i'),
                'descripcion' => 'Descripción corregida del hecho.',
                'observaciones' => 'Observación nueva.',
            ])
            ->assertRedirect(route('incidencias.mostrar', $incidencia))
            ->assertSessionHas('success');

        $fresh = $incidencia->fresh();

        $this->assertSame($lector->id, $fresh->lector_id);
        $this->assertSame('Descripción corregida del hecho.', $fresh->descripcion);
        $this->assertSame('Observación nueva.', $fresh->observaciones);
        $this->assertSame(Incidencia::ESTADO_PENDIENTE, $fresh->estado);
    }

    public function test_una_incidencia_sancionada_no_puede_editarse(): void
    {
        $bibliotecario = $this->userWithRole('bibliotecario');
        $incidencia = Incidencia::factory()->sancionada()->create([
            'registrado_por_id' => $bibliotecario->id,
        ]);

        $this->actingAs($bibliotecario)
            ->get(route('incidencias.editar', $incidencia))
            ->assertRedirect(route('incidencias.mostrar', $incidencia))
            ->assertSessionHas('error');

        $this->actingAs($bibliotecario)
            ->put(route('incidencias.actualizar', $incidencia), [
                'lector_id' => $incidencia->lector_id,
                'ocurrida_en' => now()->subDay()->format('Y-m-d\TH:i'),
                'descripcion' => 'Intento de reescritura del historial.',
            ])
            ->assertRedirect(route('incidencias.mostrar', $incidencia))
            ->assertSessionHas('error');

        $this->assertNotSame('Intento de reescritura del historial.', $incidencia->fresh()->descripcion);
    }

    public function test_una_incidencia_cerrada_sin_sancion_no_puede_editarse(): void
    {
        $bibliotecario = $this->userWithRole('bibliotecario');
        $incidencia = Incidencia::factory()->create([
            'registrado_por_id' => $bibliotecario->id,
            'estado' => Incidencia::ESTADO_SIN_SANCION,
        ]);

        $this->actingAs($bibliotecario)
            ->get(route('incidencias.editar', $incidencia))
            ->assertRedirect(route('incidencias.mostrar', $incidencia));
    }

    public function test_closing_without_sanction_marks_the_incident_and_creates_nothing(): void
    {
        $director = $this->userWithRole('director');
        $incident = Incidencia::factory()->pendiente()->create([
            'registrado_por_id' => $director->id,
        ]);

        $this->actingAs($director)
            ->patch(route('incidencias.descartar', $incident))
            ->assertRedirect(route('incidencias.mostrar', $incident))
            ->assertSessionHas('success');

        $this->assertSame(Incidencia::ESTADO_SIN_SANCION, $incident->fresh()->estado);
        $this->assertSame(0, \DB::table('sanciones')->count());
    }

    public function test_a_sanctioned_incident_cannot_be_dismissed(): void
    {
        $director = $this->userWithRole('director');
        $incident = Incidencia::factory()->sancionada()->create();

        $this->actingAs($director)
            ->patch(route('incidencias.descartar', $incident))
            ->assertRedirect(route('incidencias.mostrar', $incident))
            ->assertSessionHas('error');

        $this->assertSame(Incidencia::ESTADO_SANCIONADA, $incident->fresh()->estado);
    }

    public function test_an_incoherent_reading_and_copy_pair_is_rejected(): void
    {
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');
        $ejemplar = Ejemplar::factory()->create();
        $otherCopy = Ejemplar::factory()->create();

        $reading = Lectura::factory()->create([
            'lector_id' => $reader->id,
            'ejemplar_id' => $ejemplar->id,
            'registrado_por_id' => $director->id,
        ]);

        $this->actingAs($director)->post('/incidencias', $this->payload($reader, [
            'lectura_id' => $reading->id,
            'ejemplar_id' => $otherCopy->id,
        ]))->assertSessionHasErrors('ejemplar_id');

        $this->assertSame(0, Incidencia::count());
    }

    public function test_a_reading_from_another_reader_is_rejected(): void
    {
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');
        $otherReader = $this->userWithRole('lector');
        $ejemplar = Ejemplar::factory()->create();

        $reading = Lectura::factory()->create([
            'lector_id' => $otherReader->id,
            'ejemplar_id' => $ejemplar->id,
            'registrado_por_id' => $director->id,
        ]);

        $this->actingAs($director)->post('/incidencias', $this->payload($reader, [
            'lectura_id' => $reading->id,
            'ejemplar_id' => $ejemplar->id,
        ]))->assertSessionHasErrors('lectura_id');

        $this->assertSame(0, Incidencia::count());
    }

    public function test_the_reader_must_have_the_lector_role(): void
    {
        $director = $this->userWithRole('director');
        $librarian = $this->userWithRole('bibliotecario');

        $this->actingAs($director)
            ->post('/incidencias', $this->payload($librarian))
            ->assertSessionHasErrors('lector_id');

        $this->assertSame(0, Incidencia::count());
    }

    public function test_the_occurrence_cannot_be_in_the_future(): void
    {
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');

        $this->actingAs($director)
            ->post('/incidencias', $this->payload($reader, [
                'ocurrida_en' => now()->addDay()->format('Y-m-d H:i:s'),
            ]))
            ->assertSessionHasErrors('ocurrida_en');

        $this->assertSame(0, Incidencia::count());
    }

    public function test_an_incident_without_reading_or_copy_is_accepted(): void
    {
        $director = $this->userWithRole('director');
        $reader = $this->userWithRole('lector');

        $this->actingAs($director)
            ->post('/incidencias', $this->payload($reader))
            ->assertSessionHasNoErrors();

        $incident = Incidencia::firstOrFail();
        $this->assertNull($incident->lectura_id);
        $this->assertNull($incident->ejemplar_id);
    }
}
