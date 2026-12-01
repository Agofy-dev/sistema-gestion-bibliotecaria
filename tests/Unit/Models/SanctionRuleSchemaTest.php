<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Permission;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * F5-T2 · Contrato de esquema de `sanction_rules` y su pivote.
 */
class SanctionRuleSchemaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param array<string, mixed> $overrides
     */
    private function createRule(array $overrides = []): int
    {
        return DB::table('sanction_rules')->insertGetId(array_merge([
            'conduct' => 'Uso indebido de la sala',
            'severity' => 'BAJO',
            'measure_type' => 'AMONESTACION',
            'duration_days' => null,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    public function test_sanction_rules_table_has_the_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('sanction_rules'));

        foreach ([
            'id',
            'conduct',
            'severity',
            'measure_type',
            'duration_days',
            'is_active',
            'created_at',
            'updated_at',
        ] as $column) {
            $this->assertTrue(Schema::hasColumn('sanction_rules', $column), "Falta la columna {$column}.");
        }

        foreach (['amount', 'fine_id', 'status'] as $forbidden) {
            $this->assertFalse(Schema::hasColumn('sanction_rules', $forbidden), "La columna {$forbidden} no debe existir.");
        }
    }

    public function test_the_pivot_has_a_composite_primary_key_and_cascades(): void
    {
        $this->assertTrue(Schema::hasTable('sanction_rule_permissions'));

        $columns = Schema::getColumnListing('sanction_rule_permissions');
        $this->assertSame(['sanction_rule_id', 'permission_id'], $columns);

        $primary = collect(Schema::getIndexes('sanction_rule_permissions'))
            ->first(fn (array $index): bool => (bool) ($index['primary'] ?? false));

        $this->assertNotNull($primary, 'Falta la PK compuesta de la pivote.');
        $this->assertSame(['sanction_rule_id', 'permission_id'], array_values($primary['columns']));

        $ruleId = $this->createRule();
        $permissionId = Permission::factory()->create(['name' => 'read_in_room'])->id;

        DB::table('sanction_rule_permissions')->insert([
            'sanction_rule_id' => $ruleId,
            'permission_id' => $permissionId,
        ]);

        DB::table('sanction_rules')->where('id', $ruleId)->delete();

        $this->assertSame(0, DB::table('sanction_rule_permissions')->count());
    }

    public function test_a_rule_without_permissions_is_valid(): void
    {
        $this->createRule();

        $this->assertSame(1, DB::table('sanction_rules')->count());
        $this->assertSame(0, DB::table('sanction_rule_permissions')->count());
    }

    public function test_the_duration_is_only_valid_for_temporary_suspension(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('El CHECK condicional de duración solo existe en PostgreSQL.');
        }

        $this->expectException(QueryException::class);

        $this->createRule([
            'measure_type' => 'SUSPENSION_TEMPORAL',
            'duration_days' => null,
        ]);
    }

    public function test_a_duration_outside_suspension_is_rejected(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('El CHECK condicional de duración solo existe en PostgreSQL.');
        }

        $this->expectException(QueryException::class);

        $this->createRule([
            'measure_type' => 'AMONESTACION',
            'duration_days' => 10,
        ]);
    }

    public function test_a_valid_temporary_suspension_is_accepted(): void
    {
        $this->createRule([
            'measure_type' => 'SUSPENSION_TEMPORAL',
            'duration_days' => 30,
        ]);

        $this->assertSame(1, DB::table('sanction_rules')->count());
    }
}
