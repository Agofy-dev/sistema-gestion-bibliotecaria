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
 * F4-T1 · Contrato de esquema de `readings`.
 *
 * Los índices únicos parciales se prueban insertando directamente en la base
 * de datos: la regla RN-02 debe fallar en el motor, no solo en el servicio.
 */
class ReadingSchemaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{reader: User, registeredBy: User, copy: BookCopy}
     */
    private function fixtures(): array
    {
        $reader = User::factory()->create();
        $registeredBy = User::factory()->create();
        $copy = BookCopy::factory()->create();

        return compact('reader', 'registeredBy', 'copy');
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function insertReading(array $overrides = []): void
    {
        $reader = User::factory()->create();
        $registeredBy = User::factory()->create();
        $copy = BookCopy::factory()->create();

        DB::table('readings')->insert(array_merge([
            'reader_user_id' => $reader->id,
            'book_copy_id' => $copy->id,
            'registered_by_user_id' => $registeredBy->id,
            'started_at' => now(),
            'finalized_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    public function test_readings_table_has_the_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('readings'));

        foreach ([
            'id',
            'reader_user_id',
            'book_copy_id',
            'registered_by_user_id',
            'started_at',
            'finalized_at',
            'created_at',
            'updated_at',
        ] as $column) {
            $this->assertTrue(Schema::hasColumn('readings', $column), "Falta la columna {$column}.");
        }

        foreach (['code', 'reading_desk', 'due_date', 'return_date'] as $forbidden) {
            $this->assertFalse(Schema::hasColumn('readings', $forbidden), "La columna {$forbidden} no debe existir.");
        }
    }

    public function test_two_active_readings_of_the_same_reader_are_rejected_by_the_database(): void
    {
        $fixtures = $this->fixtures();

        $this->insertReading([
            'reader_user_id' => $fixtures['reader']->id,
            'book_copy_id' => $fixtures['copy']->id,
        ]);

        $otherCopy = BookCopy::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('readings')->insert([
            'reader_user_id' => $fixtures['reader']->id,
            'book_copy_id' => $otherCopy->id,
            'registered_by_user_id' => $fixtures['registeredBy']->id,
            'started_at' => now(),
            'finalized_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_two_active_readings_of_the_same_copy_are_rejected_by_the_database(): void
    {
        $fixtures = $this->fixtures();

        $this->insertReading([
            'reader_user_id' => $fixtures['reader']->id,
            'book_copy_id' => $fixtures['copy']->id,
        ]);

        $otherReader = User::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('readings')->insert([
            'reader_user_id' => $otherReader->id,
            'book_copy_id' => $fixtures['copy']->id,
            'registered_by_user_id' => $fixtures['registeredBy']->id,
            'started_at' => now(),
            'finalized_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_finalized_readings_do_not_collide_with_the_partial_indexes(): void
    {
        $fixtures = $this->fixtures();

        foreach ([1, 2, 3] as $sequence) {
            DB::table('readings')->insert([
                'reader_user_id' => $fixtures['reader']->id,
                'book_copy_id' => $fixtures['copy']->id,
                'registered_by_user_id' => $fixtures['registeredBy']->id,
                'started_at' => now()->subDays($sequence),
                'finalized_at' => now()->subDays($sequence)->addHour(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->assertSame(3, DB::table('readings')->count());

        // Una lectura activa posterior sí se admite porque las anteriores
        // están finalizadas.
        DB::table('readings')->insert([
            'reader_user_id' => $fixtures['reader']->id,
            'book_copy_id' => $fixtures['copy']->id,
            'registered_by_user_id' => $fixtures['registeredBy']->id,
            'started_at' => now(),
            'finalized_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSame(4, DB::table('readings')->count());
    }

    public function test_the_id_and_book_copy_pair_is_unique(): void
    {
        $unique = collect(Schema::getIndexes('readings'))
            ->firstWhere('name', 'readings_id_book_copy_unique');

        $this->assertNotNull($unique, 'Falta el índice UNIQUE (id, book_copy_id) que necesita incidents.');
        $this->assertTrue((bool) $unique['unique'], 'El índice (id, book_copy_id) debe ser único.');
        $this->assertSame(['id', 'book_copy_id'], array_values($unique['columns']));
    }

    public function test_the_partial_unique_indexes_exist(): void
    {
        $names = collect(Schema::getIndexes('readings'))->pluck('name')->all();

        $this->assertContains('readings_active_reader', $names);
        $this->assertContains('readings_active_copy', $names);
    }
}
