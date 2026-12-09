<?php

declare(strict_types=1);

namespace Tests\Feature\Circulacion;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\Ejemplar;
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
use Tests\TestCase;

/**
 * Frente 5 · El horario limita entregas y devoluciones cuando la validación
 * está activa. `phpunit.xml` la desactiva por defecto; estos tests la activan
 * y congelan el reloj con Carbon::setTestNow.
 */
class HorarioAtencionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolSeeder::class);
        $this->seed(PermisoSeeder::class);
        $this->seed(RolPermisoSeeder::class);

        config(['biblioteca.validar_horario' => true]);
    }

    private function userWithRole(string $roleKey): Usuario
    {
        return Usuario::factory()->create([
            'rol_id' => Rol::porClave($roleKey)->id,
        ]);
    }

    public function test_a_delivery_inside_the_schedule_is_registered(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 09:00:00'));

        $lectura = app(ServicioLecturas::class)->registrar(
            $this->userWithRole('lector'),
            Ejemplar::factory()->create(),
            $this->userWithRole('bibliotecario')
        );

        $this->assertTrue($lectura->estaActiva());
    }

    public function test_a_delivery_outside_the_schedule_is_rejected(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-12 10:00:00'));

        try {
            app(ServicioLecturas::class)->registrar(
                $this->userWithRole('lector'),
                Ejemplar::factory()->create(),
                $this->userWithRole('bibliotecario')
            );
            $this->fail('Se esperaba el rechazo de la entrega fuera de horario.');
        } catch (ExcepcionReglaNegocio $exception) {
            $this->assertSame('horario', $exception->campo);
            $this->assertStringContainsString('lunes a viernes de 08:00 a 16:00', $exception->getMessage());
            $this->assertStringContainsString('Próxima apertura: lunes 14/12/2026 08:00', $exception->getMessage());
        }

        $this->assertSame(0, Lectura::count());
    }

    public function test_an_out_of_schedule_delivery_surfaces_the_message_in_the_form(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-12 10:00:00'));

        $this->actingAs($this->userWithRole('bibliotecario'))
            ->post('/lecturas', [
                'lector_id' => $this->userWithRole('lector')->id,
                'ejemplar_id' => Ejemplar::factory()->create()->id,
            ])
            ->assertSessionHasErrors('horario');

        $this->assertSame(0, Lectura::count());
    }

    public function test_a_return_inside_the_schedule_is_registered(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 15:30:00'));

        $lectura = Lectura::factory()->create();

        app(ServicioInspecciones::class)->inspeccionar(
            $lectura,
            $this->userWithRole('bibliotecario'),
            'BUENAS_CONDICIONES',
            'Sin novedades.'
        );

        $this->assertFalse($lectura->refresh()->estaActiva());
    }

    public function test_a_return_outside_the_schedule_is_rejected(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-13 12:00:00'));

        $lectura = Lectura::factory()->create();

        try {
            app(ServicioInspecciones::class)->inspeccionar(
                $lectura,
                $this->userWithRole('bibliotecario'),
                'BUENAS_CONDICIONES',
                'Sin novedades.'
            );
            $this->fail('Se esperaba el rechazo de la devolución fuera de horario.');
        } catch (ExcepcionReglaNegocio $exception) {
            $this->assertSame('horario', $exception->campo);
            $this->assertStringContainsString('Próxima apertura: lunes 14/12/2026 08:00', $exception->getMessage());
        }

        $this->assertTrue($lectura->refresh()->estaActiva());
        $this->assertSame(0, $lectura->inspecciones()->count());
    }
}
