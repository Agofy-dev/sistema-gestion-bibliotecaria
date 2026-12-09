<?php

declare(strict_types=1);

namespace Tests\Feature\Circulacion;

use App\Models\Ejemplar;
use App\Models\Lectura;
use App\Models\Libro;
use App\Models\Permiso;
use App\Models\Rol;
use App\Models\SolicitudLectura;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolPermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Frente 4 · UI de solicitudes de lectura en sala (CU-22).
 *
 * Cubre el camino completo: solicitud desde el catálogo, listado del personal,
 * aprobación, rechazo con motivo, entrega que crea la lectura y la vista
 * aislada del Lector.
 */
class SolicitudLecturaControllerTest extends TestCase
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

    /**
     * @return array{Libro, Ejemplar}
     */
    private function libroConEjemplar(): array
    {
        $ejemplar = Ejemplar::factory()->create();

        return [Libro::findOrFail($ejemplar->libro_id), $ejemplar];
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $libro = Libro::factory()->create();

        $this->get('/solicitudes')->assertRedirect('/login');
        $this->get('/mis-solicitudes')->assertRedirect('/login');
        $this->post('/catalogo/'.$libro->id.'/solicitar', [])->assertRedirect('/login');
    }

    public function test_a_lector_cannot_manage_the_requests(): void
    {
        $lector = $this->userWithRole('lector');
        [$libro, $ejemplar] = $this->libroConEjemplar();

        $solicitud = SolicitudLectura::factory()
            ->paraLector($lector)
            ->paraEjemplar($ejemplar)
            ->create();

        $this->actingAs($lector)->get('/solicitudes')->assertForbidden();
        $this->actingAs($lector)->get('/solicitudes/'.$solicitud->id)->assertForbidden();
        $this->actingAs($lector)->patch(route('solicitudes.aprobar', $solicitud))->assertForbidden();

        $this->assertSame(SolicitudLectura::ESTADO_EN_REVISION, $solicitud->fresh()->estado);
        $this->assertSame($libro->id, $solicitud->libro_id);
    }

    public function test_a_lector_requests_a_copy_from_the_catalog(): void
    {
        $lector = $this->userWithRole('lector');
        [$libro, $ejemplar] = $this->libroConEjemplar();

        $response = $this->actingAs($lector)->post(route('solicitudes.solicitar', $libro), [
            'ejemplar_id' => $ejemplar->id,
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('solicitudes.mias'))
            ->assertSessionHas('success');

        $solicitud = SolicitudLectura::firstOrFail();

        $this->assertSame($lector->id, $solicitud->lector_id);
        $this->assertSame($libro->id, $solicitud->libro_id);
        $this->assertSame($ejemplar->id, $solicitud->ejemplar_id);
        $this->assertSame(SolicitudLectura::ESTADO_EN_REVISION, $solicitud->estado);
    }

    public function test_a_reader_without_leer_en_sala_cannot_request(): void
    {
        $rol = Rol::porClave('lector');
        $rol->permisos()->sync(Permiso::query()->where('codigo', 'consultar_catalogo')->pluck('id'));

        $lector = Usuario::factory()->create(['rol_id' => $rol->id]);
        [$libro, $ejemplar] = $this->libroConEjemplar();

        $this->actingAs($lector)
            ->post(route('solicitudes.solicitar', $libro), ['ejemplar_id' => $ejemplar->id])
            ->assertForbidden();

        $this->assertSame(0, SolicitudLectura::count());
    }

    public function test_requesting_an_unavailable_copy_returns_a_clear_message(): void
    {
        $lector = $this->userWithRole('lector');
        [$libro, $ejemplar] = $this->libroConEjemplar();

        Lectura::factory()->paraEjemplar($ejemplar)->create();

        $this->actingAs($lector)
            ->post(route('solicitudes.solicitar', $libro), ['ejemplar_id' => $ejemplar->id])
            ->assertSessionHasErrors([
                'ejemplar_id' => 'El libro no tiene un ejemplar disponible en buen estado.',
            ]);

        $this->assertSame(0, SolicitudLectura::count());
    }

    public function test_requesting_a_restricted_copy_returns_a_clear_message(): void
    {
        $lector = $this->userWithRole('lector');
        $ejemplar = Ejemplar::factory()->restringido()->create();
        $libro = Libro::findOrFail($ejemplar->libro_id);

        $this->actingAs($lector)
            ->post(route('solicitudes.solicitar', $libro), ['ejemplar_id' => $ejemplar->id])
            ->assertSessionHasErrors([
                'ejemplar_id' => 'El ejemplar es restringido y no puede solicitarse para lectura en sala.',
            ]);

        $this->assertSame(0, SolicitudLectura::count());
    }

    public function test_the_list_is_available_to_library_staff(): void
    {
        $lector = $this->userWithRole('lector');
        $bibliotecario = $this->userWithRole('bibliotecario');
        [$libro, $ejemplar] = $this->libroConEjemplar();

        SolicitudLectura::factory()
            ->paraLector($lector)
            ->paraEjemplar($ejemplar)
            ->create();

        $respuesta = $this->actingAs($bibliotecario)->get('/solicitudes');

        $respuesta->assertOk()->assertSee($libro->titulo)->assertSee($ejemplar->cota);

        $this->actingAs($this->userWithRole('director'))->get('/solicitudes')->assertOk();
    }

    public function test_the_list_filters_by_state_and_reader(): void
    {
        $bibliotecario = $this->userWithRole('bibliotecario');
        $lector = $this->userWithRole('lector');
        $otroLector = $this->userWithRole('lector');

        $enRevision = SolicitudLectura::factory()->paraLector($lector)->enRevision()->create();
        $rechazada = SolicitudLectura::factory()->paraLector($lector)->rechazada()->create();
        SolicitudLectura::factory()->paraLector($otroLector)->rechazada()->create();

        $respuesta = $this->actingAs($bibliotecario)->get('/solicitudes?estado=RECHAZADA&lector='.$lector->cedula);

        $respuesta->assertOk();

        /** @var \Illuminate\Pagination\LengthAwarePaginator $solicitudes */
        $solicitudes = $respuesta->viewData('solicitudes');

        $this->assertSame([$rechazada->id], $solicitudes->pluck('id')->all());
        $this->assertNotContains($enRevision->id, $solicitudes->pluck('id')->all());
    }

    public function test_a_librarian_sees_the_request_detail(): void
    {
        $bibliotecario = $this->userWithRole('bibliotecario');
        $lector = $this->userWithRole('lector');
        [$libro, $ejemplar] = $this->libroConEjemplar();

        $solicitud = SolicitudLectura::factory()
            ->paraLector($lector)
            ->paraEjemplar($ejemplar)
            ->create();

        $this->actingAs($bibliotecario)
            ->get(route('solicitudes.mostrar', $solicitud))
            ->assertOk()
            ->assertSee($lector->nombre_completo)
            ->assertSee($lector->cedula)
            ->assertSee($lector->email)
            ->assertSee($libro->titulo)
            ->assertSee($ejemplar->cota)
            ->assertSee('En revisión');
    }

    public function test_a_librarian_approves_a_request(): void
    {
        $bibliotecario = $this->userWithRole('bibliotecario');
        $lector = $this->userWithRole('lector');
        [$libro, $ejemplar] = $this->libroConEjemplar();

        $solicitud = SolicitudLectura::factory()
            ->paraLector($lector)
            ->paraEjemplar($ejemplar)
            ->create();

        $this->actingAs($bibliotecario)
            ->patch(route('solicitudes.aprobar', $solicitud))
            ->assertRedirect(route('solicitudes.mostrar', $solicitud))
            ->assertSessionHas('success');

        $aprobada = $solicitud->fresh();

        $this->assertSame(SolicitudLectura::ESTADO_APROBADA, $aprobada->estado);
        $this->assertSame($bibliotecario->id, $aprobada->revisado_por_id);
        $this->assertNotNull($aprobada->revisada_en);
        $this->assertSame($libro->id, $aprobada->libro_id);
    }

    public function test_nobody_approves_their_own_request(): void
    {
        $bibliotecario = $this->userWithRole('bibliotecario');
        [$libro, $ejemplar] = $this->libroConEjemplar();

        $solicitud = SolicitudLectura::factory()
            ->paraLector($bibliotecario)
            ->paraEjemplar($ejemplar)
            ->create();

        $this->actingAs($bibliotecario)
            ->patch(route('solicitudes.aprobar', $solicitud))
            ->assertRedirect(route('solicitudes.mostrar', $solicitud))
            ->assertSessionHas('error');

        $this->assertSame(SolicitudLectura::ESTADO_EN_REVISION, $solicitud->fresh()->estado);
        $this->assertNull($solicitud->fresh()->revisado_por_id);
        $this->assertSame($libro->id, $solicitud->libro_id);
    }

    public function test_a_rejection_requires_a_motive(): void
    {
        $bibliotecario = $this->userWithRole('bibliotecario');
        $solicitud = SolicitudLectura::factory()->enRevision()->create();

        $this->actingAs($bibliotecario)
            ->patch(route('solicitudes.rechazar', $solicitud))
            ->assertSessionHasErrors('motivo_rechazo');

        $this->actingAs($bibliotecario)
            ->patch(route('solicitudes.rechazar', $solicitud), ['motivo_rechazo' => 'no'])
            ->assertSessionHasErrors('motivo_rechazo');

        $this->assertSame(SolicitudLectura::ESTADO_EN_REVISION, $solicitud->fresh()->estado);
    }

    public function test_a_rejection_saves_the_motive_visible_to_the_reader(): void
    {
        $bibliotecario = $this->userWithRole('bibliotecario');
        $lector = $this->userWithRole('lector');
        [$libro, $ejemplar] = $this->libroConEjemplar();

        $solicitud = SolicitudLectura::factory()
            ->paraLector($lector)
            ->paraEjemplar($ejemplar)
            ->create();

        $motivo = 'El ejemplar presenta daños en la portada.';

        $this->actingAs($bibliotecario)
            ->patch(route('solicitudes.rechazar', $solicitud), ['motivo_rechazo' => $motivo])
            ->assertRedirect(route('solicitudes.mostrar', $solicitud))
            ->assertSessionHas('success');

        $rechazada = $solicitud->fresh();

        $this->assertSame(SolicitudLectura::ESTADO_RECHAZADA, $rechazada->estado);
        $this->assertSame($motivo, $rechazada->motivo_rechazo);

        $this->actingAs($lector)
            ->get(route('solicitudes.mias'))
            ->assertOk()
            ->assertSee($motivo)
            ->assertSee('Rechazada');

        $this->actingAs($lector)
            ->get(route('solicitudes.mia', $solicitud))
            ->assertOk()
            ->assertSee('Motivo del rechazo')
            ->assertSee($motivo)
            ->assertDontSee($lector->email);
    }

    public function test_delivery_creates_the_reading(): void
    {
        $bibliotecario = $this->userWithRole('bibliotecario');
        $lector = $this->userWithRole('lector');
        [$libro, $ejemplar] = $this->libroConEjemplar();

        $solicitud = SolicitudLectura::factory()
            ->paraLector($lector)
            ->paraEjemplar($ejemplar)
            ->aprobada($bibliotecario)
            ->create();

        $this->actingAs($bibliotecario)
            ->patch(route('solicitudes.entregar', $solicitud))
            ->assertRedirect(route('solicitudes.mostrar', $solicitud))
            ->assertSessionHas('success');

        $entregada = $solicitud->fresh();

        $this->assertSame(SolicitudLectura::ESTADO_ENTREGADA, $entregada->estado);
        $this->assertNotNull($entregada->entregada_en);
        $this->assertNotNull($entregada->lectura_id);
        $this->assertSame($libro->id, $entregada->libro_id);

        $lectura = Lectura::findOrFail($entregada->lectura_id);

        $this->assertSame($lector->id, $lectura->lector_id);
        $this->assertSame($ejemplar->id, $lectura->ejemplar_id);
        $this->assertTrue($lectura->estaActiva());
    }

    public function test_mis_solicitudes_only_lists_the_own_requests(): void
    {
        $lector = $this->userWithRole('lector');
        $otroLector = $this->userWithRole('lector');

        $propia = SolicitudLectura::factory()->paraLector($lector)->create();
        $ajena = SolicitudLectura::factory()->paraLector($otroLector)->create();

        $this->actingAs($lector)
            ->get('/mis-solicitudes')
            ->assertOk()
            ->assertSee($propia->libro->titulo)
            ->assertDontSee($ajena->libro->titulo);
    }

    public function test_a_reader_cannot_view_another_readers_request(): void
    {
        $lector = $this->userWithRole('lector');
        $ajena = SolicitudLectura::factory()->paraLector($this->userWithRole('lector'))->create();

        $this->actingAs($lector)
            ->get(route('solicitudes.mia', $ajena))
            ->assertForbidden();
    }
}
