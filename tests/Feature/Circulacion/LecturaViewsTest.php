<?php

declare(strict_types=1);

namespace Tests\Feature\Circulacion;

use App\Models\Libro;
use App\Models\Ejemplar;
use App\Models\Inspeccion;
use App\Models\Lectura;
use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolPermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LecturaViewsTest extends TestCase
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

    public function test_the_index_lists_readings_and_replaces_transactions_in_the_sidebar(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reading = Lectura::factory()->create();

        $response = $this->actingAs($librarian)->get('/lecturas');

        $response
            ->assertOk()
            ->assertSee('Lecturas en sala')
            ->assertSee($reading->lector->nombre_completo)
            ->assertSee($reading->ejemplar->codigo_barras)
            ->assertSee('Lecturas')
            ->assertDontSee('Transacciones')
            ->assertSee('Registrar lectura');
    }

    public function test_the_index_filters_by_state_and_reader(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $active = Lectura::factory()->create();
        $finalized = Lectura::factory()->finalizada()->create();

        $this->actingAs($librarian)
            ->get('/lecturas?estado=activa')
            ->assertOk()
            ->assertSee($active->lector->cedula)
            ->assertDontSee($finalized->lector->cedula);

        $this->actingAs($librarian)
            ->get('/lecturas?lector='.urlencode($finalized->lector->cedula))
            ->assertOk()
            ->assertSee($finalized->lector->cedula);
    }

    public function test_the_create_form_searches_readers_and_available_copies(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reader = $this->userWithRole('lector');
        $ejemplar = Ejemplar::factory()->create([
            'libro_id' => Libro::factory()->create(['titulo' => 'Obra buscable'])->id,
        ]);

        $response = $this->actingAs($librarian)
            ->get('/lecturas/crear?'.http_build_query([
                'busqueda_lector' => $reader->cedula,
                'busqueda_ejemplar' => 'Obra buscable',
            ]));

        $response
            ->assertOk()
            ->assertSee('Registrar lectura')
            ->assertSee($reader->cedula)
            ->assertSee($ejemplar->codigo_barras)
            ->assertSee('solo pueden ser registrados por el Director');
    }

    public function test_the_create_form_hides_copies_with_an_active_reading(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $busy = Ejemplar::factory()->create(['codigo_barras' => 'BC-OCUPADO']);
        Lectura::factory()->paraEjemplar($busy)->create();
        Ejemplar::factory()->create(['codigo_barras' => 'BC-LIBRE']);

        $this->actingAs($librarian)
            ->get('/lecturas/crear')
            ->assertOk()
            ->assertSee('BC-LIBRE')
            ->assertDontSee('BC-OCUPADO');
    }

    public function test_the_show_page_offers_the_finalization_form_for_an_active_reading(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reading = Lectura::factory()->create();

        $this->actingAs($librarian)
            ->get("/lecturas/{$reading->id}")
            ->assertOk()
            ->assertSee('Detalle de la lectura')
            ->assertSee($reading->lector->nombre_completo)
            ->assertSee('Finalizar con inspección')
            ->assertSee('Sin inspecciones registradas');
    }

    public function test_the_show_page_renders_the_timeline_and_correction_form(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reading = Lectura::factory()->finalizada()->create();
        Inspeccion::factory()->conDanios()->create([
            'lectura_id' => $reading->id,
            'observaciones' => 'Desgaste en el lomo.',
        ]);

        $this->actingAs($librarian)
            ->get("/lecturas/{$reading->id}")
            ->assertOk()
            ->assertSee('Desgaste en el lomo.')
            ->assertSee('Con daños')
            ->assertSee('Original')
            ->assertSee('Válida')
            ->assertSee('Registrar corrección')
            ->assertDontSee('Finalizar con inspección');
    }

    public function test_a_corrected_inspection_is_shown_without_a_new_correction_form(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reading = Lectura::factory()->finalizada()->create();
        $original = Inspeccion::factory()->conDanios()->create(['lectura_id' => $reading->id]);
        Inspeccion::factory()->corrigiendo($original)->create([
            'resultado' => Inspeccion::RESULTADO_BUENAS_CONDICIONES,
            'observaciones' => 'El daño era superficial.',
        ]);

        $this->actingAs($librarian)
            ->get("/lecturas/{$reading->id}")
            ->assertOk()
            ->assertSee('Corrección de #'.$original->id)
            ->assertSee('El daño era superficial.')
            ->assertDontSee('Registrar corrección');
    }

    public function test_a_restricted_reading_hides_the_inspection_forms_from_a_librarian(): void
    {
        $librarian = $this->userWithRole('bibliotecario');
        $reading = Lectura::factory()
            ->paraEjemplar(Ejemplar::factory()->restringido()->create())
            ->create();

        $this->actingAs($librarian)
            ->get("/lecturas/{$reading->id}")
            ->assertOk()
            ->assertSee('solo el Director')
            ->assertDontSee('Finalizar con inspección');
    }

    public function test_a_lector_cannot_view_the_reading_screens(): void
    {
        $lector = $this->userWithRole('lector');
        $reading = Lectura::factory()->create();

        $this->actingAs($lector)->get("/lecturas/{$reading->id}")->assertForbidden();
    }
}
