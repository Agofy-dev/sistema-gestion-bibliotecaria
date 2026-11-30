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
 * F5-T2 · Contrato de esquema de `reglas_sancion` y su pivote.
 */
class SanctionRuleSchemaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param array<string, mixed> $overrides
     */
    private function createRule(array $overrides = []): int
    {
        return DB::table('reglas_sancion')->insertGetId(array_merge([
            'conducta' => 'Uso indebido de la sala',
            'gravedad' => 'BAJO',
            'tipo_medida' => 'AMONESTACION',
            'dias_duracion' => null,
            'activa' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    public function test_sanction_rules_table_has_the_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('reglas_sancion'));

        foreach ([
            'id',
            'conducta',
            'gravedad',
            'tipo_medida',
            'dias_duracion',
            'activa',
            'created_at',
            'updated_at',
        ] as $column) {
            $this->assertTrue(Schema::hasColumn('reglas_sancion', $column), "Falta la columna {$column}.");
        }

        foreach (['monto', 'fine_id', 'estado'] as $forbidden) {
            $this->assertFalse(Schema::hasColumn('reglas_sancion', $forbidden), "La columna {$forbidden} no debe existir.");
        }
    }

    public function test_the_pivot_has_a_composite_primary_key_and_cascades(): void
    {
        $this->assertTrue(Schema::hasTable('regla_sancion_permiso'));

        $columns = Schema::getColumnListing('regla_sancion_permiso');
        $this->assertSame(['regla_sancion_id', 'permiso_id'], $columns);

        $primary = collect(Schema::getIndexes('regla_sancion_permiso'))
            ->first(fn (array $index): bool => (bool) ($index['primary'] ?? false));

        $this->assertNotNull($primary, 'Falta la PK compuesta de la pivote.');
        $this->assertSame(['regla_sancion_id', 'permiso_id'], array_values($primary['columns']));

        $ruleId = $this->createRule();
        $permissionId = Permission::factory()->create(['codigo' => 'read_in_room'])->id;

        DB::table('regla_sancion_permiso')->insert([
            'regla_sancion_id' => $ruleId,
            'permiso_id' => $permissionId,
        ]);

        DB::table('reglas_sancion')->where('id', $ruleId)->delete();

        $this->assertSame(0, DB::table('regla_sancion_permiso')->count());
    }

    public function test_a_rule_without_permissions_is_valid(): void
    {
        $this->createRule();

        $this->assertSame(1, DB::table('reglas_sancion')->count());
        $this->assertSame(0, DB::table('regla_sancion_permiso')->count());
    }

    public function test_the_duration_is_only_valid_for_temporary_suspension(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('El CHECK condicional de duración solo existe en PostgreSQL.');
        }

        $this->expectException(QueryException::class);

        $this->createRule([
            'tipo_medida' => 'SUSPENSION_TEMPORAL',
            'dias_duracion' => null,
        ]);
    }

    public function test_a_duration_outside_suspension_is_rejected(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('El CHECK condicional de duración solo existe en PostgreSQL.');
        }

        $this->expectException(QueryException::class);

        $this->createRule([
            'tipo_medida' => 'AMONESTACION',
            'dias_duracion' => 10,
        ]);
    }

    public function test_a_valid_temporary_suspension_is_accepted(): void
    {
        $this->createRule([
            'tipo_medida' => 'SUSPENSION_TEMPORAL',
            'dias_duracion' => 30,
        ]);

        $this->assertSame(1, DB::table('reglas_sancion')->count());
    }
}
