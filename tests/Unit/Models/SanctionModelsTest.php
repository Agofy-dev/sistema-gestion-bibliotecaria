<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Incident;
use App\Models\Permission;
use App\Models\Sanction;
use App\Models\SanctionRule;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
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
        $reader = User::factory()->create();
        $director = User::factory()->create();

        $incident = Incident::factory()->create([
            'reader_user_id' => $reader->id,
            'registered_by_user_id' => $director->id,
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
        $this->assertSame(15, $suspension->duration_days);
        $this->assertSame(2, SanctionRule::query()->active()->count());
        $this->assertSame('Suspensión temporal', $suspension->measureLabel());
    }

    public function test_sanction_rule_restricts_only_the_permissions_attached(): void
    {
        $permission = Permission::factory()->create(['name' => 'read_in_room']);
        $rule = SanctionRule::factory()->restricting($permission)->create();

        $this->assertCount(1, $rule->fresh()->permissions);
        $this->assertSame('read_in_room', $rule->fresh()->permissions->first()->name);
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
        $this->assertSame(30, $sanction->duration_days_snapshot);
        $this->assertSame(1, Sanction::query()->active()->count());
    }

    public function test_a_closed_sanction_is_not_active_and_keeps_its_seal(): void
    {
        $director = User::factory()->create();

        $sanction = Sanction::factory()->closedSanction()->create([
            'closed_by_user_id' => $director->id,
        ]);

        $this->assertFalse($sanction->isActive());
        $this->assertNotNull($sanction->closed_at);
        $this->assertTrue($sanction->closedBy->is($director));
        $this->assertSame(0, Sanction::query()->active()->count());
    }

    public function test_the_sanction_rule_seeder_is_idempotent(): void
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(SanctionRuleSeeder::class);

        $rules = SanctionRule::query()->with('permissions')->get();
        $this->assertCount(5, $rules);

        $permissions = DB::table('sanction_rule_permissions')->count();

        $this->seed(SanctionRuleSeeder::class);

        $this->assertSame(5, SanctionRule::query()->count());
        $this->assertSame($permissions, DB::table('sanction_rule_permissions')->count());

        $suspension = SanctionRule::query()->where('conduct', 'Reincidencia en daños')->firstOrFail();
        $this->assertSame(SanctionRule::MEASURE_SUSPENSION_TEMPORAL, $suspension->measure_type);
        $this->assertSame(30, $suspension->duration_days);

        $blocking = SanctionRule::query()->where('conduct', 'Sustraer un ejemplar')->firstOrFail();
        $this->assertCount(5, $blocking->permissions);
    }
}
