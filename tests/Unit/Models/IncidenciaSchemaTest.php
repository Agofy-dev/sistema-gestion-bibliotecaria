<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Ejemplar;
use App\Models\Lectura;
use App\Models\Usuario;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * F5-T1 · Contrato de esquema de `incidencias`.
 *
 * La coherencia entre lectura y ejemplar se exige en el motor mediante la FK
 * compuesta `(lectura_id, ejemplar_id)`; la incidencia sin lectura es válida.
 */
class IncidenciaSchemaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function incidentAttributes(array $overrides = []): array
    {
        return array_merge([
            'lector_id' => Usuario::factory()->create()->id,
            'registrado_por_id' => Usuario::factory()->create()->id,
            'ocurrida_en' => now(),
            'descripcion' => 'Hecho registrado por el Director.',
            'observaciones' => null,
            'lectura_id' => null,
            'ejemplar_id' => null,
            'estado' => 'PENDIENTE',
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides);
    }

    public function test_tabla_incidencias_tiene_las_columnas_esperadas(): void
    {
        $this->assertTrue(Schema::hasTable('incidencias'));

        foreach ([
            'id',
            'lector_id',
            'registrado_por_id',
            'ocurrida_en',
            'descripcion',
            'observaciones',
            'lectura_id',
            'ejemplar_id',
            'estado',
            'created_at',
            'updated_at',
        ] as $column) {
            $this->assertTrue(Schema::hasColumn('incidencias', $column), "Falta la columna {$column}.");
        }

        foreach (['sancion_id', 'gravedad', 'tipo_medida', 'monto'] as $forbidden) {
            $this->assertFalse(Schema::hasColumn('incidencias', $forbidden), "La columna {$forbidden} no debe existir.");
        }
    }

    public function test_an_incident_without_reading_or_copy_is_valid(): void
    {
        DB::table('incidencias')->insert($this->incidentAttributes());

        $this->assertSame(1, DB::table('incidencias')->count());
        $this->assertSame('PENDIENTE', DB::table('incidencias')->value('estado'));
    }

    public function test_an_incoherent_reading_and_copy_pair_is_rejected(): void
    {
        $reader = Usuario::factory()->create();
        $director = Usuario::factory()->create();
        $readingCopy = Ejemplar::factory()->create();
        $otherCopy = Ejemplar::factory()->create();

        $reading = Lectura::factory()->create([
            'lector_id' => $reader->id,
            'ejemplar_id' => $readingCopy->id,
            'registrado_por_id' => $director->id,
        ]);

        $this->expectException(QueryException::class);

        DB::table('incidencias')->insert($this->incidentAttributes([
            'lector_id' => $reader->id,
            'registrado_por_id' => $director->id,
            'lectura_id' => $reading->id,
            'ejemplar_id' => $otherCopy->id,
        ]));
    }

    public function test_a_coherent_reading_and_copy_pair_is_accepted(): void
    {
        $reader = Usuario::factory()->create();
        $director = Usuario::factory()->create();
        $ejemplar = Ejemplar::factory()->create();

        $reading = Lectura::factory()->create([
            'lector_id' => $reader->id,
            'ejemplar_id' => $ejemplar->id,
            'registrado_por_id' => $director->id,
        ]);

        DB::table('incidencias')->insert($this->incidentAttributes([
            'lector_id' => $reader->id,
            'registrado_por_id' => $director->id,
            'lectura_id' => $reading->id,
            'ejemplar_id' => $ejemplar->id,
        ]));

        $this->assertSame(1, DB::table('incidencias')->count());
    }
}
