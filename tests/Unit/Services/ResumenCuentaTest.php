<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\Incidencia;
use App\Models\Lectura;
use App\Models\ReglaSancion;
use App\Models\Rol;
use App\Models\Sancion;
use App\Models\SolicitudLectura;
use App\Models\Usuario;
use App\Services\Lectores\ResumenCuenta;
use App\Services\Lectores\ResumenModulo;
use App\Services\Lectores\ServicioResumenCuenta;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolPermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Frente 7B · Resumen accionable de la cuenta.
 */
class ResumenCuentaTest extends TestCase
{
    use RefreshDatabase;

    private ServicioResumenCuenta $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolSeeder::class);
        $this->seed(PermisoSeeder::class);
        $this->seed(RolPermisoSeeder::class);

        $this->servicio = app(ServicioResumenCuenta::class);
    }

    private function userWithRole(string $roleKey): Usuario
    {
        return Usuario::factory()->create([
            'rol_id' => Rol::porClave($roleKey)->id,
        ]);
    }

    private function sancionPara(Usuario $lector, string $medida, ?Carbon $venceEn = null): Sancion
    {
        $incidencia = Incidencia::factory()->sancionada()->create([
            'lector_id' => $lector->id,
        ]);

        return Sancion::factory()->paraIncidencia($incidencia)->create([
            'medida_instantanea' => $medida,
            'vence_en' => $venceEn,
        ]);
    }

    private function modulo(ResumenCuenta $resumen, string $clave): ResumenModulo
    {
        foreach ($resumen->modulos as $modulo) {
            if ($modulo->clave === $clave) {
                return $modulo;
            }
        }

        $this->fail("El resumen no incluye el módulo «{$clave}».");
    }

    public function test_a_reader_without_sanctions_has_a_clean_account(): void
    {
        $lector = $this->userWithRole('lector');

        $resumen = $this->servicio->resumenDe($lector);

        $this->assertFalse($resumen->sancionado);
        $this->assertSame(0, $resumen->sancionesActivas);
        $this->assertNull($resumen->diasSuspensionRestantes);
        $this->assertFalse($resumen->bloqueoDefinitivo);
        $this->assertSame('Sin sanciones', $resumen->etiquetaSancion());
        $this->assertSame('success', $resumen->tonoSancion());
    }

    public function test_a_temporary_suspension_reports_the_remaining_days_rounded_up(): void
    {
        $lector = $this->userWithRole('lector');
        $this->sancionPara($lector, ReglaSancion::MEDIDA_SUSPENSION_TEMPORAL, now()->addHours(25));

        $resumen = $this->servicio->resumenDe($lector);

        $this->assertTrue($resumen->sancionado);
        $this->assertSame(1, $resumen->sancionesActivas);
        $this->assertSame(2, $resumen->diasSuspensionRestantes);
        $this->assertSame('Suspendido por 2 días', $resumen->etiquetaSancion());
        $this->assertSame('warning', $resumen->tonoSancion());
        $this->assertSame(1, $this->modulo($resumen, 'sanciones')->activos);
    }

    public function test_an_expired_suspension_no_longer_counts(): void
    {
        $lector = $this->userWithRole('lector');
        $this->sancionPara($lector, ReglaSancion::MEDIDA_SUSPENSION_TEMPORAL, now()->subDay());

        $resumen = $this->servicio->resumenDe($lector);

        $this->assertFalse($resumen->sancionado);
        $this->assertSame(0, $resumen->sancionesActivas);
        $this->assertNull($resumen->diasSuspensionRestantes);
        $this->assertSame('Sin sanciones', $resumen->etiquetaSancion());
        $this->assertSame(0, $this->modulo($resumen, 'sanciones')->activos);
    }

    public function test_a_definitive_block_has_priority_over_the_counter_text(): void
    {
        $lector = $this->userWithRole('lector');
        $this->sancionPara($lector, ReglaSancion::MEDIDA_BLOQUEO_DEFINITIVO);

        $resumen = $this->servicio->resumenDe($lector);

        $this->assertTrue($resumen->sancionado);
        $this->assertTrue($resumen->bloqueoDefinitivo);
        $this->assertNull($resumen->diasSuspensionRestantes);
        $this->assertSame('Bloqueo definitivo', $resumen->etiquetaSancion());
        $this->assertSame('danger', $resumen->tonoSancion());
    }

    public function test_a_reader_sees_their_own_processes_with_the_reading_counter_first(): void
    {
        $lector = $this->userWithRole('lector');

        Lectura::factory()->create(['lector_id' => $lector->id]);
        Lectura::factory()->pausada()->create(['lector_id' => $lector->id]);
        Lectura::factory()->finalizada()->create(['lector_id' => $lector->id]);

        SolicitudLectura::factory()->paraLector($lector)->enRevision()->create();
        SolicitudLectura::factory()->paraLector($lector)->aprobada()->create();
        SolicitudLectura::factory()->paraLector($lector)->rechazada()->create();
        SolicitudLectura::factory()->paraLector($lector)->create([
            'estado' => SolicitudLectura::ESTADO_ENTREGADA,
        ]);

        Incidencia::factory()->pendiente()->create(['lector_id' => $lector->id]);

        $resumen = $this->servicio->resumenDe($lector);

        $this->assertSame('lecturas', $resumen->modulos[0]->clave);
        $this->assertSame(2, $resumen->lecturasActivas);
        $this->assertSame(2, $this->modulo($resumen, 'lecturas')->activos);
        $this->assertSame(1, $this->modulo($resumen, 'lecturas')->finalizados);
        $this->assertSame(2, $resumen->solicitudesPendientes);
        $this->assertSame(2, $this->modulo($resumen, 'solicitudes')->pendientes);
        $this->assertSame(2, $this->modulo($resumen, 'solicitudes')->finalizados);
        $this->assertSame(1, $this->modulo($resumen, 'incidencias')->pendientes);
        $this->assertSame(0, $this->modulo($resumen, 'sanciones')->finalizados);
    }

    public function test_the_librarian_sees_the_whole_request_queue_and_the_request_counter_first(): void
    {
        $bibliotecario = $this->userWithRole('bibliotecario');
        $lector = $this->userWithRole('lector');
        $otroLector = $this->userWithRole('lector');

        SolicitudLectura::factory()->paraLector($lector)->enRevision()->create();
        SolicitudLectura::factory()->paraLector($otroLector)->aprobada()->create();
        SolicitudLectura::factory()->paraLector($lector)->rechazada()->create();

        Incidencia::factory()->pendiente()->create(['lector_id' => $lector->id]);
        Incidencia::factory()->sinSancion()->create(['lector_id' => $otroLector->id]);

        $resumen = $this->servicio->resumenDe($bibliotecario);

        $this->assertSame('solicitudes', $resumen->modulos[0]->clave);
        $this->assertSame(2, $resumen->solicitudesPendientes);
        $this->assertSame(1, $this->modulo($resumen, 'solicitudes')->finalizados);
        $this->assertSame(0, $resumen->lecturasActivas);
        $this->assertSame(1, $this->modulo($resumen, 'incidencias')->pendientes);
        $this->assertSame(1, $this->modulo($resumen, 'incidencias')->finalizados);
    }

    public function test_a_user_without_a_role_does_not_break_the_summary(): void
    {
        $rol = Rol::porClave('lector');
        $usuario = Usuario::factory()->create(['rol_id' => $rol->id]);

        // El rol se elimina (soft delete): el usuario queda sin rol efectivo,
        // que es el escenario real de datos antiguos.
        $rol->delete();

        $resumen = $this->servicio->resumenDe($usuario->fresh());

        $this->assertFalse($resumen->sancionado);
        $this->assertSame([], $resumen->modulos);
        $this->assertSame(0, $resumen->lecturasActivas);
        $this->assertSame(0, $resumen->solicitudesPendientes);
        $this->assertSame(0, $resumen->totalEnProceso());
        $this->assertSame([], $resumen->contadoresVisibles());
    }
}
