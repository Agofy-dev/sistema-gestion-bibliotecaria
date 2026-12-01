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
 * F4-T1 · Contrato de esquema de `readings`.
 *
 * Los índices únicos parciales se prueban insertando directamente en la base
 * de datos: la regla RN-02 debe fallar en el motor, no solo en el servicio.
 */
class ReadingSchemaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{reader: Usuario, registeredBy: Usuario, copy: Ejemplar}
     */
    private function fixtures(): array
    {
        $reader = Usuario::factory()->create();
        $registeredBy = Usuario::factory()->create();
        $ejemplar = Ejemplar::factory()->create();

        return compact('reader', 'registeredBy', 'ejemplar');
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function insertReading(array $overrides = []): void
    {
        $reader = Usuario::factory()->create();
        $registeredBy = Usuario::factory()->create();
        $ejemplar = Ejemplar::factory()->create();

        DB::table('lecturas')->insert(array_merge([
            'lector_id' => $reader->id,
            'ejemplar_id' => $ejemplar->id,
            'registrado_por_id' => $registeredBy->id,
            'iniciada_en' => now(),
            'finalizada_en' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    public function test_readings_table_has_the_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('lecturas'));

        foreach ([
            'id',
            'lector_id',
            'ejemplar_id',
            'registrado_por_id',
            'iniciada_en',
            'finalizada_en',
            'created_at',
            'updated_at',
        ] as $column) {
            $this->assertTrue(Schema::hasColumn('lecturas', $column), "Falta la columna {$column}.");
        }

        foreach (['code', 'reading_desk', 'due_date', 'return_date'] as $forbidden) {
            $this->assertFalse(Schema::hasColumn('lecturas', $forbidden), "La columna {$forbidden} no debe existir.");
        }
    }

    public function test_two_active_readings_of_the_same_reader_are_rejected_by_the_database(): void
    {
        $fixtures = $this->fixtures();

        $this->insertReading([
            'lector_id' => $fixtures['reader']->id,
            'ejemplar_id' => $fixtures['ejemplar']->id,
        ]);

        $otherCopy = Ejemplar::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('lecturas')->insert([
            'lector_id' => $fixtures['reader']->id,
            'ejemplar_id' => $otherCopy->id,
            'registrado_por_id' => $fixtures['registeredBy']->id,
            'iniciada_en' => now(),
            'finalizada_en' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_two_active_readings_of_the_same_copy_are_rejected_by_the_database(): void
    {
        $fixtures = $this->fixtures();

        $this->insertReading([
            'lector_id' => $fixtures['reader']->id,
            'ejemplar_id' => $fixtures['ejemplar']->id,
        ]);

        $otherReader = Usuario::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('lecturas')->insert([
            'lector_id' => $otherReader->id,
            'ejemplar_id' => $fixtures['ejemplar']->id,
            'registrado_por_id' => $fixtures['registeredBy']->id,
            'iniciada_en' => now(),
            'finalizada_en' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_finalized_readings_do_not_collide_with_the_partial_indexes(): void
    {
        $fixtures = $this->fixtures();

        foreach ([1, 2, 3] as $sequence) {
            DB::table('lecturas')->insert([
                'lector_id' => $fixtures['reader']->id,
                'ejemplar_id' => $fixtures['ejemplar']->id,
                'registrado_por_id' => $fixtures['registeredBy']->id,
                'iniciada_en' => now()->subDays($sequence),
                'finalizada_en' => now()->subDays($sequence)->addHour(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->assertSame(3, DB::table('lecturas')->count());

        // Una lectura activa posterior sí se admite porque las anteriores
        // están finalizadas.
        DB::table('lecturas')->insert([
            'lector_id' => $fixtures['reader']->id,
            'ejemplar_id' => $fixtures['ejemplar']->id,
            'registrado_por_id' => $fixtures['registeredBy']->id,
            'iniciada_en' => now(),
            'finalizada_en' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSame(4, DB::table('lecturas')->count());
    }

    public function test_the_id_and_ejemplar_pair_is_unique(): void
    {
        $unique = collect(Schema::getIndexes('lecturas'))
            ->firstWhere('name', 'lecturas_id_ejemplar_unique');

        $this->assertNotNull($unique, 'Falta el índice UNIQUE (id, ejemplar_id) que necesita incidencias.');
        $this->assertTrue((bool) $unique['unique'], 'El índice (id, ejemplar_id) debe ser único.');
        $this->assertSame(['id', 'ejemplar_id'], array_values($unique['columns']));
    }

    public function test_the_partial_unique_indexes_exist(): void
    {
        $names = collect(Schema::getIndexes('lecturas'))->pluck('name')->all();

        $this->assertContains('lecturas_lector_activa', $names);
        $this->assertContains('lecturas_ejemplar_activo', $names);
    }
}
