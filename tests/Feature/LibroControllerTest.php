<?php

namespace Tests\Feature;

use App\Models\Autor;
use App\Models\CategoriaLibro;
use App\Models\ColeccionLibro;
use App\Models\Ejemplar;
use App\Models\Libro;
use App\Models\Permiso;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibroControllerTest extends TestCase
{
    use RefreshDatabase;

    protected Rol $superAdminRole;

    protected Rol $adminRole;

    protected Rol $lectorRole;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdminRole = Rol::create(['nombre' => 'director', 'descripcion' => 'Acceso total']);
        $this->adminRole = Rol::create(['nombre' => 'bibliotecario', 'descripcion' => 'Gestión']);
        $this->lectorRole = Rol::create(['nombre' => 'lector', 'descripcion' => 'Consulta']);

        $this->seedPermissions();
    }

    private function seedPermissions(): void
    {
        $lector = [
            'consultar_catalogo', 'consultar_disponibilidad', 'consultar_informacion_institucional',
            'consultar_estado_propio', 'leer_en_sala',
        ];

        $bibliotecario = array_merge($lector, [
            'gestionar_lecturas', 'gestionar_devoluciones', 'gestionar_libros',
            'gestionar_ejemplares', 'gestionar_categorias', 'registrar_donaciones',
        ]);

        $director = array_merge($bibliotecario, [
            'decidir_donaciones', 'gestionar_usuarios', 'gestionar_roles_usuarios',
            'gestionar_permisos_roles', 'gestionar_reportes', 'consultar_historial',
            'gestionar_incidencias_sanciones', 'administrar_reglas_sancion',
        ]);

        foreach ($director as $code) {
            Permiso::firstOrCreate(['codigo' => $code], ['descripcion' => $code]);
        }

        $this->superAdminRole->permisos()->sync(Permiso::whereIn('codigo', $director)->pluck('id'));
        $this->adminRole->permisos()->sync(Permiso::whereIn('codigo', $bibliotecario)->pluck('id'));
        $this->lectorRole->permisos()->sync(Permiso::whereIn('codigo', $lector)->pluck('id'));
    }

    private function userWithRole(Rol $role): Usuario
    {
        return Usuario::factory()->create(['rol_id' => $role->id]);
    }

    /**
     * @return array<string, mixed>
     */
    private function libroPayload(array $overrides = []): array
    {
        return array_merge([
            'titulo' => 'Cien Años de Soledad',
            'isbn' => '9780307474728',
            'edicion' => '1a edición',
            'ciudad_publicacion' => 'Buenos Aires',
            'editorial' => 'Sudamericana',
            'anio_publicacion' => 1967,
            'numero_paginas' => 471,
            'volumen' => null,
            'observaciones' => 'Novela del realismo mágico.',
            'codigo_dewey_cutter' => '863.6 G216',
        ], $overrides);
    }

    public function test_listado_de_libros_exige_autenticacion(): void
    {
        $this->get('/libros')->assertRedirect('/login');
    }

    public function test_lector_no_puede_acceder_a_la_gestion_de_libros(): void
    {
        $this->actingAs($this->userWithRole($this->lectorRole))
            ->get('/libros')
            ->assertForbidden();

        $this->actingAs($this->userWithRole($this->lectorRole))
            ->get('/libros/crear')
            ->assertForbidden();
    }

    public function test_director_puede_ver_el_listado_de_libros(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/libros')
            ->assertOk();
    }

    public function test_director_puede_registrar_un_libro_con_todos_los_pivotes(): void
    {
        $autores = Autor::factory()->count(2)->create();
        $categoria = CategoriaLibro::factory()->create();
        $colecciones = ColeccionLibro::factory()->count(2)->create();

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/libros', $this->libroPayload([
                'autores' => $autores->pluck('id')->all(),
                'categorias' => [$categoria->id],
                'colecciones' => $colecciones->pluck('id')->all(),
            ]))
            ->assertRedirect('/libros')
            ->assertSessionHas('success');

        $libro = Libro::where('isbn', '9780307474728')->firstOrFail();

        $this->assertSame('Cien Años de Soledad', $libro->titulo);
        $this->assertSame(1967, $libro->anio_publicacion);
        $this->assertSame(471, $libro->numero_paginas);
        $this->assertCount(2, $libro->autores);
        $this->assertCount(1, $libro->categorias);
        $this->assertCount(2, $libro->colecciones);
    }

    public function test_bibliotecario_puede_gestionar_libros(): void
    {
        $this->actingAs($this->userWithRole($this->adminRole))
            ->get('/libros/crear')
            ->assertOk();

        $this->actingAs($this->userWithRole($this->adminRole))
            ->post('/libros', $this->libroPayload(['isbn' => '9780000000003']))
            ->assertRedirect('/libros')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('libros', ['isbn' => '9780000000003']);
    }

    public function test_libro_se_crea_sin_isbn(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/libros', $this->libroPayload(['titulo' => 'Obra sin ISBN', 'isbn' => null]))
            ->assertRedirect('/libros')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('libros', ['titulo' => 'Obra sin ISBN', 'isbn' => null]);
    }

    public function test_titulo_es_obligatorio_al_crear(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/libros', [])
            ->assertSessionHasErrors(['titulo']);

        $this->assertDatabaseCount('libros', 0);
    }

    public function test_anio_publicacion_y_numero_paginas_se_validan(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/libros', $this->libroPayload([
                'anio_publicacion' => 999,
                'numero_paginas' => 0,
            ]))
            ->assertSessionHasErrors(['anio_publicacion', 'numero_paginas']);
    }

    public function test_isbn_debe_ser_unico_al_registrar(): void
    {
        Libro::factory()->create(['isbn' => '9780307474728']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/libros', $this->libroPayload())
            ->assertSessionHasErrors('isbn');
    }

    public function test_isbn_puede_reutilizarse_tras_eliminacion_logica(): void
    {
        Libro::factory()->create(['isbn' => '9780307474728'])->delete();

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/libros', $this->libroPayload())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('libros', ['isbn' => '9780307474728']);
    }

    public function test_director_puede_actualizar_un_libro_y_sincronizar_pivotes(): void
    {
        $libro = Libro::factory()->create();
        $autor = Autor::factory()->create();
        $categoria = CategoriaLibro::factory()->create();
        $coleccion = ColeccionLibro::factory()->create();

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->put("/libros/{$libro->id}", $this->libroPayload([
                'titulo' => 'El Amor en los Tiempos del Cólera',
                'autores' => [$autor->id],
                'categorias' => [$categoria->id],
                'colecciones' => [$coleccion->id],
            ]))
            ->assertRedirect('/libros')
            ->assertSessionHas('success');

        $libro->refresh();

        $this->assertSame('El Amor en los Tiempos del Cólera', $libro->titulo);
        $this->assertTrue($libro->autores()->whereKey($autor->id)->exists());
        $this->assertTrue($libro->categorias()->whereKey($categoria->id)->exists());
        $this->assertTrue($libro->colecciones()->whereKey($coleccion->id)->exists());
    }

    public function test_actualizacion_ignora_el_isbn_propio(): void
    {
        $libro = Libro::factory()->create(['isbn' => '9780307474728']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->put("/libros/{$libro->id}", $this->libroPayload())
            ->assertSessionHasNoErrors()
            ->assertRedirect('/libros');
    }

    public function test_director_puede_eliminar_logicamente_un_libro(): void
    {
        $libro = Libro::factory()->create();

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->delete("/libros/{$libro->id}")
            ->assertRedirect('/libros')
            ->assertSessionHas('success');

        $this->assertSoftDeleted('libros', ['id' => $libro->id]);
    }

    public function test_director_puede_ver_un_libro_con_sus_ejemplares(): void
    {
        $libro = Libro::factory()->create(['titulo' => 'Libro Visible']);
        Ejemplar::factory()->create(['libro_id' => $libro->id]);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get("/libros/{$libro->id}")
            ->assertOk()
            ->assertSee('Libro Visible')
            ->assertSee($libro->isbn);
    }

    public function test_detalle_devuelve_404_para_libro_eliminado(): void
    {
        $libro = Libro::factory()->create();
        $libro->delete();

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get("/libros/{$libro->id}")
            ->assertNotFound();
    }

    public function test_listado_soporta_filtro_de_busqueda(): void
    {
        Libro::factory()->create(['titulo' => 'Cien Años de Soledad', 'isbn' => '9780307474728']);
        Libro::factory()->create(['titulo' => 'Otro Libro', 'isbn' => '9780000000000']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/libros?search=soledad')
            ->assertOk()
            ->assertSee('Cien Años de Soledad')
            ->assertDontSee('Otro Libro');
    }

    public function test_listado_pagina_quince_registros_por_pagina(): void
    {
        Libro::factory()->count(16)->create();

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/libros')
            ->assertOk()
            ->assertViewHas('libros', function ($paginator) {
                return $paginator->perPage() === 15 && $paginator->total() === 16;
            });
    }

    public function test_listado_filtra_por_autor(): void
    {
        $autor = Autor::factory()->create();
        $matching = Libro::factory()->create(['titulo' => 'Libro del Autor']);
        $matching->autores()->attach($autor->id);
        Libro::factory()->create(['titulo' => 'Libro sin Autor']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get("/libros?autor_id={$autor->id}")
            ->assertOk()
            ->assertSee('Libro del Autor')
            ->assertDontSee('Libro sin Autor');
    }

    public function test_listado_filtra_por_categoria(): void
    {
        $categoria = CategoriaLibro::factory()->create();
        $matching = Libro::factory()->create(['titulo' => 'Libro Categorizado']);
        $matching->categorias()->attach($categoria->id);
        Libro::factory()->create(['titulo' => 'Libro sin Categoría']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get("/libros?categoria_libro_id={$categoria->id}")
            ->assertOk()
            ->assertSee('Libro Categorizado')
            ->assertDontSee('Libro sin Categoría');
    }

    public function test_listado_filtra_por_coleccion(): void
    {
        $coleccion = ColeccionLibro::factory()->create();
        $matching = Libro::factory()->create(['titulo' => 'Libro en Colección']);
        $matching->colecciones()->attach($coleccion->id);
        Libro::factory()->create(['titulo' => 'Libro Fuera de Colección']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get("/libros?coleccion_libro_id={$coleccion->id}")
            ->assertOk()
            ->assertSee('Libro en Colección')
            ->assertDontSee('Libro Fuera de Colección');
    }

    public function test_listado_combina_busqueda_con_filtros(): void
    {
        $autor = Autor::factory()->create();
        $matching = Libro::factory()->create(['titulo' => 'Crónica del Autor']);
        $matching->autores()->attach($autor->id);
        Libro::factory()->create(['titulo' => 'Crónica Ajena']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/libros?search='.urlencode('crónica')."&autor_id={$autor->id}")
            ->assertOk()
            ->assertSee('Crónica del Autor')
            ->assertDontSee('Crónica Ajena');
    }

    public function test_listado_rechaza_valores_de_filtro_invalidos(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/libros?autor_id=999999&coleccion_libro_id=999999')
            ->assertSessionHasErrors(['autor_id', 'coleccion_libro_id']);
    }

    public function test_registrar_sin_pivotes_crea_libro(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/libros', array_merge(
                $this->libroPayload(['isbn' => '9780000000001']),
                ['autores' => [], 'categorias' => [], 'colecciones' => []]
            ))
            ->assertRedirect('/libros')
            ->assertSessionHas('success');

        $libro = Libro::where('isbn', '9780000000001')->firstOrFail();

        $this->assertCount(0, $libro->autores);
        $this->assertCount(0, $libro->categorias);
        $this->assertCount(0, $libro->colecciones);
    }

    public function test_actualizar_desvincula_pivotes_vacios(): void
    {
        $autor = Autor::factory()->create();
        $libro = Libro::factory()->create(['isbn' => '9780000000002']);
        $libro->autores()->attach($autor->id);

        $payload = $this->libroPayload(['isbn' => '9780000000002', 'titulo' => 'Título Actualizado']);
        $payload['autores'] = [];
        $payload['categorias'] = [];
        $payload['colecciones'] = [];

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->put("/libros/{$libro->id}", $payload)
            ->assertRedirect('/libros');

        $this->assertCount(0, $libro->refresh()->autores);
    }

    public function test_detalle_muestra_ejemplares(): void
    {
        $libro = Libro::factory()->create(['titulo' => 'Libro Con Ejemplares']);
        Ejemplar::factory()->create(['libro_id' => $libro->id]);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get("/libros/{$libro->id}")
            ->assertOk()
            ->assertSee('Libro Con Ejemplares');
    }

    public function test_formulario_de_creacion_muestra_los_buscadores(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/libros/crear')
            ->assertOk()
            ->assertSee('Buscar autores…')
            ->assertSee('Buscar categorías…')
            ->assertSee('Buscar colecciones…');
    }

    public function test_formulario_muestra_autores_con_apellido(): void
    {
        Autor::factory()->create([
            'nombre' => 'Gabriel',
            'apellido' => 'García Márquez',
        ]);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/libros/crear')
            ->assertOk()
            ->assertSee('Gabriel García Márquez');
    }
}
