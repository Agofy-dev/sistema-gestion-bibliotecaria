<?php

declare(strict_types=1);

namespace Tests\Feature\Circulacion;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\Ejemplar;
use App\Models\Incidencia;
use App\Models\Inspeccion;
use App\Models\Lectura;
use App\Models\Libro;
use App\Models\Permiso;
use App\Models\ReglaSancion;
use App\Models\Rol;
use App\Models\Sancion;
use App\Models\SolicitudLectura;
use App\Models\Usuario;
use App\Services\ServicioSanciones;
use App\Services\ServicioSolicitudesLectura;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolPermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Frente 4 · Solicitudes de lectura en sala: creación, revisión y entrega.
 */
class SolicitudLecturaServiceTest extends TestCase
{
    use RefreshDatabase;

    private ServicioSolicitudesLectura $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolSeeder::class);
        $this->seed(PermisoSeeder::class);
        $this->seed(RolPermisoSeeder::class);

        $this->service = app(ServicioSolicitudesLectura::class);
    }

    private function userWithRole(string $roleKey): Usuario
    {
        return Usuario::factory()->create([
            'rol_id' => Rol::porClave($roleKey)->id,
        ]);
    }

    private function lector(): Usuario
    {
        return $this->userWithRole('lector');
    }

    private function bibliotecario(): Usuario
    {
        return $this->userWithRole('bibliotecario');
    }

    /**
     * @return array{Libro, Ejemplar}
     */
    private function libroConEjemplar(): array
    {
        $ejemplar = Ejemplar::factory()->create();

        return [Libro::findOrFail($ejemplar->libro_id), $ejemplar];
    }

    private function sancionarSinLecturaEnSala(Usuario $lector): Sancion
    {
        $permiso = Permiso::query()->where('codigo', 'leer_en_sala')->firstOrFail();
        $regla = ReglaSancion::factory()->restringiendo($permiso)->create();
        $incidencia = Incidencia::factory()->sancionada()->create(['lector_id' => $lector->id]);

        $sancion = Sancion::factory()
            ->paraIncidencia($incidencia)
            ->desdeRegla($regla)
            ->create();

        $sancion->permisos()->sync([$permiso->id]);

        return $sancion;
    }

    /**
     * @param  callable(): mixed  $accion
     */
    private function assertReglaNegocio(string $campo, callable $accion): ExcepcionReglaNegocio
    {
        try {
            $accion();
            $this->fail("Se esperaba una violación de negocio en el campo {$campo}.");
        } catch (ExcepcionReglaNegocio $exception) {
            $this->assertSame($campo, $exception->campo);

            return $exception;
        }
    }

    public function test_a_valid_request_is_created_in_review_and_audited(): void
    {
        $lector = $this->lector();
        [$libro, $ejemplar] = $this->libroConEjemplar();

        $solicitud = $this->service->solicitar($lector, $libro, $ejemplar);

        $this->assertSame(SolicitudLectura::ESTADO_EN_REVISION, $solicitud->estado);
        $this->assertSame($lector->id, $solicitud->lector_id);
        $this->assertSame($libro->id, $solicitud->libro_id);
        $this->assertSame($ejemplar->id, $solicitud->ejemplar_id);
        $this->assertNull($solicitud->motivo_rechazo);
        $this->assertNull($solicitud->revisada_en);

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => SolicitudLectura::class,
            'subject_id' => $solicitud->id,
            'causer_id' => $lector->id,
        ]);
    }

    public function test_a_missing_book_is_rejected(): void
    {
        $lector = $this->lector();
        [$libro, $ejemplar] = $this->libroConEjemplar();
        $libro->delete();

        $exception = $this->assertReglaNegocio(
            'libro_id',
            fn () => $this->service->solicitar($lector, $libro, $ejemplar)
        );

        $this->assertStringContainsString('no existe', $exception->getMessage());
        $this->assertSame(0, SolicitudLectura::count());
    }

    public function test_a_copy_with_an_active_reading_is_not_available(): void
    {
        $lector = $this->lector();
        [$libro, $ejemplar] = $this->libroConEjemplar();

        Lectura::factory()->paraEjemplar($ejemplar)->create();

        $exception = $this->assertReglaNegocio(
            'ejemplar_id',
            fn () => $this->service->solicitar($lector, $libro, $ejemplar)
        );

        $this->assertStringContainsString('disponible', $exception->getMessage());
    }

    public function test_a_damaged_copy_is_not_available(): void
    {
        $lector = $this->lector();
        [$libro, $ejemplar] = $this->libroConEjemplar();

        $lectura = Lectura::factory()->paraEjemplar($ejemplar)->finalizada()->create();
        Inspeccion::factory()->conDanios()->create(['lectura_id' => $lectura->id]);

        $this->assertFalse($ejemplar->fresh()->estaDisponible());

        $this->assertReglaNegocio(
            'ejemplar_id',
            fn () => $this->service->solicitar($lector, $libro, $ejemplar)
        );
    }

    public function test_a_copy_of_another_book_is_rejected(): void
    {
        $lector = $this->lector();
        [$libro] = $this->libroConEjemplar();
        $otroEjemplar = Ejemplar::factory()->create();

        $this->assertReglaNegocio(
            'ejemplar_id',
            fn () => $this->service->solicitar($lector, $libro, $otroEjemplar)
        );
    }

    public function test_a_restricted_copy_is_rejected(): void
    {
        $lector = $this->lector();
        $ejemplar = Ejemplar::factory()->restringido()->create();
        $libro = Libro::findOrFail($ejemplar->libro_id);

        $exception = $this->assertReglaNegocio(
            'ejemplar_id',
            fn () => $this->service->solicitar($lector, $libro, $ejemplar)
        );

        $this->assertStringContainsString('restringido', $exception->getMessage());
    }

    public function test_a_reader_without_leer_en_sala_is_rejected(): void
    {
        $rol = Rol::porClave('lector');
        $rol->permisos()->sync(Permiso::query()->where('codigo', 'consultar_catalogo')->pluck('id'));
        $lector = Usuario::factory()->create(['rol_id' => $rol->id]);

        [$libro, $ejemplar] = $this->libroConEjemplar();

        $exception = $this->assertReglaNegocio(
            'lector_id',
            fn () => $this->service->solicitar($lector, $libro, $ejemplar)
        );

        $this->assertStringContainsString('lectura en sala', $exception->getMessage());
    }

    public function test_a_sanctioned_reader_is_rejected(): void
    {
        $lector = $this->lector();
        $this->sancionarSinLecturaEnSala($lector);

        [$libro, $ejemplar] = $this->libroConEjemplar();

        $exception = $this->assertReglaNegocio(
            'lector_id',
            fn () => $this->service->solicitar($lector, $libro, $ejemplar)
        );

        $this->assertStringContainsString('sanción', $exception->getMessage());
    }

    public function test_the_limit_counts_active_readings_and_active_requests(): void
    {
        $lector = $this->lector();

        Lectura::factory()->paraLector($lector)->create();

        foreach ([1, 2] as $sequence) {
            $ejemplar = Ejemplar::factory()->create();
            SolicitudLectura::factory()
                ->paraLector($lector)
                ->paraEjemplar($ejemplar)
                ->create();
        }

        [$libro, $ejemplar] = $this->libroConEjemplar();

        $exception = $this->assertReglaNegocio(
            'lector_id',
            fn () => $this->service->solicitar($lector, $libro, $ejemplar)
        );

        $this->assertStringContainsString('máximo de 3 lecturas activas', $exception->getMessage());
        $this->assertSame(0, SolicitudLectura::query()->where('ejemplar_id', $ejemplar->id)->count());
    }

    public function test_a_reader_cannot_repeat_an_active_request_for_the_same_copy(): void
    {
        $lector = $this->lector();
        [$libro, $ejemplar] = $this->libroConEjemplar();

        $this->service->solicitar($lector, $libro, $ejemplar);

        $this->assertReglaNegocio(
            'ejemplar_id',
            fn () => $this->service->solicitar($lector, $libro, $ejemplar)
        );

        $this->assertSame(1, SolicitudLectura::count());
    }

    public function test_approval_marks_the_request_and_is_audited(): void
    {
        $lector = $this->lector();
        $bibliotecario = $this->bibliotecario();
        [$libro, $ejemplar] = $this->libroConEjemplar();
        $solicitud = $this->service->solicitar($lector, $libro, $ejemplar);

        $aprobada = $this->service->aprobar($solicitud, $bibliotecario);

        $this->assertSame(SolicitudLectura::ESTADO_APROBADA, $aprobada->estado);
        $this->assertSame($bibliotecario->id, $aprobada->revisado_por_id);
        $this->assertNotNull($aprobada->revisada_en);
        $this->assertTrue($aprobada->estaActiva());

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => SolicitudLectura::class,
            'subject_id' => $solicitud->id,
            'causer_id' => $bibliotecario->id,
        ]);
    }

    public function test_nobody_approves_their_own_request(): void
    {
        $bibliotecario = $this->bibliotecario();
        [$libro, $ejemplar] = $this->libroConEjemplar();
        $solicitud = $this->service->solicitar($bibliotecario, $libro, $ejemplar);

        $this->assertReglaNegocio(
            'solicitud',
            fn () => $this->service->aprobar($solicitud, $bibliotecario)
        );

        $this->assertSame(SolicitudLectura::ESTADO_EN_REVISION, $solicitud->fresh()->estado);
    }

    public function test_approval_revalidates_the_copy_availability(): void
    {
        $lector = $this->lector();
        [$libro, $ejemplar] = $this->libroConEjemplar();
        $solicitud = $this->service->solicitar($lector, $libro, $ejemplar);

        Lectura::factory()->paraEjemplar($ejemplar)->create();

        $this->assertReglaNegocio(
            'ejemplar_id',
            fn () => $this->service->aprobar($solicitud, $this->bibliotecario())
        );

        $this->assertSame(SolicitudLectura::ESTADO_EN_REVISION, $solicitud->fresh()->estado);
    }

    public function test_a_rejection_requires_a_motive(): void
    {
        $lector = $this->lector();
        [$libro, $ejemplar] = $this->libroConEjemplar();
        $solicitud = $this->service->solicitar($lector, $libro, $ejemplar);

        $this->assertReglaNegocio(
            'motivo_rechazo',
            fn () => $this->service->rechazar($solicitud, $this->bibliotecario(), 'no')
        );

        $this->assertSame(SolicitudLectura::ESTADO_EN_REVISION, $solicitud->fresh()->estado);
    }

    public function test_a_rejection_saves_the_motive_and_is_audited(): void
    {
        $lector = $this->lector();
        $bibliotecario = $this->bibliotecario();
        [$libro, $ejemplar] = $this->libroConEjemplar();
        $solicitud = $this->service->solicitar($lector, $libro, $ejemplar);

        $rechazada = $this->service->rechazar(
            $solicitud,
            $bibliotecario,
            'El ejemplar presenta daños en la portada.'
        );

        $this->assertSame(SolicitudLectura::ESTADO_RECHAZADA, $rechazada->estado);
        $this->assertSame('El ejemplar presenta daños en la portada.', $rechazada->motivo_rechazo);
        $this->assertSame($bibliotecario->id, $rechazada->revisado_por_id);
        $this->assertNotNull($rechazada->revisada_en);
        $this->assertFalse($rechazada->estaActiva());

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => SolicitudLectura::class,
            'subject_id' => $solicitud->id,
            'causer_id' => $bibliotecario->id,
        ]);
    }

    public function test_delivery_creates_the_reading_and_marks_the_request_as_delivered(): void
    {
        $lector = $this->lector();
        $bibliotecario = $this->bibliotecario();
        [$libro, $ejemplar] = $this->libroConEjemplar();
        $solicitud = $this->service->solicitar($lector, $libro, $ejemplar);
        $this->service->aprobar($solicitud, $bibliotecario);

        $entregada = $this->service->entregar($solicitud->fresh(), $bibliotecario);

        $this->assertSame(SolicitudLectura::ESTADO_ENTREGADA, $entregada->estado);
        $this->assertNotNull($entregada->entregada_en);
        $this->assertNotNull($entregada->lectura_id);

        $lectura = Lectura::findOrFail($entregada->lectura_id);
        $this->assertSame($lector->id, $lectura->lector_id);
        $this->assertSame($ejemplar->id, $lectura->ejemplar_id);
        $this->assertTrue($lectura->estaActiva());

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => SolicitudLectura::class,
            'subject_id' => $solicitud->id,
            'causer_id' => $bibliotecario->id,
        ]);
    }

    public function test_delivery_respects_the_three_active_reading_limit(): void
    {
        $lector = $this->lector();
        $bibliotecario = $this->bibliotecario();

        foreach ([1, 2, 3] as $secuencia) {
            Lectura::factory()->paraLector($lector)->create();
        }

        $ejemplar = Ejemplar::factory()->create();
        $solicitud = SolicitudLectura::factory()
            ->paraLector($lector)
            ->paraEjemplar($ejemplar)
            ->aprobada()
            ->create();

        $exception = $this->assertReglaNegocio(
            'lector_id',
            fn () => $this->service->entregar($solicitud, $bibliotecario)
        );

        $this->assertStringContainsString('máximo de 3 lecturas activas', $exception->getMessage());
        $this->assertNull($solicitud->fresh()->lectura_id);
        $this->assertSame(3, Lectura::count());
    }

    public function test_only_an_approved_request_can_be_delivered(): void
    {
        $lector = $this->lector();
        [$libro, $ejemplar] = $this->libroConEjemplar();
        $solicitud = $this->service->solicitar($lector, $libro, $ejemplar);

        $this->assertReglaNegocio(
            'estado',
            fn () => $this->service->entregar($solicitud, $this->bibliotecario())
        );

        $this->assertSame(0, Lectura::count());
    }

    public function test_a_request_cannot_be_delivered_twice(): void
    {
        $lector = $this->lector();
        $bibliotecario = $this->bibliotecario();
        [$libro, $ejemplar] = $this->libroConEjemplar();
        $solicitud = $this->service->solicitar($lector, $libro, $ejemplar);
        $this->service->aprobar($solicitud, $bibliotecario);
        $this->service->entregar($solicitud->fresh(), $bibliotecario);

        $this->assertReglaNegocio(
            'lectura_id',
            fn () => $this->service->entregar($solicitud->fresh(), $bibliotecario)
        );

        $this->assertSame(1, Lectura::count());
    }

    public function test_a_sanction_that_removes_leer_en_sala_rejects_pending_requests(): void
    {
        $lector = $this->lector();
        $permiso = Permiso::query()->where('codigo', 'leer_en_sala')->firstOrFail();

        $enRevision = SolicitudLectura::factory()
            ->paraLector($lector)
            ->paraEjemplar(Ejemplar::factory()->create())
            ->enRevision()
            ->create();

        $aprobada = SolicitudLectura::factory()
            ->paraLector($lector)
            ->paraEjemplar(Ejemplar::factory()->create())
            ->aprobada()
            ->create();

        $otroLector = $this->lector();
        $ajena = SolicitudLectura::factory()
            ->paraLector($otroLector)
            ->paraEjemplar(Ejemplar::factory()->create())
            ->enRevision()
            ->create();

        $regla = ReglaSancion::factory()
            ->suspension(30)
            ->restringiendo($permiso)
            ->create(['conducta' => 'Daño grave a un ejemplar']);

        $incidencia = Incidencia::factory()->pendiente()->create(['lector_id' => $lector->id]);

        app(ServicioSanciones::class)->aplicar($incidencia, $regla, $this->userWithRole('director'));

        foreach ([$enRevision, $aprobada] as $solicitud) {
            $solicitud->refresh();

            $this->assertSame(SolicitudLectura::ESTADO_RECHAZADA, $solicitud->estado);
            $this->assertNotNull($solicitud->revisada_en);
            $this->assertStringContainsString('Sanción vigente', (string) $solicitud->motivo_rechazo);
        }

        $this->assertSame(SolicitudLectura::ESTADO_EN_REVISION, $ajena->fresh()->estado);
    }

    public function test_a_sanction_without_leer_en_sala_leaves_requests_untouched(): void
    {
        $lector = $this->lector();

        $solicitud = SolicitudLectura::factory()
            ->paraLector($lector)
            ->paraEjemplar(Ejemplar::factory()->create())
            ->enRevision()
            ->create();

        $regla = ReglaSancion::factory()->create([
            'tipo_medida' => ReglaSancion::MEDIDA_AMONESTACION,
            'dias_duracion' => null,
        ]);

        $incidencia = Incidencia::factory()->pendiente()->create(['lector_id' => $lector->id]);

        app(ServicioSanciones::class)->aplicar($incidencia, $regla, $this->userWithRole('director'));

        $this->assertSame(SolicitudLectura::ESTADO_EN_REVISION, $solicitud->fresh()->estado);
        $this->assertNull($solicitud->fresh()->motivo_rechazo);
    }
}
