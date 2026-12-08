<?php

declare(strict_types=1);

namespace Tests\Feature\Catalogo;

use App\Models\Autor;
use App\Models\CategoriaLibro;
use App\Models\ColeccionLibro;
use App\Models\Ejemplar;
use App\Models\Inspeccion;
use App\Models\Libro;
use App\Models\Permiso;
use App\Models\Lectura;
use App\Models\Rol;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolPermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F4 · CU-04/CU-05: catálogo y disponibilidad de solo lectura.
 */
class CatalogoControllerTest extends TestCase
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

    public function test_invitados_son_redirigidos_al_login(): void
    {
        $libro = Libro::factory()->create();

        $this->get('/catalogo')->assertRedirect('/login');
        $this->get('/catalogo/'.$libro->id)->assertRedirect('/login');
    }

    public function test_los_tres_roles_pueden_consultar_el_catalogo(): void
    {
        $libro = Libro::factory()->create(['titulo' => 'Obra visible para todos']);

        foreach (['lector', 'bibliotecario', 'director'] as $roleKey) {
            $user = $this->userWithRole($roleKey);

            $this->actingAs($user)->get('/catalogo')->assertOk()->assertSee('Obra visible para todos');
            $this->actingAs($user)->get('/catalogo/'.$libro->id)->assertOk()->assertSee('Obra visible para todos');
        }
    }

    public function test_rol_sin_consultar_catalogo_es_rechazado(): void
    {
        $libro = Libro::factory()->create();
        $permission = Permiso::query()->where('codigo', 'consultar_catalogo')->firstOrFail();
        Rol::porClave('lector')->permisos()->detach($permission->id);

        $lector = $this->userWithRole('lector');

        $this->actingAs($lector)->get('/catalogo')->assertForbidden();
        $this->actingAs($lector)->get('/catalogo/'.$libro->id)->assertForbidden();
    }

    public function test_busqueda_por_titulo_autor_categoria_y_coleccion(): void
    {
        $autor = Autor::factory()->create(['nombre' => 'José Antonio Ramos Sucre']);
        $categoria = CategoriaLibro::factory()->create(['nombre' => 'Poesía']);
        $coleccion = ColeccionLibro::factory()->create(['nombre' => 'Obras patrimoniales']);

        $matching = Libro::factory()->create(['titulo' => 'Obras completas']);
        $matching->autores()->attach($autor->id);
        $matching->categorias()->attach($categoria->id);
        $matching->colecciones()->attach($coleccion->id);

        $other = Libro::factory()->create(['titulo' => 'Cumaná y su historia']);

        $lector = $this->userWithRole('lector');

        $this->actingAs($lector)->get('/catalogo?search=Obras')
            ->assertOk()->assertSee('Obras completas')->assertDontSee('Cumaná y su historia');

        $this->actingAs($lector)->get('/catalogo?autor_id='.$autor->id)
            ->assertOk()->assertSee('Obras completas')->assertDontSee('Cumaná y su historia');

        $this->actingAs($lector)->get('/catalogo?categoria_libro_id='.$categoria->id)
            ->assertOk()->assertSee('Obras completas')->assertDontSee('Cumaná y su historia');

        $this->actingAs($lector)->get('/catalogo?coleccion_libro_id='.$coleccion->id)
            ->assertOk()->assertSee('Obras completas')->assertDontSee('Cumaná y su historia');

        $this->actingAs($lector)->get('/catalogo?search=No existe')
            ->assertOk()->assertSee('Sin resultados');
    }

    public function test_catalogo_esta_paginado(): void
    {
        Libro::factory()->count(14)->create();
        $lector = $this->userWithRole('lector');

        $first = $this->actingAs($lector)->get('/catalogo');
        $first->assertOk();
        $this->assertCount(12, $first->viewData('libros')->items());

        $second = $this->actingAs($lector)->get('/catalogo?page=2');
        $second->assertOk();
        $this->assertCount(2, $second->viewData('libros')->items());
    }

    public function test_disponibilidad_es_derivada_y_ejemplares_restringidos_se_marcan(): void
    {
        $libro = Libro::factory()->create(['titulo' => 'Obra con ejemplares']);

        $available = Ejemplar::factory()->create([
            'libro_id' => $libro->id,
            'cota' => 'BC-INTERNO-01',
        ]);
        $occupied = Ejemplar::factory()->create([
            'libro_id' => $libro->id,
            'cota' => 'BC-INTERNO-02',
        ]);
        $lost = Ejemplar::factory()->perdido()->create([
            'libro_id' => $libro->id,
            'cota' => 'BC-INTERNO-03',
        ]);
        $restricted = Ejemplar::factory()->restringido()->create([
            'libro_id' => $libro->id,
            'cota' => 'BC-INTERNO-04',
        ]);

        Lectura::factory()->create(['ejemplar_id' => $occupied->id]);

        $lector = $this->userWithRole('lector');

        $response = $this->actingAs($lector)->get('/catalogo/'.$libro->id);

        $response->assertOk()
            ->assertSee('Disponible')
            ->assertSee('En sala')
            ->assertSee('No disponible')
            ->assertSee('Solo consulta con el Director')
            ->assertSee('BC-INTERNO-01')
            ->assertSee('BC-INTERNO-02')
            ->assertSee('BC-INTERNO-03')
            ->assertSee('BC-INTERNO-04')
            ->assertSee('Sin inspección');

        $this->assertSame(2, $response->viewData('ejemplaresDisponibles'));
        $this->assertCount(4, $response->viewData('ejemplares'));
        $this->assertTrue($available->fresh()->estaDisponible());
        $this->assertFalse($lost->fresh()->estaDisponible());
        $this->assertTrue($restricted->fresh()->estaDisponible());
        $this->assertTrue($restricted->es_restringido);
    }

    public function test_ejemplar_con_ultima_inspeccion_con_danos_no_esta_disponible(): void
    {
        $libro = Libro::factory()->create();
        $ejemplar = Ejemplar::factory()->create(['libro_id' => $libro->id]);
        $reading = Lectura::factory()->finalizada()->create(['ejemplar_id' => $ejemplar->id]);

        Inspeccion::factory()->create([
            'lectura_id' => $reading->id,
            'inspeccionado_por_id' => $reading->registrado_por_id,
            'resultado' => Inspeccion::RESULTADO_CON_DANOS,
            'inspeccionada_en' => now(),
        ]);

        $lector = $this->userWithRole('lector');
        $response = $this->actingAs($lector)->get('/catalogo/'.$libro->id);

        $response->assertOk()->assertSee('No disponible')->assertSee('Dañado');
        $this->assertSame(0, $response->viewData('ejemplaresDisponibles'));
    }

    public function test_sin_consultar_disponibilidad_solo_se_muestra_la_ficha(): void
    {
        $libro = Libro::factory()->create();
        Ejemplar::factory()->restringido()->create([
            'libro_id' => $libro->id,
            'cota' => 'BC-PRIVADO-99',
        ]);

        $permission = Permiso::query()->where('codigo', 'consultar_disponibilidad')->firstOrFail();
        Rol::porClave('lector')->permisos()->detach($permission->id);

        $lector = $this->userWithRole('lector');
        $response = $this->actingAs($lector)->get('/catalogo/'.$libro->id);

        $response->assertOk()
            ->assertSee('no tiene el permiso de consulta de disponibilidad')
            ->assertDontSee('Solo consulta con el Director')
            ->assertDontSee('BC-PRIVADO-99');

        $this->assertNull($response->viewData('ejemplaresDisponibles'));
    }

    public function test_catalogo_del_lector_no_tiene_acciones_de_administracion(): void
    {
        $libro = Libro::factory()->create();

        $lector = $this->userWithRole('lector');

        $this->actingAs($lector)->get('/catalogo')
            ->assertOk()
            ->assertDontSee('Nuevo libro')
            ->assertDontSee('Editar')
            ->assertDontSee('Eliminar');

        $this->actingAs($lector)->get('/catalogo/'.$libro->id)
            ->assertOk()
            ->assertDontSee('Editar libro')
            ->assertDontSee('Eliminar');
    }
}
