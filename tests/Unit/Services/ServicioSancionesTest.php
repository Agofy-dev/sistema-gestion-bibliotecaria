<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\Incidencia;
use App\Models\Permiso;
use App\Models\Sancion;
use App\Models\ReglaSancion;
use App\Models\Usuario;
use App\Services\ServicioSanciones;
use Database\Seeders\PermisoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F5-T7 · Snapshots, vigencia y cierre de sanciones (RF-20).
 */
class ServicioSancionesTest extends TestCase
{
    use RefreshDatabase;

    private ServicioSanciones $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermisoSeeder::class);
        $this->service = app(ServicioSanciones::class);
    }

    private function director(): Usuario
    {
        return Usuario::factory()->create();
    }

    private function incidenciaPendiente(): Incidencia
    {
        return Incidencia::factory()->pendiente()->create();
    }

    public function test_aplicar_copia_la_instantanea_y_los_permisos_de_la_regla(): void
    {
        $permission = Permiso::query()->where('codigo', 'leer_en_sala')->firstOrFail();
        $rule = ReglaSancion::factory()
            ->suspension(30)
            ->restringiendo($permission)
            ->create(['conducta' => 'Reincidencia en daños']);
        $incident = $this->incidenciaPendiente();

        $sanction = $this->service->aplicar($incident, $rule, $this->director());

        $this->assertSame(Sancion::ESTADO_VIGENTE, $sanction->estado);
        $this->assertSame('Reincidencia en daños', $sanction->conducta_instantanea);
        $this->assertSame(ReglaSancion::GRAVEDAD_ALTA, $sanction->gravedad_instantanea);
        $this->assertSame(ReglaSancion::MEDIDA_SUSPENSION_TEMPORAL, $sanction->medida_instantanea);
        $this->assertSame(30, $sanction->dias_duracion_instantanea);
        $this->assertNotNull($sanction->vence_en);
        $this->assertSame(['leer_en_sala'], $sanction->permisos->pluck('codigo')->all());
        $this->assertSame(Incidencia::ESTADO_SANCIONADA, $incident->fresh()->estado);
    }

    public function test_vence_en_es_nulo_para_medidas_no_temporales(): void
    {
        $rule = ReglaSancion::factory()->create([
            'tipo_medida' => ReglaSancion::MEDIDA_AMONESTACION,
            'dias_duracion' => null,
        ]);

        $sanction = $this->service->aplicar($this->incidenciaPendiente(), $rule, $this->director());

        $this->assertNull($sanction->vence_en);
        $this->assertNull($sanction->dias_duracion_instantanea);
    }

    public function test_the_snapshot_does_not_change_when_the_rule_changes(): void
    {
        $rule = ReglaSancion::factory()->create(['conducta' => 'Conducta original']);
        $sanction = $this->service->aplicar($this->incidenciaPendiente(), $rule, $this->director());

        $rule->update(['conducta' => 'Conducta modificada', 'gravedad' => ReglaSancion::GRAVEDAD_ALTA]);

        $sanction->refresh();

        $this->assertSame('Conducta original', $sanction->conducta_instantanea);
        $this->assertSame(ReglaSancion::GRAVEDAD_BAJA, $sanction->gravedad_instantanea);
        $this->assertSame('Conducta modificada', $rule->fresh()->conducta);
    }

    public function test_an_incident_cannot_be_sanctioned_twice(): void
    {
        $incident = $this->incidenciaPendiente();
        $rule = ReglaSancion::factory()->create();

        $this->service->aplicar($incident, $rule, $this->director());

        $this->expectException(ExcepcionReglaNegocio::class);

        $this->service->aplicar($incident->fresh(), $rule, $this->director());
    }

    public function test_an_inactive_rule_cannot_be_applied(): void
    {
        $rule = ReglaSancion::factory()->inactiva()->create();

        $this->expectException(ExcepcionReglaNegocio::class);

        $this->service->aplicar($this->incidenciaPendiente(), $rule, $this->director());
    }

    public function test_a_non_pending_incident_cannot_be_sanctioned(): void
    {
        $incident = Incidencia::factory()->sinSancion()->create();

        $this->expectException(ExcepcionReglaNegocio::class);

        $this->service->aplicar($incident, ReglaSancion::factory()->create(), $this->director());
    }

    public function test_closing_lifts_the_sanction_and_seals_the_closure(): void
    {
        $director = $this->director();
        $sanction = $this->service->aplicar(
            $this->incidenciaPendiente(),
            ReglaSancion::factory()->create(),
            $director
        );

        $closed = $this->service->cerrar($sanction, $director, Sancion::ESTADO_LEVANTADA);

        $this->assertSame(Sancion::ESTADO_LEVANTADA, $closed->estado);
        $this->assertNotNull($closed->cerrada_en);
        $this->assertSame($director->id, $closed->cerrado_por_id);
    }

    public function test_completing_a_non_temporary_sanction_seals_the_closure(): void
    {
        $director = $this->director();
        $sanction = $this->service->aplicar(
            $this->incidenciaPendiente(),
            ReglaSancion::factory()->create(['tipo_medida' => ReglaSancion::MEDIDA_REPOSICION_EJEMPLAR]),
            $director
        );

        $closed = $this->service->cerrar($sanction, $director, Sancion::ESTADO_CUMPLIDA);

        $this->assertSame(Sancion::ESTADO_CUMPLIDA, $closed->estado);
        $this->assertNotNull($closed->cerrada_en);
    }

    public function test_a_blocking_sanction_cannot_be_completed(): void
    {
        $director = $this->director();
        $sanction = $this->service->aplicar(
            $this->incidenciaPendiente(),
            ReglaSancion::factory()->create(['tipo_medida' => ReglaSancion::MEDIDA_BLOQUEO_DEFINITIVO]),
            $director
        );

        $this->expectException(ExcepcionReglaNegocio::class);

        $this->service->cerrar($sanction, $director, Sancion::ESTADO_CUMPLIDA);
    }

    public function test_expiring_a_temporary_suspension_leaves_the_closure_empty(): void
    {
        $rule = ReglaSancion::factory()->suspension(30)->create();
        $sanction = $this->service->aplicar($this->incidenciaPendiente(), $rule, $this->director());

        $updated = $this->service->expirarVencidas(now()->addDays(31));

        $sanction->refresh();

        $this->assertSame(1, $updated);
        $this->assertSame(Sancion::ESTADO_CUMPLIDA, $sanction->estado);
        $this->assertNull($sanction->cerrada_en);
        $this->assertNull($sanction->cerrado_por_id);
    }

    public function test_expirar_ignora_sanciones_no_vencidas(): void
    {
        $this->service->aplicar(
            $this->incidenciaPendiente(),
            ReglaSancion::factory()->suspension(30)->create(),
            $this->director()
        );

        $this->assertSame(0, $this->service->expirarVencidas());
    }
}
