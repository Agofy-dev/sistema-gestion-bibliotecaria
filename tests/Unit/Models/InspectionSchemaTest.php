<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\BookCopy;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * F4-T2 · Contrato de esquema de `inspections`.
 *
 * La corrección única y la pertenencia a la misma lectura se prueban con
 * inserciones directas: son garantías del motor, no del servicio.
 */
class InspectionSchemaTest extends TestCase
{
    use RefreshDatabase;

    private function reading(int $readerId, int $registeredById, int $copyId): int
    {
        return (int) DB::table('readings')->insertGetId([
            'reader_user_id' => $readerId,
            'book_copy_id' => $copyId,
            'registered_by_user_id' => $registeredById,
            'started_at' => now(),
            'finalized_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function inspection(int $readingId, int $inspectorId, array $overrides = []): int
    {
        return (int) DB::table('inspections')->insertGetId(array_merge([
            'reading_id' => $readingId,
            'inspected_by_user_id' => $inspectorId,
            'inspected_at' => now(),
            'result' => 'BUENAS_CONDICIONES',
            'observations' => null,
            'corrects_inspection_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    public function test_inspections_table_has_the_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('inspections'));

        foreach ([
            'id',
            'reading_id',
            'inspected_by_user_id',
            'inspected_at',
            'result',
            'observations',
            'corrects_inspection_id',
            'created_at',
            'updated_at',
        ] as $column) {
            $this->assertTrue(Schema::hasColumn('inspections', $column), "Falta la columna {$column}.");
        }
    }

    public function test_a_correction_cannot_point_to_an_inspection_of_another_reading(): void
    {
        $inspector = User::factory()->create();
        $reader = User::factory()->create();
        $firstCopy = BookCopy::factory()->create();
        $secondCopy = BookCopy::factory()->create();

        $firstReading = $this->reading($reader->id, $inspector->id, $firstCopy->id);
        $secondReading = $this->reading(User::factory()->create()->id, $inspector->id, $secondCopy->id);

        $original = $this->inspection($firstReading, $inspector->id);

        $this->expectException(QueryException::class);

        $this->inspection($secondReading, $inspector->id, [
            'corrects_inspection_id' => $original,
        ]);
    }

    public function test_an_inspection_can_only_be_corrected_once(): void
    {
        $inspector = User::factory()->create();
        $reader = User::factory()->create();
        $copy = BookCopy::factory()->create();
        $reading = $this->reading($reader->id, $inspector->id, $copy->id);

        $original = $this->inspection($reading, $inspector->id);

        $this->inspection($reading, $inspector->id, [
            'result' => 'CON_DAÑOS',
            'corrects_inspection_id' => $original,
        ]);

        $this->expectException(QueryException::class);

        $this->inspection($reading, $inspector->id, [
            'corrects_inspection_id' => $original,
        ]);
    }

    public function test_a_correction_of_the_same_reading_is_accepted(): void
    {
        $inspector = User::factory()->create();
        $reader = User::factory()->create();
        $copy = BookCopy::factory()->create();
        $reading = $this->reading($reader->id, $inspector->id, $copy->id);

        $original = $this->inspection($reading, $inspector->id);

        $correction = $this->inspection($reading, $inspector->id, [
            'result' => 'CON_DAÑOS',
            'observations' => 'Se detectó humedad en la portada.',
            'corrects_inspection_id' => $original,
        ]);

        $this->assertSame(2, DB::table('inspections')->count());
        $this->assertSame($original, (int) DB::table('inspections')->where('id', $correction)->value('corrects_inspection_id'));
    }

    public function test_the_result_column_rejects_values_outside_the_domain_on_postgresql(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('El CHECK de dominio se define solo en PostgreSQL; en SQLite lo cubren Form Requests y tests.');
        }

        $inspector = User::factory()->create();
        $reader = User::factory()->create();
        $copy = BookCopy::factory()->create();
        $reading = $this->reading($reader->id, $inspector->id, $copy->id);

        $this->expectException(QueryException::class);

        $this->inspection($reading, $inspector->id, ['result' => 'REGULAR']);
    }
}
