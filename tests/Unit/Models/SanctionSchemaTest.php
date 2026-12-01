<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Permission;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * F5-T3 · Contrato de esquema de `sanctions` y `sanction_permissions`.
 */
class SanctionSchemaTest extends TestCase
{
    use RefreshDatabase;

    private function createRuleId(): int
    {
        return DB::table('sanction_rules')->insertGetId([
            'conduct' => 'Dañar un ejemplar',
            'severity' => 'MEDIO',
            'measure_type' => 'AMONESTACION',
            'duration_days' => null,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createIncidentId(?int $readerId = null): int
    {
        return DB::table('incidents')->insertGetId([
            'reader_user_id' => $readerId ?? User::factory()->create()->id,
            'registered_by_user_id' => User::factory()->create()->id,
            'occurred_at' => now(),
            'description' => 'Hecho registrado por el Director.',
            'observations' => null,
            'reading_id' => null,
            'book_copy_id' => null,
            'status' => 'PENDIENTE',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function createSanction(array $overrides = []): int
    {
        return DB::table('sanctions')->insertGetId(array_merge([
            'incident_id' => $this->createIncidentId(),
            'sanction_rule_id' => $this->createRuleId(),
            'decided_by_user_id' => User::factory()->create()->id,
            'applied_at' => now(),
            'status' => 'VIGENTE',
            'expires_at' => null,
            'closed_at' => null,
            'closed_by_user_id' => null,
            'conduct_snapshot' => 'Dañar un ejemplar',
            'severity_snapshot' => 'MEDIO',
            'measure_snapshot' => 'AMONESTACION',
            'duration_days_snapshot' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    public function test_sanctions_table_has_the_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('sanctions'));

        foreach ([
            'id',
            'incident_id',
            'sanction_rule_id',
            'decided_by_user_id',
            'applied_at',
            'status',
            'expires_at',
            'closed_at',
            'closed_by_user_id',
            'conduct_snapshot',
            'severity_snapshot',
            'measure_snapshot',
            'duration_days_snapshot',
            'created_at',
            'updated_at',
        ] as $column) {
            $this->assertTrue(Schema::hasColumn('sanctions', $column), "Falta la columna {$column}.");
        }

        foreach (['amount', 'paid', 'fine_id'] as $forbidden) {
            $this->assertFalse(Schema::hasColumn('sanctions', $forbidden), "La columna {$forbidden} no debe existir.");
        }
    }

    public function test_the_pivot_has_a_composite_primary_key(): void
    {
        $this->assertTrue(Schema::hasTable('sanction_permissions'));

        $primary = collect(Schema::getIndexes('sanction_permissions'))
            ->first(fn (array $index): bool => (bool) ($index['primary'] ?? false));

        $this->assertNotNull($primary);
        $this->assertSame(['sanction_id', 'permission_id'], array_values($primary['columns']));

        $sanctionId = $this->createSanction();
        $permissionId = Permission::factory()->create(['name' => 'read_in_room'])->id;

        DB::table('sanction_permissions')->insert([
            'sanction_id' => $sanctionId,
            'permission_id' => $permissionId,
        ]);

        DB::table('sanctions')->where('id', $sanctionId)->delete();

        $this->assertSame(0, DB::table('sanction_permissions')->count());
    }

    public function test_a_second_sanction_for_the_same_incident_is_rejected(): void
    {
        $incidentId = $this->createIncidentId();

        $this->createSanction([
            'incident_id' => $incidentId,
            'status' => 'VIGENTE',
        ]);

        $this->expectException(QueryException::class);

        $this->createSanction([
            'incident_id' => $incidentId,
            'status' => 'VIGENTE',
        ]);
    }

    public function test_expires_at_is_only_allowed_for_temporary_suspension(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('El CHECK de `expires_at` solo existe en PostgreSQL.');
        }

        $this->expectException(QueryException::class);

        $this->createSanction([
            'measure_snapshot' => 'AMONESTACION',
            'expires_at' => now()->addDays(30),
        ]);
    }

    public function test_a_closed_sanction_requires_the_closure_seal(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('El CHECK de cierre solo existe en PostgreSQL.');
        }

        $this->expectException(QueryException::class);

        $this->createSanction([
            'status' => 'LEVANTADA',
            'closed_at' => null,
            'closed_by_user_id' => null,
        ]);
    }

    public function test_a_manually_closed_sanction_with_the_seal_is_valid(): void
    {
        $sanctionId = $this->createSanction([
            'status' => 'CUMPLIDA',
            'closed_at' => now(),
            'closed_by_user_id' => User::factory()->create()->id,
        ]);

        $this->assertSame('CUMPLIDA', DB::table('sanctions')->where('id', $sanctionId)->value('status'));
    }

    public function test_an_expired_temporary_suspension_can_close_without_the_seal(): void
    {
        $sanctionId = $this->createSanction([
            'status' => 'CUMPLIDA',
            'measure_snapshot' => 'SUSPENSION_TEMPORAL',
            'duration_days_snapshot' => 30,
            'expires_at' => now()->subDay(),
            'closed_at' => null,
            'closed_by_user_id' => null,
        ]);

        $this->assertNull(DB::table('sanctions')->where('id', $sanctionId)->value('closed_at'));
    }
}
