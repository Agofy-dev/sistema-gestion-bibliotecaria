<?php

declare(strict_types=1);

namespace Tests\Feature\Circulacion;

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
use Illuminate\Support\Carbon;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Frente 5B · Pausa, reserva y devolución solicitada de una lectura.
 *
 * La pausa y la devolución las gestiona el lector dueño; el cierre definitivo
 * sigue siendo la inspección del Bibliotecario. La reserva de una pausa dura
 * hasta las 16:00 del siguiente día hábil. `phpunit.xml` desactiva la validación
 * de horario; estos tests congelan el reloj con Carbon.
 */
class DevolucionLecturaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolSeeder::class);
        $this->seed(PermisoSeeder::class);
        $this->seed(RolPermisoSeeder::class);
    }

    private function userWithRole(string $roleKey): Usuario
    {
        return Usuario::factory()->create([
            'rol_id' => Rol::porClave($roleKey)->id,
        ]);
    }

    private function momento(string $fechaHora): Carbon
    {
        return Carbon::parse($fechaHora, 'America/Caracas');
    }

    public function test_the_owner_pauses_to_continue_tomorrow_and_reserves_the_copy(): void
    {
        $this->travelTo($this->momento('2026-12-07 10:00:00'));

        $lector = $this->userWithRole('lector');
        $lectura = Lectura::factory()->paraLector($lector)->create();

        $pausada = app(ServicioLecturas::class)->pausar(
            $lectura,
            $lector,
            Lectura::MOTIVO_CONTINUARE_MANANA
        );

        $this->assertTrue($pausada->estaPausada());
        $this->assertNotNull($pausada->pausada_en);
        $this->assertSame(Lectura::MOTIVO_CONTINUARE_MANANA, $pausada->motivo_pausa);
        $this->assertSame('2026-12-08 16:00', $pausada->reserva_vence_en?->format('Y-m-d H:i'));
        $this->assertNull($pausada->devolucion_solicitada_en);

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => Lectura::class,
            'subject_id' => $lectura->id,
            'causer_id' => $lector->id,
            'description' => 'Lectura en sala pausada con reserva del ejemplar (Frente 5B).',
        ]);
    }

    public function test_not_continuing_or_finishing_leaves_the_reading_pending_return(): void
    {
        $lector = $this->userWithRole('lector');
        $servicio = app(ServicioLecturas::class);

        foreach ([Lectura::MOTIVO_NO_SEGUIR, Lectura::MOTIVO_TERMINE] as $motivo) {
            $lectura = Lectura::factory()->paraLector($lector)->create();

            $pendiente = $servicio->pausar($lectura, $lector, $motivo);

            $this->assertTrue($pendiente->enDevolucionPendiente());
            $this->assertNull($pendiente->pausada_en);
            $this->assertNull($pendiente->reserva_vence_en);
            $this->assertNotNull($pendiente->devolucion_solicitada_en);
            $this->assertSame($motivo, $pendiente->motivo_pausa);
        }
    }

    public function test_an_unknown_pause_motive_is_rejected(): void
    {
        $lector = $this->userWithRole('lector');
        $lectura = Lectura::factory()->paraLector($lector)->create();

        try {
            app(ServicioLecturas::class)->pausar($lectura, $lector, 'CUALQUIERA');
            $this->fail('Se esperaba el rechazo de un motivo no permitido.');
        } catch (ExcepcionReglaNegocio $exception) {
            $this->assertSame('motivo_pausa', $exception->campo);
        }

        $this->assertSame(Lectura::ESTADO_ACTIVA, $lectura->refresh()->estado());
    }

    public function test_a_reader_cannot_pause_someone_elses_reading(): void
    {
        $duenio = $this->userWithRole('lector');
        $intruso = $this->userWithRole('lector');
        $lectura = Lectura::factory()->paraLector($duenio)->create();

        try {
            app(ServicioLecturas::class)->pausar($lectura, $intruso, Lectura::MOTIVO_CONTINUARE_MANANA);
            $this->fail('Se esperaba el 403 de la pausa de una lectura ajena.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertSame(Lectura::ESTADO_ACTIVA, $lectura->refresh()->estado());
    }

    public function test_a_reader_cannot_return_someone_elses_reading(): void
    {
        $duenio = $this->userWithRole('lector');
        $intruso = $this->userWithRole('lector');
        $lectura = Lectura::factory()->paraLector($duenio)->create();

        try {
            app(ServicioLecturas::class)->solicitarDevolucion($lectura, $intruso);
            $this->fail('Se esperaba el 403 de la devolución de una lectura ajena.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertSame(Lectura::ESTADO_ACTIVA, $lectura->refresh()->estado());
    }

    public function test_a_paused_reading_can_resume_before_the_reserve_expires(): void
    {
        $this->travelTo($this->momento('2026-12-07 10:00:00'));

        $lector = $this->userWithRole('lector');
        $lectura = Lectura::factory()->paraLector($lector)->create();
        $servicio = app(ServicioLecturas::class);

        $servicio->pausar($lectura, $lector, Lectura::MOTIVO_CONTINUARE_MANANA);

        $this->travelTo($this->momento('2026-12-08 15:59:00'));

        $reanudada = $servicio->reanudar($lectura, $lector);

        $this->assertSame(Lectura::ESTADO_ACTIVA, $reanudada->estado());
        $this->assertNull($reanudada->pausada_en);
        $this->assertNull($reanudada->motivo_pausa);
        $this->assertNull($reanudada->reserva_vence_en);
    }

    public function test_a_paused_reading_cannot_resume_after_the_reserve_expires(): void
    {
        $this->travelTo($this->momento('2026-12-07 10:00:00'));

        $lector = $this->userWithRole('lector');
        $lectura = Lectura::factory()->paraLector($lector)->create();
        $servicio = app(ServicioLecturas::class);

        $servicio->pausar($lectura, $lector, Lectura::MOTIVO_CONTINUARE_MANANA);

        $this->travelTo($this->momento('2026-12-08 16:01:00'));

        try {
            $servicio->reanudar($lectura, $lector);
            $this->fail('Se esperaba el rechazo de la reanudación con la reserva vencida.');
        } catch (ExcepcionReglaNegocio $exception) {
            $this->assertSame('reserva', $exception->campo);
            $this->assertStringContainsString('venció', $exception->getMessage());
            $this->assertStringContainsString('devolución', $exception->getMessage());
        }

        $this->assertTrue($lectura->refresh()->estaPausada());
    }

    public function test_the_owner_requests_the_return_of_an_active_or_paused_reading(): void
    {
        $this->travelTo($this->momento('2026-12-07 10:00:00'));

        $lector = $this->userWithRole('lector');
        $servicio = app(ServicioLecturas::class);

        $activa = Lectura::factory()->paraLector($lector)->create();
        $pendiente = $servicio->solicitarDevolucion($activa, $lector, Lectura::MOTIVO_NO_SEGUIR);

        $this->assertTrue($pendiente->enDevolucionPendiente());
        $this->assertSame(Lectura::MOTIVO_NO_SEGUIR, $pendiente->motivo_pausa);

        $lectura = Lectura::factory()->paraLector($lector)->create();
        $servicio->pausar($lectura, $lector, Lectura::MOTIVO_CONTINUARE_MANANA);

        $devuelta = $servicio->solicitarDevolucion($lectura, $lector);

        $this->assertTrue($devuelta->enDevolucionPendiente());
        $this->assertNull($devuelta->pausada_en);
        $this->assertNull($devuelta->reserva_vence_en);
        $this->assertNotNull($devuelta->devolucion_solicitada_en);

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => Lectura::class,
            'subject_id' => $lectura->id,
            'description' => 'Devolución de lectura en sala solicitada por el lector (Frente 5B).',
        ]);
    }

    public function test_a_paused_reading_still_counts_for_the_three_reading_limit(): void
    {
        $lector = $this->userWithRole('lector');
        $bibliotecario = $this->userWithRole('bibliotecario');

        $pausada = Lectura::factory()->paraLector($lector)->pausada()->create();
        Lectura::factory()->paraLector($lector)->create();
        Lectura::factory()->paraLector($lector)->create();

        try {
            app(ServicioLecturas::class)->registrar(
                $lector,
                Ejemplar::factory()->create(),
                $bibliotecario
            );
            $this->fail('Se esperaba el bloqueo de la cuarta lectura.');
        } catch (ExcepcionReglaNegocio $exception) {
            $this->assertSame('lector_id', $exception->campo);
            $this->assertStringContainsString('máximo de 3 lecturas activas', $exception->getMessage());
        }

        $this->assertSame(3, Lectura::activas()->where('lector_id', $lector->id)->count());
        $this->assertTrue($pausada->refresh()->estaPausada());
    }

    public function test_the_librarian_finalizes_a_paused_reading_and_the_reader_recovers_the_slot(): void
    {
        $lector = $this->userWithRole('lector');
        $bibliotecario = $this->userWithRole('bibliotecario');

        $ejemplarPausado = Ejemplar::factory()->create();
        $pausada = Lectura::factory()
            ->paraLector($lector)
            ->paraEjemplar($ejemplarPausado)
            ->pausada()
            ->create();
        Lectura::factory()->paraLector($lector)->create();
        Lectura::factory()->paraLector($lector)->create();

        app(ServicioInspecciones::class)->inspeccionar(
            $pausada,
            $bibliotecario,
            Inspeccion::RESULTADO_BUENAS_CONDICIONES,
            'Sin novedades.'
        );

        $pausada->refresh();

        $this->assertSame(Lectura::ESTADO_FINALIZADA, $pausada->estado());
        $this->assertNull($pausada->pausada_en);
        $this->assertNull($pausada->motivo_pausa);
        $this->assertNull($pausada->reserva_vence_en);
        $this->assertNull($pausada->devolucion_solicitada_en);
        $this->assertTrue(
            Ejemplar::query()->disponibles()->whereKey($ejemplarPausado->id)->exists(),
            'El ejemplar devuelto debe volver a estar disponible.'
        );

        $nueva = app(ServicioLecturas::class)->registrar(
            $lector,
            Ejemplar::factory()->create(),
            $bibliotecario
        );

        $this->assertTrue($nueva->estaActiva());
        $this->assertSame(3, Lectura::activas()->where('lector_id', $lector->id)->count());
    }

    public function test_a_finalized_reading_cannot_be_paused(): void
    {
        $lector = $this->userWithRole('lector');
        $lectura = Lectura::factory()->paraLector($lector)->finalizada()->create();

        try {
            app(ServicioLecturas::class)->pausar($lectura, $lector, Lectura::MOTIVO_TERMINE);
            $this->fail('Se esperaba el rechazo de la pausa de una lectura finalizada.');
        } catch (ExcepcionReglaNegocio $exception) {
            $this->assertSame('estado', $exception->campo);
        }

        $lectura->refresh();

        $this->assertSame(Lectura::ESTADO_FINALIZADA, $lectura->estado());
        $this->assertNull($lectura->devolucion_solicitada_en);
    }
}
