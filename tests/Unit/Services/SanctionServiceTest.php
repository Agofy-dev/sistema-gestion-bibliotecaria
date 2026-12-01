<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\Incident;
use App\Models\Permission;
use App\Models\Sanction;
use App\Models\SanctionRule;
use App\Models\User;
use App\Services\SanctionService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F5-T7 · Snapshots, vigencia y cierre de sanciones (RF-20).
 */
class SanctionServiceTest extends TestCase
{
    use RefreshDatabase;

    private SanctionService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->service = app(SanctionService::class);
    }

    private function director(): User
    {
        return User::factory()->create();
    }

    private function pendingIncident(): Incident
    {
        return Incident::factory()->pendingIncident()->create();
    }

    public function test_apply_copies_the_rule_snapshot_and_permissions(): void
    {
        $permission = Permission::query()->where('codigo', 'read_in_room')->firstOrFail();
        $rule = SanctionRule::factory()
            ->suspension(30)
            ->restricting($permission)
            ->create(['conducta' => 'Reincidencia en daños']);
        $incident = $this->pendingIncident();

        $sanction = $this->service->apply($incident, $rule, $this->director());

        $this->assertSame(Sanction::STATUS_VIGENTE, $sanction->estado);
        $this->assertSame('Reincidencia en daños', $sanction->conducta_instantanea);
        $this->assertSame(SanctionRule::SEVERITY_ALTO, $sanction->gravedad_instantanea);
        $this->assertSame(SanctionRule::MEASURE_SUSPENSION_TEMPORAL, $sanction->medida_instantanea);
        $this->assertSame(30, $sanction->dias_duracion_instantanea);
        $this->assertNotNull($sanction->vence_en);
        $this->assertSame(['read_in_room'], $sanction->permissions->pluck('codigo')->all());
        $this->assertSame(Incident::STATUS_SANCIONADA, $incident->fresh()->estado);
    }

    public function test_expires_at_is_null_for_non_temporary_measures(): void
    {
        $rule = SanctionRule::factory()->create([
            'tipo_medida' => SanctionRule::MEASURE_AMONESTACION,
            'dias_duracion' => null,
        ]);

        $sanction = $this->service->apply($this->pendingIncident(), $rule, $this->director());

        $this->assertNull($sanction->vence_en);
        $this->assertNull($sanction->dias_duracion_instantanea);
    }

    public function test_the_snapshot_does_not_change_when_the_rule_changes(): void
    {
        $rule = SanctionRule::factory()->create(['conducta' => 'Conducta original']);
        $sanction = $this->service->apply($this->pendingIncident(), $rule, $this->director());

        $rule->update(['conducta' => 'Conducta modificada', 'gravedad' => SanctionRule::SEVERITY_ALTO]);

        $sanction->refresh();

        $this->assertSame('Conducta original', $sanction->conducta_instantanea);
        $this->assertSame(SanctionRule::SEVERITY_BAJO, $sanction->gravedad_instantanea);
        $this->assertSame('Conducta modificada', $rule->fresh()->conducta);
    }

    public function test_an_incident_cannot_be_sanctioned_twice(): void
    {
        $incident = $this->pendingIncident();
        $rule = SanctionRule::factory()->create();

        $this->service->apply($incident, $rule, $this->director());

        $this->expectException(ExcepcionReglaNegocio::class);

        $this->service->apply($incident->fresh(), $rule, $this->director());
    }

    public function test_an_inactive_rule_cannot_be_applied(): void
    {
        $rule = SanctionRule::factory()->inactive()->create();

        $this->expectException(ExcepcionReglaNegocio::class);

        $this->service->apply($this->pendingIncident(), $rule, $this->director());
    }

    public function test_a_non_pending_incident_cannot_be_sanctioned(): void
    {
        $incident = Incident::factory()->withoutSanction()->create();

        $this->expectException(ExcepcionReglaNegocio::class);

        $this->service->apply($incident, SanctionRule::factory()->create(), $this->director());
    }

    public function test_closing_lifts_the_sanction_and_seals_the_closure(): void
    {
        $director = $this->director();
        $sanction = $this->service->apply(
            $this->pendingIncident(),
            SanctionRule::factory()->create(),
            $director
        );

        $closed = $this->service->close($sanction, $director, Sanction::STATUS_LEVANTADA);

        $this->assertSame(Sanction::STATUS_LEVANTADA, $closed->estado);
        $this->assertNotNull($closed->cerrada_en);
        $this->assertSame($director->id, $closed->cerrado_por_id);
    }

    public function test_completing_a_non_temporary_sanction_seals_the_closure(): void
    {
        $director = $this->director();
        $sanction = $this->service->apply(
            $this->pendingIncident(),
            SanctionRule::factory()->create(['tipo_medida' => SanctionRule::MEASURE_REPOSICION_EJEMPLAR]),
            $director
        );

        $closed = $this->service->close($sanction, $director, Sanction::STATUS_CUMPLIDA);

        $this->assertSame(Sanction::STATUS_CUMPLIDA, $closed->estado);
        $this->assertNotNull($closed->cerrada_en);
    }

    public function test_a_blocking_sanction_cannot_be_completed(): void
    {
        $director = $this->director();
        $sanction = $this->service->apply(
            $this->pendingIncident(),
            SanctionRule::factory()->create(['tipo_medida' => SanctionRule::MEASURE_BLOQUEO_DEFINITIVO]),
            $director
        );

        $this->expectException(ExcepcionReglaNegocio::class);

        $this->service->close($sanction, $director, Sanction::STATUS_CUMPLIDA);
    }

    public function test_expiring_a_temporary_suspension_leaves_the_closure_empty(): void
    {
        $rule = SanctionRule::factory()->suspension(30)->create();
        $sanction = $this->service->apply($this->pendingIncident(), $rule, $this->director());

        $updated = $this->service->expireOverdue(now()->addDays(31));

        $sanction->refresh();

        $this->assertSame(1, $updated);
        $this->assertSame(Sanction::STATUS_CUMPLIDA, $sanction->estado);
        $this->assertNull($sanction->cerrada_en);
        $this->assertNull($sanction->cerrado_por_id);
    }

    public function test_expiring_ignores_sanctions_that_are_not_overdue(): void
    {
        $this->service->apply(
            $this->pendingIncident(),
            SanctionRule::factory()->suspension(30)->create(),
            $this->director()
        );

        $this->assertSame(0, $this->service->expireOverdue());
    }
}
