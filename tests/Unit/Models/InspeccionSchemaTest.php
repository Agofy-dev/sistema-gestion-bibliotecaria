<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Ejemplar;
use App\Models\Usuario;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * F4-T2 · Contrato de esquema de `inspecciones`.
 *
 * La corrección única y la pertenencia a la misma lectura se prueban con
 * inserciones directas: son garantías del motor, no del servicio.
 */
class InspeccionSchemaTest extends TestCase
{
    use RefreshDatabase;

    private function reading(int $readerId, int $registeredById, int $copyId): int
    {
        return (int) DB::table('lecturas')->insertGetId([
            'lector_id' => $readerId,
            'ejemplar_id' => $copyId,
            'registrado_por_id' => $registeredById,
            'iniciada_en' => now(),
            'finalizada_en' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function inspection(int $readingId, int $inspectorId, array $overrides = []): int
    {
        return (int) DB::table('inspecciones')->insertGetId(array_merge([
            'lectura_id' => $readingId,
            'inspeccionado_por_id' => $inspectorId,
            'inspeccionada_en' => now(),
            'resultado' => 'BUENAS_CONDICIONES',
            'observaciones' => null,
            'corrige_inspeccion_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    public function test_inspections_table_has_the_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('inspecciones'));

        foreach ([
            'id',
            'lectura_id',
            'inspeccionado_por_id',
            'inspeccionada_en',
            'resultado',
            'observaciones',
            'corrige_inspeccion_id',
            'created_at',
            'updated_at',
        ] as $column) {
            $this->assertTrue(Schema::hasColumn('inspecciones', $column), "Falta la columna {$column}.");
        }
    }

    public function test_a_correction_cannot_point_to_an_inspection_of_another_reading(): void
    {
        $inspector = Usuario::factory()->create();
        $reader = Usuario::factory()->create();
        $firstCopy = Ejemplar::factory()->create();
        $secondCopy = Ejemplar::factory()->create();

        $firstReading = $this->reading($reader->id, $inspector->id, $firstCopy->id);
        $secondReading = $this->reading(Usuario::factory()->create()->id, $inspector->id, $secondCopy->id);

        $original = $this->inspection($firstReading, $inspector->id);

        $this->expectException(QueryException::class);

        $this->inspection($secondReading, $inspector->id, [
            'corrige_inspeccion_id' => $original,
        ]);
    }

    public function test_an_inspection_can_only_be_corrected_once(): void
    {
        $inspector = Usuario::factory()->create();
        $reader = Usuario::factory()->create();
        $ejemplar = Ejemplar::factory()->create();
        $reading = $this->reading($reader->id, $inspector->id, $ejemplar->id);

        $original = $this->inspection($reading, $inspector->id);

        $this->inspection($reading, $inspector->id, [
            'resultado' => 'CON_DAÑOS',
            'corrige_inspeccion_id' => $original,
        ]);

        $this->expectException(QueryException::class);

        $this->inspection($reading, $inspector->id, [
            'corrige_inspeccion_id' => $original,
        ]);
    }

    public function test_a_correction_of_the_same_reading_is_accepted(): void
    {
        $inspector = Usuario::factory()->create();
        $reader = Usuario::factory()->create();
        $ejemplar = Ejemplar::factory()->create();
        $reading = $this->reading($reader->id, $inspector->id, $ejemplar->id);

        $original = $this->inspection($reading, $inspector->id);

        $correction = $this->inspection($reading, $inspector->id, [
            'resultado' => 'CON_DAÑOS',
            'observaciones' => 'Se detectó humedad en la portada.',
            'corrige_inspeccion_id' => $original,
        ]);

        $this->assertSame(2, DB::table('inspecciones')->count());
        $this->assertSame($original, (int) DB::table('inspecciones')->where('id', $correction)->value('corrige_inspeccion_id'));
    }

    public function test_the_result_column_rejects_values_outside_the_domain_on_postgresql(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('El CHECK de dominio se define solo en PostgreSQL; en SQLite lo cubren Form Requests y tests.');
        }

        $inspector = Usuario::factory()->create();
        $reader = Usuario::factory()->create();
        $ejemplar = Ejemplar::factory()->create();
        $reading = $this->reading($reader->id, $inspector->id, $ejemplar->id);

        $this->expectException(QueryException::class);

        $this->inspection($reading, $inspector->id, ['resultado' => 'REGULAR']);
    }
}
