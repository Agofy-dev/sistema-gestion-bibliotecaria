<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Permiso;
use App\Models\Usuario;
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
        return DB::table('reglas_sancion')->insertGetId([
            'conducta' => 'Dañar un ejemplar',
            'gravedad' => 'MEDIO',
            'tipo_medida' => 'AMONESTACION',
            'dias_duracion' => null,
            'activa' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createIncidentId(?int $readerId = null): int
    {
        return DB::table('incidencias')->insertGetId([
            'lector_id' => $readerId ?? Usuario::factory()->create()->id,
            'registrado_por_id' => Usuario::factory()->create()->id,
            'ocurrida_en' => now(),
            'descripcion' => 'Hecho registrado por el Director.',
            'observaciones' => null,
            'lectura_id' => null,
            'ejemplar_id' => null,
            'estado' => 'PENDIENTE',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function createSanction(array $overrides = []): int
    {
        return DB::table('sanciones')->insertGetId(array_merge([
            'incidencia_id' => $this->createIncidentId(),
            'regla_sancion_id' => $this->createRuleId(),
            'decidido_por_id' => Usuario::factory()->create()->id,
            'aplicada_en' => now(),
            'estado' => 'VIGENTE',
            'vence_en' => null,
            'cerrada_en' => null,
            'cerrado_por_id' => null,
            'conducta_instantanea' => 'Dañar un ejemplar',
            'gravedad_instantanea' => 'MEDIO',
            'medida_instantanea' => 'AMONESTACION',
            'dias_duracion_instantanea' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    public function test_sanctions_table_has_the_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('sanciones'));

        foreach ([
            'id',
            'incidencia_id',
            'regla_sancion_id',
            'decidido_por_id',
            'aplicada_en',
            'estado',
            'vence_en',
            'cerrada_en',
            'cerrado_por_id',
            'conducta_instantanea',
            'gravedad_instantanea',
            'medida_instantanea',
            'dias_duracion_instantanea',
            'created_at',
            'updated_at',
        ] as $column) {
            $this->assertTrue(Schema::hasColumn('sanciones', $column), "Falta la columna {$column}.");
        }

        foreach (['monto', 'paid', 'fine_id'] as $forbidden) {
            $this->assertFalse(Schema::hasColumn('sanciones', $forbidden), "La columna {$forbidden} no debe existir.");
        }
    }

    public function test_the_pivot_has_a_composite_primary_key(): void
    {
        $this->assertTrue(Schema::hasTable('sancion_permiso'));

        $primary = collect(Schema::getIndexes('sancion_permiso'))
            ->first(fn (array $index): bool => (bool) ($index['primary'] ?? false));

        $this->assertNotNull($primary);
        $this->assertSame(['sancion_id', 'permiso_id'], array_values($primary['columns']));

        $sanctionId = $this->createSanction();
        $permissionId = Permiso::factory()->create(['codigo' => 'leer_en_sala'])->id;

        DB::table('sancion_permiso')->insert([
            'sancion_id' => $sanctionId,
            'permiso_id' => $permissionId,
        ]);

        DB::table('sanciones')->where('id', $sanctionId)->delete();

        $this->assertSame(0, DB::table('sancion_permiso')->count());
    }

    public function test_a_second_sanction_for_the_same_incident_is_rejected(): void
    {
        $incidentId = $this->createIncidentId();

        $this->createSanction([
            'incidencia_id' => $incidentId,
            'estado' => 'VIGENTE',
        ]);

        $this->expectException(QueryException::class);

        $this->createSanction([
            'incidencia_id' => $incidentId,
            'estado' => 'VIGENTE',
        ]);
    }

    public function test_expires_at_is_only_allowed_for_temporary_suspension(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('El CHECK de `vence_en` solo existe en PostgreSQL.');
        }

        $this->expectException(QueryException::class);

        $this->createSanction([
            'medida_instantanea' => 'AMONESTACION',
            'vence_en' => now()->addDays(30),
        ]);
    }

    public function test_a_closed_sanction_requires_the_closure_seal(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('El CHECK de cierre solo existe en PostgreSQL.');
        }

        $this->expectException(QueryException::class);

        $this->createSanction([
            'estado' => 'LEVANTADA',
            'cerrada_en' => null,
            'cerrado_por_id' => null,
        ]);
    }

    public function test_a_manually_closed_sanction_with_the_seal_is_valid(): void
    {
        $sanctionId = $this->createSanction([
            'estado' => 'CUMPLIDA',
            'cerrada_en' => now(),
            'cerrado_por_id' => Usuario::factory()->create()->id,
        ]);

        $this->assertSame('CUMPLIDA', DB::table('sanciones')->where('id', $sanctionId)->value('estado'));
    }

    public function test_an_expired_temporary_suspension_can_close_without_the_seal(): void
    {
        $sanctionId = $this->createSanction([
            'estado' => 'CUMPLIDA',
            'medida_instantanea' => 'SUSPENSION_TEMPORAL',
            'dias_duracion_instantanea' => 30,
            'vence_en' => now()->subDay(),
            'cerrada_en' => null,
            'cerrado_por_id' => null,
        ]);

        $this->assertNull(DB::table('sanciones')->where('id', $sanctionId)->value('cerrada_en'));
    }
}
