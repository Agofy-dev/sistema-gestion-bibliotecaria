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
 * F4-T1 · Contrato de esquema de `lecturas`.
 *
 * El índice único parcial del ejemplar se prueba insertando directamente en la
 * base de datos: la regla RN-02 debe fallar en el motor, no solo en el
 * servicio. El índice del lector dejó de ser único en el Frente 5 porque el
 * límite es de tres lecturas activas y se valida en el servicio. Frente 5B
 * agrega las columnas de pausa, reserva y devolución solicitada.
 */
class LecturaSchemaTest extends TestCase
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
            'pausada_en',
            'motivo_pausa',
            'reserva_vence_en',
            'devolucion_solicitada_en',
            'created_at',
            'updated_at',
        ] as $column) {
            $this->assertTrue(Schema::hasColumn('lecturas', $column), "Falta la columna {$column}.");
        }

        foreach (['code', 'reading_desk', 'due_date', 'return_date'] as $forbidden) {
            $this->assertFalse(Schema::hasColumn('lecturas', $forbidden), "La columna {$forbidden} no debe existir.");
        }
    }

    public function test_the_reader_active_index_is_partial_but_not_unique(): void
    {
        $indice = collect(Schema::getIndexes('lecturas'))
            ->firstWhere('name', 'lecturas_lector_activa');

        $this->assertNotNull($indice, 'Falta el índice parcial lecturas_lector_activa.');
        $this->assertFalse((bool) $indice['unique'], 'El índice del lector ya no debe ser único (límite de 3).');
        $this->assertSame(['lector_id'], array_values($indice['columns']));
    }

    public function test_three_active_readings_of_the_same_reader_are_accepted(): void
    {
        $fixtures = $this->fixtures();

        for ($secuencia = 1; $secuencia <= 3; $secuencia++) {
            DB::table('lecturas')->insert([
                'lector_id' => $fixtures['reader']->id,
                'ejemplar_id' => Ejemplar::factory()->create()->id,
                'registrado_por_id' => $fixtures['registeredBy']->id,
                'iniciada_en' => now(),
                'finalizada_en' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->assertSame(
            3,
            DB::table('lecturas')->where('lector_id', $fixtures['reader']->id)->whereNull('finalizada_en')->count()
        );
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

    public function test_the_partial_indexes_have_the_expected_uniqueness(): void
    {
        $indices = collect(Schema::getIndexes('lecturas'))->keyBy('name');

        $this->assertTrue(
            (bool) $indices['lecturas_ejemplar_activo']['unique'],
            'El índice del ejemplar debe seguir siendo único.'
        );
        $this->assertFalse(
            (bool) $indices['lecturas_lector_activa']['unique'],
            'El índice del lector debe permitir hasta tres lecturas activas.'
        );
    }

    public function test_the_reserve_partial_index_has_the_expected_shape(): void
    {
        $indice = collect(Schema::getIndexes('lecturas'))
            ->firstWhere('name', 'lecturas_reserva_vence_index');

        $this->assertNotNull($indice, 'Falta el índice parcial lecturas_reserva_vence_index.');
        $this->assertFalse((bool) $indice['unique'], 'El índice de la reserva no debe ser único.');
        $this->assertSame(['reserva_vence_en'], array_values($indice['columns']));
    }
}
