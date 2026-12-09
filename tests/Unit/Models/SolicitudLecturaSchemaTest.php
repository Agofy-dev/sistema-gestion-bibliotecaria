<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Ejemplar;
use App\Models\SolicitudLectura;
use App\Models\Usuario;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Frente 4 · Contrato de esquema de `solicitudes_lectura`.
 *
 * El índice único parcial se prueba insertando directamente en la base de
 * datos: impedir dos solicitudes activas del mismo lector y ejemplar debe
 * fallar en el motor, no solo en el servicio.
 */
class SolicitudLecturaSchemaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function insertSolicitud(array $overrides = []): void
    {
        $lector = Usuario::factory()->create();
        $ejemplar = Ejemplar::factory()->create();

        DB::table('solicitudes_lectura')->insert(array_merge([
            'lector_id' => $lector->id,
            'libro_id' => $ejemplar->libro_id,
            'ejemplar_id' => $ejemplar->id,
            'estado' => SolicitudLectura::ESTADO_EN_REVISION,
            'motivo_rechazo' => null,
            'revisado_por_id' => null,
            'revisada_en' => null,
            'entregada_en' => null,
            'lectura_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    public function test_the_table_has_the_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('solicitudes_lectura'));

        foreach ([
            'id',
            'lector_id',
            'libro_id',
            'ejemplar_id',
            'estado',
            'motivo_rechazo',
            'revisado_por_id',
            'revisada_en',
            'entregada_en',
            'lectura_id',
            'created_at',
            'updated_at',
        ] as $column) {
            $this->assertTrue(
                Schema::hasColumn('solicitudes_lectura', $column),
                "Falta la columna {$column}."
            );
        }

        foreach (['fecha', 'titulo', 'cota', 'aprobada_en', 'devuelta_en'] as $forbidden) {
            $this->assertFalse(
                Schema::hasColumn('solicitudes_lectura', $forbidden),
                "La columna {$forbidden} no debe existir."
            );
        }
    }

    public function test_the_default_state_is_en_revision(): void
    {
        $lector = Usuario::factory()->create();
        $ejemplar = Ejemplar::factory()->create();

        DB::table('solicitudes_lectura')->insert([
            'lector_id' => $lector->id,
            'libro_id' => $ejemplar->libro_id,
            'ejemplar_id' => $ejemplar->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSame(
            SolicitudLectura::ESTADO_EN_REVISION,
            DB::table('solicitudes_lectura')->value('estado')
        );
    }

    public function test_the_indexes_exist(): void
    {
        $names = collect(Schema::getIndexes('solicitudes_lectura'))->pluck('name')->all();

        $this->assertContains('solicitudes_lectura_estado_index', $names);
        $this->assertContains('solicitudes_lectura_lector_id_index', $names);
        $this->assertContains('solicitudes_lectura_libro_id_index', $names);
        $this->assertContains('solicitudes_lectura_ejemplar_id_index', $names);
        $this->assertContains('solicitudes_lectura_lector_estado_index', $names);
    }

    public function test_the_partial_unique_index_exists(): void
    {
        $unique = collect(Schema::getIndexes('solicitudes_lectura'))
            ->firstWhere('name', 'solicitudes_lectura_activa');

        $this->assertNotNull($unique, 'Falta el índice único parcial de solicitudes activas.');
        $this->assertTrue((bool) $unique['unique'], 'El índice debe ser único.');
        $this->assertSame(['lector_id', 'ejemplar_id'], array_values($unique['columns']));
    }

    public function test_two_active_solicitudes_of_the_same_reader_and_copy_are_rejected(): void
    {
        $lector = Usuario::factory()->create();
        $ejemplar = Ejemplar::factory()->create();

        $this->insertSolicitud([
            'lector_id' => $lector->id,
            'libro_id' => $ejemplar->libro_id,
            'ejemplar_id' => $ejemplar->id,
        ]);

        $this->expectException(QueryException::class);

        $this->insertSolicitud([
            'lector_id' => $lector->id,
            'libro_id' => $ejemplar->libro_id,
            'ejemplar_id' => $ejemplar->id,
            'estado' => SolicitudLectura::ESTADO_APROBADA,
        ]);
    }

    public function test_a_rejected_or_delivered_request_does_not_block_a_new_one(): void
    {
        $lector = Usuario::factory()->create();
        $ejemplar = Ejemplar::factory()->create();

        foreach ([
            SolicitudLectura::ESTADO_RECHAZADA,
            SolicitudLectura::ESTADO_ENTREGADA,
        ] as $estado) {
            $this->insertSolicitud([
                'lector_id' => $lector->id,
                'libro_id' => $ejemplar->libro_id,
                'ejemplar_id' => $ejemplar->id,
                'estado' => $estado,
            ]);
        }

        $this->insertSolicitud([
            'lector_id' => $lector->id,
            'libro_id' => $ejemplar->libro_id,
            'ejemplar_id' => $ejemplar->id,
        ]);

        $this->assertSame(3, DB::table('solicitudes_lectura')->count());
    }

    public function test_the_same_reader_may_have_active_requests_for_different_copies(): void
    {
        $lector = Usuario::factory()->create();

        foreach ([1, 2, 3] as $sequence) {
            $ejemplar = Ejemplar::factory()->create();

            $this->insertSolicitud([
                'lector_id' => $lector->id,
                'libro_id' => $ejemplar->libro_id,
                'ejemplar_id' => $ejemplar->id,
            ]);
        }

        $this->assertSame(3, DB::table('solicitudes_lectura')->count());
    }

    public function test_the_scopes_partition_the_states(): void
    {
        SolicitudLectura::factory()->enRevision()->create();
        SolicitudLectura::factory()->aprobada()->create();
        SolicitudLectura::factory()->rechazada()->create();

        $entregada = SolicitudLectura::factory()->create([
            'estado' => SolicitudLectura::ESTADO_ENTREGADA,
            'entregada_en' => now(),
        ]);

        $this->assertNotNull($entregada->entregada_en);

        $this->assertSame(1, SolicitudLectura::enRevision()->count());
        $this->assertSame(1, SolicitudLectura::aprobadas()->count());
        $this->assertSame(1, SolicitudLectura::rechazadas()->count());
        $this->assertSame(1, SolicitudLectura::entregadas()->count());
        $this->assertSame(2, SolicitudLectura::activas()->count());
    }

    public function test_the_helpers_describe_the_state(): void
    {
        $enRevision = SolicitudLectura::factory()->enRevision()->create();
        $aprobada = SolicitudLectura::factory()->aprobada()->create();
        $rechazada = SolicitudLectura::factory()->rechazada()->create();

        $this->assertTrue($enRevision->estaActiva());
        $this->assertTrue($enRevision->estaEnRevision());
        $this->assertTrue($enRevision->puedeRevisarse());

        $this->assertTrue($aprobada->estaActiva());
        $this->assertFalse($aprobada->estaEnRevision());
        $this->assertFalse($aprobada->puedeRevisarse());

        $this->assertFalse($rechazada->estaActiva());
        $this->assertTrue($rechazada->estaRechazada());

        $this->assertSame('En revisión', $enRevision->etiquetaEstado());
        $this->assertSame('Aprobada', $aprobada->etiquetaEstado());
        $this->assertSame('Rechazada', $rechazada->etiquetaEstado());
        $this->assertSame('Entregada', SolicitudLectura::ESTADOS[SolicitudLectura::ESTADO_ENTREGADA]);
    }
}
