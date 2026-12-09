<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\Ejemplar;
use App\Models\Inspeccion;
use App\Models\Lectura;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\ServicioInspecciones;
use App\Services\ServicioLecturas;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolPermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ServicioInspeccionesTest extends TestCase
{
    use RefreshDatabase;

    private ServicioInspecciones $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolSeeder::class);
        $this->seed(PermisoSeeder::class);
        $this->seed(RolPermisoSeeder::class);

        $this->service = app(ServicioInspecciones::class);
    }

    private function userWithRole(string $roleKey): Usuario
    {
        return Usuario::factory()->create([
            'rol_id' => Rol::porClave($roleKey)->id,
        ]);
    }

    private function activeReading(): Lectura
    {
        return Lectura::factory()->create();
    }

    public function test_inspect_creates_the_inspection_and_seals_the_reading(): void
    {
        $reading = $this->activeReading();
        $inspector = $this->userWithRole('bibliotecario');

        $inspection = $this->service->inspeccionar(
            $reading,
            $inspector,
            Inspeccion::RESULTADO_BUENAS_CONDICIONES,
            'Sin novedades.'
        );

        $reading->refresh();
        $inspection->refresh();

        // Ambos valores se comparan tras leerlos de la base: PostgreSQL
        // trunca a segundos y la instancia en memoria conserva microsegundos.
        $this->assertTrue($reading->finalizada_en->equalTo($inspection->inspeccionada_en));
        $this->assertFalse($reading->estaActiva());
        $this->assertDatabaseHas('inspecciones', [
            'id' => $inspection->id,
            'lectura_id' => $reading->id,
            'inspeccionado_por_id' => $inspector->id,
            'corrige_inspeccion_id' => null,
        ]);
    }

    public function test_a_finalized_reading_cannot_be_inspected_again(): void
    {
        $reading = $this->activeReading();
        $inspector = $this->userWithRole('bibliotecario');

        $this->service->inspeccionar($reading, $inspector, Inspeccion::RESULTADO_BUENAS_CONDICIONES, null);

        $this->expectException(ExcepcionReglaNegocio::class);

        $this->service->inspeccionar($reading->refresh(), $inspector, Inspeccion::RESULTADO_CON_DANOS, null);
    }

    public function test_reading_service_finalize_delegates_to_the_inspection(): void
    {
        $reading = $this->activeReading();
        $actor = $this->userWithRole('bibliotecario');

        $finalized = app(ServicioLecturas::class)->finalizar($reading, $actor, [
            'resultado' => Inspeccion::RESULTADO_CON_DANOS,
            'observaciones' => 'Marca de humedad.',
        ]);

        $this->assertFalse($finalized->estaActiva());
        $this->assertNotNull($finalized->finalizada_en);
        $this->assertSame(1, $finalized->inspecciones()->count());
        $this->assertSame(Inspeccion::RESULTADO_CON_DANOS, $finalized->inspecciones()->first()->resultado);
    }

    public function test_a_failed_inspection_does_not_finalize_the_reading(): void
    {
        $reading = $this->activeReading();
        $actor = $this->userWithRole('bibliotecario');

        try {
            app(ServicioLecturas::class)->finalizar($reading, $actor, ['resultado' => 'REGULAR']);
            $this->fail('Se esperaba el rechazo del resultado inválido.');
        } catch (ExcepcionReglaNegocio $exception) {
            $this->assertSame('resultado', $exception->campo);
        }

        $reading->refresh();

        $this->assertTrue($reading->estaActiva());
        $this->assertNull($reading->finalizada_en);
        $this->assertSame(0, $reading->inspecciones()->count());
    }

    public function test_correct_adds_a_correction_of_the_same_reading_and_keeps_it_finalized(): void
    {
        $reading = $this->activeReading();
        $inspector = $this->userWithRole('bibliotecario');

        $original = $this->service->inspeccionar($reading, $inspector, Inspeccion::RESULTADO_CON_DANOS, 'Daño detectado.');
        $reading->refresh();
        $finalizedAt = $reading->finalizada_en;

        $correction = $this->service->corregir($original, $inspector, Inspeccion::RESULTADO_BUENAS_CONDICIONES, 'Se verificó mejor.');

        $reading->refresh();

        $this->assertSame($reading->id, $correction->lectura_id);
        $this->assertSame($original->id, $correction->corrige_inspeccion_id);
        $this->assertTrue($reading->finalizada_en->equalTo($finalizedAt));
        $this->assertSame(2, $reading->inspecciones()->count());
    }

    public function test_an_inspection_can_only_be_corrected_once(): void
    {
        $reading = $this->activeReading();
        $inspector = $this->userWithRole('bibliotecario');
        $original = $this->service->inspeccionar($reading, $inspector, Inspeccion::RESULTADO_CON_DANOS, null);

        $this->service->corregir($original, $inspector, Inspeccion::RESULTADO_BUENAS_CONDICIONES, null);

        $this->expectException(ExcepcionReglaNegocio::class);

        $this->service->corregir($original->refresh(), $inspector, Inspeccion::RESULTADO_CON_DANOS, null);
    }

    public function test_a_correction_cannot_be_corrected(): void
    {
        $reading = $this->activeReading();
        $inspector = $this->userWithRole('bibliotecario');
        $original = $this->service->inspeccionar($reading, $inspector, Inspeccion::RESULTADO_CON_DANOS, null);
        $correction = $this->service->corregir($original, $inspector, Inspeccion::RESULTADO_BUENAS_CONDICIONES, null);

        $this->expectException(ExcepcionReglaNegocio::class);

        $this->service->corregir($correction->refresh(), $inspector, Inspeccion::RESULTADO_BUENAS_CONDICIONES, null);
    }

    public function test_an_invalid_result_is_rejected(): void
    {
        $this->expectException(ExcepcionReglaNegocio::class);

        $this->service->inspeccionar($this->activeReading(), $this->userWithRole('bibliotecario'), 'REGULAR', null);
    }

    public function test_a_librarian_cannot_inspect_a_restricted_copy(): void
    {
        $reading = Lectura::factory()
            ->paraEjemplar(Ejemplar::factory()->restringido()->create())
            ->create();

        $this->expectException(HttpException::class);

        $this->service->inspeccionar($reading, $this->userWithRole('bibliotecario'), Inspeccion::RESULTADO_BUENAS_CONDICIONES, null);
    }

    public function test_the_director_can_inspect_a_restricted_copy(): void
    {
        $reading = Lectura::factory()
            ->paraEjemplar(Ejemplar::factory()->restringido()->create())
            ->create();

        $inspection = $this->service->inspeccionar(
            $reading,
            $this->userWithRole('director'),
            Inspeccion::RESULTADO_CON_DANOS,
            'Desgaste en el lomo.'
        );

        $this->assertSame(Inspeccion::RESULTADO_CON_DANOS, $inspection->resultado);
        $this->assertFalse($reading->refresh()->estaActiva());
    }

    public function test_inspection_is_audited(): void
    {
        $reading = $this->activeReading();
        $inspector = $this->userWithRole('bibliotecario');

        $inspection = $this->service->inspeccionar($reading, $inspector, Inspeccion::RESULTADO_BUENAS_CONDICIONES, null);

        $activity = Activity::query()
            ->where('subject_type', Lectura::class)
            ->where('subject_id', $reading->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($activity);
        $this->assertSame($inspector->id, $activity->causer_id);
        $this->assertSame($inspection->id, $activity->properties['inspeccion_id']);
    }
}
