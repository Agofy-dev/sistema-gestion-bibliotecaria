<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Reportes;

use App\Models\Ejemplar;
use App\Models\Donacion;
use App\Models\Donante;
use App\Models\Incidencia;
use App\Models\Lectura;
use App\Models\Sancion;
use App\Models\Usuario;
use App\Services\Reportes\FormateadorReporte;
use App\Services\Reportes\GeneradorReportes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * F8 · El generador consulta el dominio y delega el formato.
 */
class GeneradorReportesTest extends TestCase
{
    use RefreshDatabase;

    public function test_los_cuatro_tipos_iniciales_consultan_y_delegan(): void
    {
        $reader = Usuario::factory()->create();
        $ejemplar = Ejemplar::factory()->create();
        $reading = Lectura::factory()->finalizada()->create([
            'lector_id' => $reader->id,
            'ejemplar_id' => $ejemplar->id,
        ]);
        $donacion = Donacion::factory()->aceptada()->create();
        $incident = Incidencia::factory()->sancionada()->create(['lector_id' => $reader->id]);
        $sanction = Sancion::factory()->paraIncidencia($incident)->create();

        $generador = new GeneradorReportes;

        foreach ([
            GeneradorReportes::TIPO_LECTURAS,
            GeneradorReportes::TIPO_INVENTARIO,
            GeneradorReportes::TIPO_DONACIONES,
            GeneradorReportes::TIPO_SANCIONES,
        ] as $tipo) {
            $formateador = new FakeFormateador;
            $path = $generador->generar($tipo, [], $formateador);

            $this->assertFileExists($path);
            $this->assertSame($tipo, $formateador->datos['tipo']);
            $this->assertNotEmpty($formateador->datos['columnas']);
            $this->assertNotEmpty($formateador->datos['filas']);

            @unlink($path);
        }

        $this->assertSame($reading->id, $generador->datos(GeneradorReportes::TIPO_LECTURAS, [])['filas'][0]['id']);
        $this->assertSame($donacion->id, $generador->datos(GeneradorReportes::TIPO_DONACIONES, [])['filas'][0]['id']);
        $this->assertSame($sanction->id, $generador->datos(GeneradorReportes::TIPO_SANCIONES, [])['filas'][0]['id']);
    }

    public function test_filtra_lecturas_por_estado_y_rango_de_fechas(): void
    {
        $active = Lectura::factory()->create(['iniciada_en' => now()]);
        Lectura::factory()->finalizada()->create(['iniciada_en' => now()->subMonth()]);

        $generador = new GeneradorReportes;

        $activas = $generador->datos(GeneradorReportes::TIPO_LECTURAS, ['estado' => 'en_sala']);
        $this->assertCount(1, $activas['filas']);
        $this->assertSame($active->id, $activas['filas'][0]['id']);

        $recientes = $generador->datos(GeneradorReportes::TIPO_LECTURAS, [
            'desde' => now()->subWeek()->toDateString(),
        ]);
        $this->assertCount(1, $recientes['filas']);

        $antiguas = $generador->datos(GeneradorReportes::TIPO_LECTURAS, [
            'hasta' => now()->subWeek()->toDateString(),
        ]);
        $this->assertCount(1, $antiguas['filas']);
    }

    public function test_inventario_calcula_disponibilidad_sin_consultas_por_fila(): void
    {
        $available = Ejemplar::factory()->create();
        $occupied = Ejemplar::factory()->create();
        $lost = Ejemplar::factory()->perdido()->create();

        Lectura::factory()->create(['ejemplar_id' => $occupied->id]);

        // El número de consultas no depende de la cantidad de ejemplares:
        // disponibilidad y última inspección viajan como subconsultas.
        foreach (range(1, 8) as $ignored) {
            Ejemplar::factory()->create();
        }

        DB::enableQueryLog();
        $datos = (new GeneradorReportes)->datos(GeneradorReportes::TIPO_INVENTARIO, []);
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(4, $queryCount);

        $rows = collect($datos['filas'])->keyBy('id');

        $this->assertSame('Sí', $rows[$available->id]['disponible']);
        $this->assertSame('No', $rows[$occupied->id]['disponible']);
        $this->assertSame('Sí', $rows[$occupied->id]['en_sala']);
        $this->assertSame('No', $rows[$lost->id]['disponible']);
        $this->assertSame('No', $rows[$lost->id]['en_sala']);

        $perdidos = (new GeneradorReportes())->datos(GeneradorReportes::TIPO_INVENTARIO, [
            'estado' => Ejemplar::ESTADO_PERDIDO,
        ]);

        $this->assertCount(1, $perdidos['filas']);
        $this->assertSame($lost->id, $perdidos['filas'][0]['id']);
    }

    public function test_filtra_donaciones_por_estado_y_entidad(): void
    {
        $donante = Donante::factory()->create();
        $accepted = Donacion::factory()->aceptada()->create(['donante_id' => $donante->id]);
        Donacion::factory()->recibida()->create();

        $generador = new GeneradorReportes;

        $aceptadas = $generador->datos(GeneradorReportes::TIPO_DONACIONES, ['estado' => Donacion::ESTADO_ACEPTADA]);
        $this->assertCount(1, $aceptadas['filas']);
        $this->assertSame($accepted->id, $aceptadas['filas'][0]['id']);

        $porDonante = $generador->datos(GeneradorReportes::TIPO_DONACIONES, ['entidad' => $donante->id]);
        $this->assertCount(1, $porDonante['filas']);
    }

    public function test_filtra_sanciones_por_lector_y_estado(): void
    {
        $reader = Usuario::factory()->create();
        $other = Usuario::factory()->create();

        Sancion::factory()->create([
            'incidencia_id' => Incidencia::factory()->sancionada()->create(['lector_id' => $reader->id])->id,
        ]);
        Sancion::factory()->levantada()->create([
            'incidencia_id' => Incidencia::factory()->sancionada()->create(['lector_id' => $other->id])->id,
        ]);

        $generador = new GeneradorReportes;

        $vigentes = $generador->datos(GeneradorReportes::TIPO_SANCIONES, ['estado' => Sancion::ESTADO_VIGENTE]);
        $this->assertCount(1, $vigentes['filas']);
        $this->assertSame($reader->nombre_completo, $vigentes['filas'][0]['lector']);

        $delLector = $generador->datos(GeneradorReportes::TIPO_SANCIONES, ['entidad' => $reader->id]);
        $this->assertCount(1, $delLector['filas']);
    }

    public function test_un_tipo_desconocido_falla(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new GeneradorReportes)->datos('desconocido', []);
    }
}

/**
 * Formateador de prueba: guarda los datos recibidos y devuelve un archivo real.
 */
final class FakeFormateador implements FormateadorReporte
{
    /** @var array<string, mixed> */
    public array $datos = [];

    public function formatear(array $datos): string
    {
        $this->datos = $datos;

        $path = tempnam(sys_get_temp_dir(), 'reporte-fake-');
        file_put_contents($path, 'reporte');

        return $path;
    }
}
