<?php

declare(strict_types=1);

namespace Tests\Feature\Circulacion;

use App\Models\Ejemplar;
use App\Models\Inspeccion;
use App\Models\Lectura;
use App\Models\Rol;
use App\Models\SolicitudLectura;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolPermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Frente 5C · «Mis lecturas» (CU-23).
 *
 * El Lector dueño consulta sus lecturas, pausa con motivo, reanuda antes del
 * vencimiento de la reserva y marca la devolución pendiente. El Bibliotecario
 * cierra con la inspección física. La validación de horario está desactivada en
 * `phpunit.xml`; los tests que dependen de la reserva congelan el reloj.
 */
class MiLecturaControllerTest extends TestCase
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

    /**
     * @return \Illuminate\Pagination\LengthAwarePaginator<int, Lectura>
     */
    private function lecturasDe(TestResponse $response): \Illuminate\Pagination\LengthAwarePaginator
    {
        return $response->viewData('lecturas');
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $lectura = Lectura::factory()->create();

        $this->get('/mis-lecturas')->assertRedirect('/login');
        $this->patch(route('mis-lecturas.pausar', $lectura), ['motivo_pausa' => Lectura::MOTIVO_TERMINE])
            ->assertRedirect('/login');
        $this->patch(route('mis-lecturas.reanudar', $lectura))->assertRedirect('/login');
        $this->patch(route('mis-lecturas.devolver', $lectura))->assertRedirect('/login');
    }

    public function test_the_list_shows_only_the_readers_own_readings(): void
    {
        $lector = $this->userWithRole('lector');
        $otroLector = $this->userWithRole('lector');

        $propia = Lectura::factory()->paraLector($lector)->create();
        $ajena = Lectura::factory()->paraLector($otroLector)->create();

        $respuesta = $this->actingAs($lector)->get('/mis-lecturas');

        $respuesta->assertOk()
            ->assertSee('Mis lecturas')
            ->assertSee($propia->ejemplar->libro->titulo)
            ->assertSee($propia->ejemplar->cota)
            ->assertDontSee($ajena->ejemplar->cota);

        $this->assertSame([$propia->id], $this->lecturasDe($respuesta)->pluck('id')->all());
    }

    public function test_the_list_filters_by_derived_state_and_searches_by_title_or_cota(): void
    {
        $lector = $this->userWithRole('lector');

        $activa = Lectura::factory()->paraLector($lector)->create();
        $pausada = Lectura::factory()->paraLector($lector)->pausada()->create();
        $pendiente = Lectura::factory()->paraLector($lector)->conDevolucionPendiente()->create();
        $finalizada = Lectura::factory()->paraLector($lector)->finalizada()->create();

        $respuesta = $this->actingAs($lector)->get('/mis-lecturas?estado=PAUSADA');
        $respuesta->assertOk();
        $this->assertSame([$pausada->id], $this->lecturasDe($respuesta)->pluck('id')->all());

        $respuesta = $this->actingAs($lector)->get('/mis-lecturas?estado=DEVOLUCION_PENDIENTE');
        $respuesta->assertOk();
        $this->assertSame([$pendiente->id], $this->lecturasDe($respuesta)->pluck('id')->all());

        $respuesta = $this->actingAs($lector)->get('/mis-lecturas?estado=FINALIZADA');
        $respuesta->assertOk();
        $this->assertSame([$finalizada->id], $this->lecturasDe($respuesta)->pluck('id')->all());

        $respuesta = $this->actingAs($lector)->get('/mis-lecturas?estado=ACTIVA');
        $respuesta->assertOk();
        $this->assertSame([$activa->id], $this->lecturasDe($respuesta)->pluck('id')->all());

        $respuesta = $this->actingAs($lector)->get('/mis-lecturas?search='.urlencode($activa->ejemplar->cota));
        $respuesta->assertOk();
        $this->assertSame([$activa->id], $this->lecturasDe($respuesta)->pluck('id')->all());
    }

    public function test_a_reader_cannot_pause_someone_elses_reading(): void
    {
        $duenio = $this->userWithRole('lector');
        $intruso = $this->userWithRole('lector');
        $lectura = Lectura::factory()->paraLector($duenio)->create();

        $this->actingAs($intruso)
            ->patch(route('mis-lecturas.pausar', $lectura), [
                'motivo_pausa' => Lectura::MOTIVO_CONTINUARE_MANANA,
            ])
            ->assertForbidden();

        $lectura->refresh();
        $this->assertSame(Lectura::ESTADO_ACTIVA, $lectura->estado());
        $this->assertNull($lectura->pausada_en);
    }

    public function test_the_owner_pauses_with_a_required_motive(): void
    {
        $this->travelTo($this->momento('2026-12-07 10:00:00'));

        $lector = $this->userWithRole('lector');
        $lectura = Lectura::factory()->paraLector($lector)->create();

        $this->actingAs($lector)
            ->patch(route('mis-lecturas.pausar', $lectura), [])
            ->assertSessionHasErrors('motivo_pausa');

        $this->actingAs($lector)
            ->patch(route('mis-lecturas.pausar', $lectura), ['motivo_pausa' => 'CUALQUIERA'])
            ->assertSessionHasErrors('motivo_pausa');

        $this->assertSame(Lectura::ESTADO_ACTIVA, $lectura->refresh()->estado());

        $this->actingAs($lector)
            ->patch(route('mis-lecturas.pausar', $lectura), [
                'motivo_pausa' => Lectura::MOTIVO_CONTINUARE_MANANA,
            ])
            ->assertRedirect(route('mis-lecturas.listar'))
            ->assertSessionHas('success');

        $lectura->refresh();

        $this->assertTrue($lectura->estaPausada());
        $this->assertSame(Lectura::MOTIVO_CONTINUARE_MANANA, $lectura->motivo_pausa);
        $this->assertSame('2026-12-08 16:00', $lectura->reserva_vence_en?->format('Y-m-d H:i'));
    }

    public function test_not_continuing_leaves_the_return_pending(): void
    {
        $lector = $this->userWithRole('lector');
        $lectura = Lectura::factory()->paraLector($lector)->create();

        $this->actingAs($lector)
            ->patch(route('mis-lecturas.pausar', $lectura), [
                'motivo_pausa' => Lectura::MOTIVO_NO_SEGUIR,
            ])
            ->assertRedirect(route('mis-lecturas.listar'))
            ->assertSessionHas('success');

        $lectura->refresh();

        $this->assertTrue($lectura->enDevolucionPendiente());
        $this->assertSame(Lectura::MOTIVO_NO_SEGUIR, $lectura->motivo_pausa);

        $this->actingAs($lector)
            ->get('/mis-lecturas')
            ->assertOk()
            ->assertSee('Devolución pendiente')
            ->assertSee('No quiero seguir leyéndolo');
    }

    public function test_the_owner_resumes_a_paused_reading(): void
    {
        $this->travelTo($this->momento('2026-12-07 10:00:00'));

        $lector = $this->userWithRole('lector');
        $lectura = Lectura::factory()->paraLector($lector)->pausada()->create();

        $this->actingAs($lector)
            ->patch(route('mis-lecturas.reanudar', $lectura))
            ->assertRedirect(route('mis-lecturas.listar'))
            ->assertSessionHas('success');

        $lectura->refresh();

        $this->assertSame(Lectura::ESTADO_ACTIVA, $lectura->estado());
        $this->assertNull($lectura->pausada_en);
        $this->assertNull($lectura->reserva_vence_en);
    }

    public function test_the_owner_requests_the_return(): void
    {
        $lector = $this->userWithRole('lector');
        $lectura = Lectura::factory()->paraLector($lector)->create();

        $this->actingAs($lector)
            ->patch(route('mis-lecturas.devolver', $lectura))
            ->assertRedirect(route('mis-lecturas.listar'))
            ->assertSessionHas('success');

        $lectura->refresh();

        $this->assertTrue($lectura->enDevolucionPendiente());
        $this->assertNull($lectura->pausada_en);
        $this->assertNull($lectura->reserva_vence_en);

        $this->actingAs($lector)
            ->get('/mis-lecturas')
            ->assertOk()
            ->assertSee('Devolución pendiente')
            ->assertDontSee('Reanudar lectura');
    }

    public function test_an_expired_reserve_shows_a_warning_without_a_resume_button(): void
    {
        $lector = $this->userWithRole('lector');
        $lectura = Lectura::factory()->paraLector($lector)->create([
            'pausada_en' => now()->subDay(),
            'motivo_pausa' => Lectura::MOTIVO_CONTINUARE_MANANA,
            'reserva_vence_en' => now()->subHour(),
        ]);

        $respuesta = $this->actingAs($lector)->get('/mis-lecturas');

        $respuesta->assertOk()
            ->assertSee('La reserva del ejemplar venció')
            ->assertDontSee('Reanudar lectura')
            ->assertSee('Devolver libro');

        $this->assertTrue($lectura->refresh()->reservaVencida());
    }

    public function test_the_reader_sees_approved_requests_pending_delivery(): void
    {
        $lector = $this->userWithRole('lector');
        $solicitud = SolicitudLectura::factory()->aprobada()->paraLector($lector)->create();

        $this->actingAs($lector)
            ->get('/mis-lecturas')
            ->assertOk()
            ->assertSee('Solicitudes aprobadas pendientes de entrega')
            ->assertSee($solicitud->libro->titulo)
            ->assertSee($solicitud->ejemplar->cota)
            ->assertSee('Aprobada, pendiente de entrega');
    }

    public function test_the_librarian_finalizes_a_paused_reading_through_the_route(): void
    {
        $lector = $this->userWithRole('lector');
        $bibliotecario = $this->userWithRole('bibliotecario');
        $ejemplar = Ejemplar::factory()->create();

        $lectura = Lectura::factory()
            ->paraLector($lector)
            ->paraEjemplar($ejemplar)
            ->pausada()
            ->create();

        $this->actingAs($bibliotecario)
            ->get(route('lecturas.mostrar', $lectura))
            ->assertOk()
            ->assertSee('Pausa y reserva')
            ->assertSee('Finalizar con inspección');

        $this->actingAs($bibliotecario)
            ->patch(route('lecturas.finalizar', $lectura), [
                'resultado' => Inspeccion::RESULTADO_BUENAS_CONDICIONES,
                'observaciones' => 'Sin novedades.',
            ])
            ->assertRedirect(route('lecturas.mostrar', $lectura))
            ->assertSessionHas('success');

        $lectura->refresh();

        $this->assertTrue($lectura->estaFinalizada());
        $this->assertNull($lectura->pausada_en);
        $this->assertNull($lectura->reserva_vence_en);
        $this->assertTrue(Ejemplar::query()->disponibles()->whereKey($ejemplar->id)->exists());

        $this->actingAs($lector)
            ->get('/mis-lecturas')
            ->assertOk()
            ->assertSee('Finalizada')
            ->assertDontSee('Pausar lectura');
    }

    public function test_the_staff_list_shows_the_derived_state_and_expired_reserve(): void
    {
        $bibliotecario = $this->userWithRole('bibliotecario');

        $pausada = Lectura::factory()->create([
            'pausada_en' => now()->subDay(),
            'motivo_pausa' => Lectura::MOTIVO_CONTINUARE_MANANA,
            'reserva_vence_en' => now()->subHour(),
        ]);

        $this->actingAs($bibliotecario)
            ->get('/lecturas?estado=PAUSADA')
            ->assertOk()
            ->assertSee('Pausada')
            ->assertSee('Reserva vencida el')
            ->assertSee($pausada->ejemplar->cota);
    }
}
