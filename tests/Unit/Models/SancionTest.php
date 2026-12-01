<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Incidencia;
use App\Models\Permiso;
use App\Models\Sancion;
use App\Models\ReglaSancion;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\ReglaSancionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * F5-T4 · Modelos de sanciones, estados, relaciones y catálogo inicial.
 */
class SancionTest extends TestCase
{
    use RefreshDatabase;

    public function test_incident_exposes_its_domain_constants_and_scopes(): void
    {
        $this->assertSame(
            ['PENDIENTE', 'SANCIONADA', 'SIN_SANCION'],
            array_keys(Incidencia::estados())
        );

        Incidencia::factory()->pendiente()->create();
        Incidencia::factory()->sancionada()->create();
        Incidencia::factory()->sinSancion()->create();

        $this->assertSame(1, Incidencia::query()->pendientes()->count());
        $this->assertSame(1, Incidencia::query()->sancionadas()->count());
        $this->assertSame(1, Incidencia::query()->sinSancion()->count());
    }

    public function test_incident_relations_are_resolved(): void
    {
        $reader = Usuario::factory()->create();
        $director = Usuario::factory()->create();

        $incident = Incidencia::factory()->create([
            'lector_id' => $reader->id,
            'registrado_por_id' => $director->id,
        ]);

        $this->assertTrue($incident->lector->is($reader));
        $this->assertTrue($incident->registradoPor->is($director));
        $this->assertNull($incident->sancion);
        $this->assertTrue($incident->estaPendiente());
        $this->assertSame('Pendiente', $incident->etiquetaEstado());
    }

    public function test_sanction_rule_exposes_measures_severities_and_state(): void
    {
        $this->assertSame(['BAJO', 'MEDIO', 'ALTO'], array_keys(ReglaSancion::gravedades()));
        $this->assertSame(
            ['AMONESTACION', 'SUSPENSION_TEMPORAL', 'REPOSICION_EJEMPLAR', 'BLOQUEO_DEFINITIVO'],
            array_keys(ReglaSancion::medidas())
        );

        $active = ReglaSancion::factory()->create();
        $inactive = ReglaSancion::factory()->inactiva()->create();

        $this->assertTrue($active->estaActiva());
        $this->assertFalse($inactive->estaActiva());
        $this->assertFalse($active->requiereDuracion());

        $suspension = ReglaSancion::factory()->suspension(15)->create();
        $this->assertTrue($suspension->requiereDuracion());
        $this->assertSame(15, $suspension->dias_duracion);
        $this->assertSame(2, ReglaSancion::query()->activas()->count());
        $this->assertSame('Suspensión temporal', $suspension->etiquetaMedida());
    }

    public function test_regla_sancion_restringe_solo_los_permisos_asignados(): void
    {
        $permission = Permiso::factory()->create(['codigo' => 'leer_en_sala']);
        $rule = ReglaSancion::factory()->restringiendo($permission)->create();

        $this->assertCount(1, $rule->fresh()->permisos);
        $this->assertSame('leer_en_sala', $rule->fresh()->permisos->first()->codigo);
    }

    public function test_sanction_exposes_status_relations_and_labels(): void
    {
        $this->assertSame(['VIGENTE', 'LEVANTADA', 'CUMPLIDA'], array_keys(Sancion::estados()));

        $rule = ReglaSancion::factory()->suspension(30)->create();
        $incident = Incidencia::factory()->sancionada()->create();

        $sanction = Sancion::factory()
            ->paraIncidencia($incident)
            ->desdeRegla($rule)
            ->vigente()
            ->create();

        $this->assertTrue($sanction->estaActiva());
        $this->assertTrue($sanction->esSuspensionTemporal());
        $this->assertTrue($sanction->incidencia->is($incident));
        $this->assertTrue($sanction->reglaSancion->is($rule));
        $this->assertNotNull($sanction->decididoPor);
        $this->assertNull($sanction->cerradoPor);
        $this->assertSame('Vigente', $sanction->etiquetaEstado());
        $this->assertSame(30, $sanction->dias_duracion_instantanea);
        $this->assertSame(1, Sancion::query()->activas()->count());
    }

    public function test_a_closed_sanction_is_not_active_and_keeps_its_seal(): void
    {
        $director = Usuario::factory()->create();

        $sanction = Sancion::factory()->cerrada()->create([
            'cerrado_por_id' => $director->id,
        ]);

        $this->assertFalse($sanction->estaActiva());
        $this->assertNotNull($sanction->cerrada_en);
        $this->assertTrue($sanction->cerradoPor->is($director));
        $this->assertSame(0, Sancion::query()->activas()->count());
    }

    public function test_the_sanction_rule_seeder_is_idempotent(): void
    {
        $this->seed(PermisoSeeder::class);
        $this->seed(ReglaSancionSeeder::class);

        $rules = ReglaSancion::query()->with('permisos')->get();
        $this->assertCount(5, $rules);

        $permisos = DB::table('regla_sancion_permiso')->count();

        $this->seed(ReglaSancionSeeder::class);

        $this->assertSame(5, ReglaSancion::query()->count());
        $this->assertSame($permisos, DB::table('regla_sancion_permiso')->count());

        $suspension = ReglaSancion::query()->where('conducta', 'Reincidencia en daños')->firstOrFail();
        $this->assertSame(ReglaSancion::MEDIDA_SUSPENSION_TEMPORAL, $suspension->tipo_medida);
        $this->assertSame(30, $suspension->dias_duracion);

        $blocking = ReglaSancion::query()->where('conducta', 'Sustraer un ejemplar')->firstOrFail();
        $this->assertCount(5, $blocking->permisos);
    }
}
