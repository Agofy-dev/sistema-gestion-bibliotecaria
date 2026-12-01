<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Incident;
use App\Models\Permiso;
use App\Models\Sanction;
use App\Models\SanctionRule;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\SanctionRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * F5-T4 · Modelos de sanciones, estados, relaciones y catálogo inicial.
 */
class SanctionModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_incident_exposes_its_domain_constants_and_scopes(): void
    {
        $this->assertSame(
            ['PENDIENTE', 'SANCIONADA', 'SIN_SANCION'],
            array_keys(Incident::statuses())
        );

        Incident::factory()->pendingIncident()->create();
        Incident::factory()->sanctioned()->create();
        Incident::factory()->withoutSanction()->create();

        $this->assertSame(1, Incident::query()->pending()->count());
        $this->assertSame(1, Incident::query()->sanctioned()->count());
        $this->assertSame(1, Incident::query()->withoutSanction()->count());
    }

    public function test_incident_relations_are_resolved(): void
    {
        $reader = Usuario::factory()->create();
        $director = Usuario::factory()->create();

        $incident = Incident::factory()->create([
            'lector_id' => $reader->id,
            'registrado_por_id' => $director->id,
        ]);

        $this->assertTrue($incident->reader->is($reader));
        $this->assertTrue($incident->registeredBy->is($director));
        $this->assertNull($incident->sanction);
        $this->assertTrue($incident->isPending());
        $this->assertSame('Pendiente', $incident->statusLabel());
    }

    public function test_sanction_rule_exposes_measures_severities_and_state(): void
    {
        $this->assertSame(['BAJO', 'MEDIO', 'ALTO'], array_keys(SanctionRule::severities()));
        $this->assertSame(
            ['AMONESTACION', 'SUSPENSION_TEMPORAL', 'REPOSICION_EJEMPLAR', 'BLOQUEO_DEFINITIVO'],
            array_keys(SanctionRule::measures())
        );

        $active = SanctionRule::factory()->create();
        $inactive = SanctionRule::factory()->inactive()->create();

        $this->assertTrue($active->isActive());
        $this->assertFalse($inactive->isActive());
        $this->assertFalse($active->requiresDuration());

        $suspension = SanctionRule::factory()->suspension(15)->create();
        $this->assertTrue($suspension->requiresDuration());
        $this->assertSame(15, $suspension->dias_duracion);
        $this->assertSame(2, SanctionRule::query()->active()->count());
        $this->assertSame('Suspensión temporal', $suspension->measureLabel());
    }

    public function test_sanction_rule_restricts_only_the_permissions_attached(): void
    {
        $permission = Permiso::factory()->create(['codigo' => 'leer_en_sala']);
        $rule = SanctionRule::factory()->restricting($permission)->create();

        $this->assertCount(1, $rule->fresh()->permissions);
        $this->assertSame('leer_en_sala', $rule->fresh()->permissions->first()->codigo);
    }

    public function test_sanction_exposes_status_relations_and_labels(): void
    {
        $this->assertSame(['VIGENTE', 'LEVANTADA', 'CUMPLIDA'], array_keys(Sanction::statuses()));

        $rule = SanctionRule::factory()->suspension(30)->create();
        $incident = Incident::factory()->sanctioned()->create();

        $sanction = Sanction::factory()
            ->forIncident($incident)
            ->fromRule($rule)
            ->activeSanction()
            ->create();

        $this->assertTrue($sanction->isActive());
        $this->assertTrue($sanction->isTemporarySuspension());
        $this->assertTrue($sanction->incident->is($incident));
        $this->assertTrue($sanction->rule->is($rule));
        $this->assertNotNull($sanction->decidedBy);
        $this->assertNull($sanction->closedBy);
        $this->assertSame('Vigente', $sanction->statusLabel());
        $this->assertSame(30, $sanction->dias_duracion_instantanea);
        $this->assertSame(1, Sanction::query()->active()->count());
    }

    public function test_a_closed_sanction_is_not_active_and_keeps_its_seal(): void
    {
        $director = Usuario::factory()->create();

        $sanction = Sanction::factory()->closedSanction()->create([
            'cerrado_por_id' => $director->id,
        ]);

        $this->assertFalse($sanction->isActive());
        $this->assertNotNull($sanction->cerrada_en);
        $this->assertTrue($sanction->closedBy->is($director));
        $this->assertSame(0, Sanction::query()->active()->count());
    }

    public function test_the_sanction_rule_seeder_is_idempotent(): void
    {
        $this->seed(PermisoSeeder::class);
        $this->seed(SanctionRuleSeeder::class);

        $rules = SanctionRule::query()->with('permissions')->get();
        $this->assertCount(5, $rules);

        $permissions = DB::table('regla_sancion_permiso')->count();

        $this->seed(SanctionRuleSeeder::class);

        $this->assertSame(5, SanctionRule::query()->count());
        $this->assertSame($permissions, DB::table('regla_sancion_permiso')->count());

        $suspension = SanctionRule::query()->where('conducta', 'Reincidencia en daños')->firstOrFail();
        $this->assertSame(SanctionRule::MEASURE_SUSPENSION_TEMPORAL, $suspension->tipo_medida);
        $this->assertSame(30, $suspension->dias_duracion);

        $blocking = SanctionRule::query()->where('conducta', 'Sustraer un ejemplar')->firstOrFail();
        $this->assertCount(5, $blocking->permissions);
    }
}
