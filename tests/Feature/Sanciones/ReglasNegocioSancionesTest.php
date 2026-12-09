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
use Database\Seeders\ReglaSancionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * F5-T10 · RN-10 (lector no registra; Director y Bibliotecario sí, y solo el
 * Director administra reglas) y RN-11 (incidencia y sanción son registros
 * separados).
 *
 * Pruebas de aceptación de la fase a través de HTTP y del servicio, con el
 * catálogo sembrado.
 */
class ReglasNegocioSancionesTest extends TestCase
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
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function incidentPayload(Usuario $reader, array $overrides = []): array
    {
        return array_merge([
            'lector_id' => $reader->id,
            'ocurrida_en' => now()->format('Y-m-d H:i:s'),
            'descripcion' => 'El lector dañó una mesa de la sala.',
            'observaciones' => null,
        ], $overrides);
    }

    public function test_rn_10_el_lector_no_registra_incidencias_ni_sanciones(): void
    {
        $reader = $this->userWithRole('lector');
        $rule = ReglaSancion::query()->where('tipo_medida', ReglaSancion::MEDIDA_AMONESTACION)->firstOrFail();
        $existing = Incidencia::factory()->create();

        $this->actingAs($reader)->post('/incidencias', $this->incidentPayload($reader))->assertForbidden();
        $this->actingAs($reader)->post('/sanciones', [
            'incidencia_id' => $existing->id,
            'regla_sancion_id' => $rule->id,
        ])->assertForbidden();

        $this->assertSame(1, Incidencia::count());
        $this->assertSame(0, Sancion::count());

        $director = $this->userWithRole('director');

        $this->actingAs($director)->post('/incidencias', $this->incidentPayload($reader))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Incidencia::count());
    }

    public function test_rn_10_el_bibliotecario_registra_incidencias_y_sanciones(): void
    {
        $reader = $this->userWithRole('lector');
        $librarian = $this->userWithRole('bibliotecario');
        $rule = ReglaSancion::query()->where('tipo_medida', ReglaSancion::MEDIDA_AMONESTACION)->firstOrFail();

        $this->actingAs($librarian)
            ->post('/incidencias', $this->incidentPayload($reader))
            ->assertSessionHasNoErrors();

        $incident = Incidencia::query()->latest('id')->firstOrFail();

        $this->actingAs($librarian)->post('/sanciones', [
            'incidencia_id' => $incident->id,
            'regla_sancion_id' => $rule->id,
        ])->assertSessionHasNoErrors();

        $sanction = Sancion::firstOrFail();

        $this->assertSame($incident->id, $sanction->incidencia_id);
        $this->assertSame($librarian->id, $sanction->decidido_por_id);
    }

    public function test_rn_11_an_incident_can_be_closed_without_any_sanction(): void
    {
        $director = $this->userWithRole('director');
        $incident = Incidencia::factory()->pendiente()->create();

        $this->actingAs($director)
            ->patch(route('incidencias.descartar', $incident))
            ->assertSessionHas('success');

        $this->assertSame(Incidencia::ESTADO_SIN_SANCION, $incident->fresh()->estado);
        $this->assertSame(0, Sancion::count());
        $this->assertDatabaseHas('incidencias', ['id' => $incident->id]);
    }

    public function test_la_sancion_conserva_instantaneas_y_permisos_tras_cambiar_la_regla(): void
    {
        $director = $this->userWithRole('director');
        $permission = Permiso::query()->where('codigo', 'leer_en_sala')->firstOrFail();

        $rule = ReglaSancion::factory()->restringiendo($permission)->create([
            'conducta' => 'Conducta original',
            'gravedad' => ReglaSancion::GRAVEDAD_MEDIA,
        ]);
        $incident = Incidencia::factory()->pendiente()->create();

        $this->actingAs($director)->post('/sanciones', [
            'incidencia_id' => $incident->id,
            'regla_sancion_id' => $rule->id,
        ])->assertSessionHasNoErrors();

        $sanction = Sancion::firstOrFail();

        // La regla cambia después: conducta, gravedad y permisos.
        $this->actingAs($director)->put(route('reglas-sancion.actualizar', $rule), [
            'conducta' => 'Conducta cambiada',
            'gravedad' => ReglaSancion::GRAVEDAD_ALTA,
            'tipo_medida' => ReglaSancion::MEDIDA_AMONESTACION,
            'dias_duracion' => null,
            'permisos' => [],
            'activa' => 1,
        ])->assertSessionHasNoErrors();

        $sanction->refresh()->load('permisos');

        $this->assertSame('Conducta original', $sanction->conducta_instantanea);
        $this->assertSame(ReglaSancion::GRAVEDAD_MEDIA, $sanction->gravedad_instantanea);
        $this->assertSame(['leer_en_sala'], $sanction->permisos->pluck('codigo')->all());
        $this->assertSame(0, $rule->fresh()->permisos()->count());
    }

    public function test_only_one_sanction_can_be_applied_per_incident(): void
    {
        $director = $this->userWithRole('director');
        $incident = Incidencia::factory()->pendiente()->create();
        $rule = ReglaSancion::query()->where('activa', true)->firstOrFail();

        $this->actingAs($director)->post('/sanciones', [
            'incidencia_id' => $incident->id,
            'regla_sancion_id' => $rule->id,
        ])->assertSessionHasNoErrors();

        $this->actingAs($director)->post('/sanciones', [
            'incidencia_id' => $incident->id,
            'regla_sancion_id' => $rule->id,
        ])->assertSessionHasErrors('incidencia_id');

        $this->assertSame(1, Sancion::count());
        $this->assertSame(Incidencia::ESTADO_SANCIONADA, $incident->fresh()->estado);
    }

    public function test_a_lifted_sanction_seals_the_closure_and_releases_the_reader(): void
    {
        $director = $this->userWithRole('director');
        $librarian = $this->userWithRole('bibliotecario');
        $reader = $this->userWithRole('lector');
        $ejemplar = Ejemplar::factory()->create();

        $permission = Permiso::query()->where('codigo', 'leer_en_sala')->firstOrFail();
        $rule = ReglaSancion::factory()->restringiendo($permission)->create();
        $incident = Incidencia::factory()->pendiente()->create(['lector_id' => $reader->id]);

        $this->actingAs($director)->post('/sanciones', [
            'incidencia_id' => $incident->id,
            'regla_sancion_id' => $rule->id,
        ])->assertSessionHasNoErrors();

        $sanction = Sancion::firstOrFail();

        // Restringido: no puede iniciar lectura.
        $this->actingAs($librarian)->post('/lecturas', [
            'lector_id' => $reader->id,
            'ejemplar_id' => $ejemplar->id,
        ])->assertSessionHasErrors('lector_id');
        $this->assertSame(0, Lectura::count());

        $this->actingAs($director)->patch(route('sanciones.cerrar', $sanction), [
            'resultado' => Sancion::ESTADO_LEVANTADA,
        ])->assertSessionHasNoErrors();

        $sanction->refresh();
        $this->assertSame(Sancion::ESTADO_LEVANTADA, $sanction->estado);
        $this->assertNotNull($sanction->cerrada_en);
        $this->assertSame($director->id, $sanction->cerrado_por_id);

        // Liberado: la lectura vuelve a ser posible.
        $this->actingAs($librarian)->post('/lecturas', [
            'lector_id' => $reader->id,
            'ejemplar_id' => $ejemplar->id,
        ])->assertSessionHasNoErrors();
        $this->assertSame(1, Lectura::count());
    }

    public function test_an_expired_suspension_becomes_completed_without_a_manual_closure(): void
    {
        $director = $this->userWithRole('director');
        $rule = ReglaSancion::factory()->suspension(30)->create();
        $incident = Incidencia::factory()->pendiente()->create();

        $sanction = app(ServicioSanciones::class)->aplicar($incident, $rule, $director);

        $sanction->update(['vence_en' => now()->subHour()]);

        Artisan::call('sanciones:expirar');

        $sanction->refresh();

        $this->assertSame(Sancion::ESTADO_CUMPLIDA, $sanction->estado);
        $this->assertNull($sanction->cerrada_en);
        $this->assertNull($sanction->cerrado_por_id);
    }

    public function test_an_inactive_rule_cannot_be_used_to_sanction(): void
    {
        $director = $this->userWithRole('director');
        $incident = Incidencia::factory()->pendiente()->create();
        $rule = ReglaSancion::query()->where('activa', true)->firstOrFail();

        $this->actingAs($director)->put(route('reglas-sancion.actualizar', $rule), [
            'conducta' => $rule->conducta,
            'gravedad' => $rule->gravedad,
            'tipo_medida' => $rule->tipo_medida,
            'dias_duracion' => $rule->dias_duracion,
            'permisos' => [],
            'activa' => 0,
        ])->assertSessionHasNoErrors();

        $this->actingAs($director)->post('/sanciones', [
            'incidencia_id' => $incident->id,
            'regla_sancion_id' => $rule->id,
        ])->assertSessionHasErrors('regla_sancion_id');

        $this->assertSame(0, Sancion::count());
        $this->assertSame(Incidencia::ESTADO_PENDIENTE, $incident->fresh()->estado);
    }

    public function test_a_staff_permission_cannot_be_restricted_by_a_rule(): void
    {
        $director = $this->userWithRole('director');
        $staffPermission = Permiso::query()->where('codigo', 'gestionar_libros')->firstOrFail();

        $this->actingAs($director)->post('/reglas-sancion', [
            'conducta' => 'Conducta con permiso indebido',
            'gravedad' => ReglaSancion::GRAVEDAD_BAJA,
            'tipo_medida' => ReglaSancion::MEDIDA_AMONESTACION,
            'dias_duracion' => null,
            'permisos' => [$staffPermission->id],
        ])->assertSessionHasErrors('permisos.0');

        $this->assertDatabaseMissing('reglas_sancion', ['conducta' => 'Conducta con permiso indebido']);
    }

    public function test_a_reader_without_sanction_keeps_the_full_lector_permission_set(): void
    {
        $reader = $this->userWithRole('lector');

        $this->assertSame([], $reader->restriccionesActivas());
        $this->assertTrue($reader->tienePermiso('leer_en_sala'));

        foreach (Permiso::PERMISOS_LECTOR as $permission) {
            $this->assertTrue($reader->tienePermiso($permission), "El lector debe conservar {$permission}.");
        }
    }
}
