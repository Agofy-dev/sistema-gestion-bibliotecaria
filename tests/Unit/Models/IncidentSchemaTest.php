<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\BookCopy;
use App\Models\Reading;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * F5-T1 · Contrato de esquema de `incidents`.
 *
 * La coherencia entre lectura y ejemplar se exige en el motor mediante la FK
 * compuesta `(reading_id, book_copy_id)`; la incidencia sin lectura es válida.
 */
class IncidentSchemaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function incidentAttributes(array $overrides = []): array
    {
        return array_merge([
            'reader_user_id' => User::factory()->create()->id,
            'registered_by_user_id' => User::factory()->create()->id,
            'occurred_at' => now(),
            'description' => 'Hecho registrado por el Director.',
            'observations' => null,
            'reading_id' => null,
            'book_copy_id' => null,
            'status' => 'PENDIENTE',
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides);
    }

    public function test_incidents_table_has_the_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('incidents'));

        foreach ([
            'id',
            'reader_user_id',
            'registered_by_user_id',
            'occurred_at',
            'description',
            'observations',
            'reading_id',
            'book_copy_id',
            'status',
            'created_at',
            'updated_at',
        ] as $column) {
            $this->assertTrue(Schema::hasColumn('incidents', $column), "Falta la columna {$column}.");
        }

        foreach (['sanction_id', 'severity', 'measure_type', 'amount'] as $forbidden) {
            $this->assertFalse(Schema::hasColumn('incidents', $forbidden), "La columna {$forbidden} no debe existir.");
        }
    }

    public function test_an_incident_without_reading_or_copy_is_valid(): void
    {
        DB::table('incidents')->insert($this->incidentAttributes());

        $this->assertSame(1, DB::table('incidents')->count());
        $this->assertSame('PENDIENTE', DB::table('incidents')->value('status'));
    }

    public function test_an_incoherent_reading_and_copy_pair_is_rejected(): void
    {
        $reader = User::factory()->create();
        $director = User::factory()->create();
        $readingCopy = BookCopy::factory()->create();
        $otherCopy = BookCopy::factory()->create();

        $reading = Reading::factory()->create([
            'reader_user_id' => $reader->id,
            'book_copy_id' => $readingCopy->id,
            'registered_by_user_id' => $director->id,
        ]);

        $this->expectException(QueryException::class);

        DB::table('incidents')->insert($this->incidentAttributes([
            'reader_user_id' => $reader->id,
            'registered_by_user_id' => $director->id,
            'reading_id' => $reading->id,
            'book_copy_id' => $otherCopy->id,
        ]));
    }

    public function test_a_coherent_reading_and_copy_pair_is_accepted(): void
    {
        $reader = User::factory()->create();
        $director = User::factory()->create();
        $copy = BookCopy::factory()->create();

        $reading = Reading::factory()->create([
            'reader_user_id' => $reader->id,
            'book_copy_id' => $copy->id,
            'registered_by_user_id' => $director->id,
        ]);

        DB::table('incidents')->insert($this->incidentAttributes([
            'reader_user_id' => $reader->id,
            'registered_by_user_id' => $director->id,
            'reading_id' => $reading->id,
            'book_copy_id' => $copy->id,
        ]));

        $this->assertSame(1, DB::table('incidents')->count());
    }
}
