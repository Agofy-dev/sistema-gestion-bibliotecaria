<?php

namespace Tests\Feature;

use App\Models\Autor;
use App\Models\Permiso;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutorControllerTest extends TestCase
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

    public function test_listado_de_autores_exige_autenticacion(): void
    {
        $this->get('/autores')->assertRedirect('/login');
    }

    public function test_lector_no_puede_acceder_a_la_gestion_de_autores(): void
    {
        $this->actingAs($this->userWithRole($this->lectorRole))
            ->get('/autores')
            ->assertForbidden();

        $this->actingAs($this->userWithRole($this->lectorRole))
            ->get('/autores/crear')
            ->assertForbidden();
    }

    public function test_director_puede_ver_el_listado_de_autores(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/autores')
            ->assertOk();
    }

    public function test_bibliotecario_puede_ver_el_listado_de_autores(): void
    {
        $this->actingAs($this->userWithRole($this->adminRole))
            ->get('/autores')
            ->assertOk();
    }

    public function test_director_puede_registrar_un_autor(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/autores', [
                'nombre' => 'Gabriel García Márquez',
            ])
            ->assertRedirect('/autores')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('autores', ['nombre' => 'Gabriel García Márquez']);
    }

    public function test_director_puede_actualizar_un_autor(): void
    {
        $autor = Autor::create(['nombre' => 'Autor']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->put("/autores/{$autor->id}", [
                'nombre' => 'Autor Actualizado',
            ])
            ->assertRedirect('/autores')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('autores', ['id' => $autor->id, 'nombre' => 'Autor Actualizado']);
    }

    public function test_director_puede_eliminar_logicamente_un_autor(): void
    {
        $autor = Autor::create(['nombre' => 'Autor']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->delete("/autores/{$autor->id}")
            ->assertRedirect('/autores')
            ->assertSessionHas('success');

        $this->assertSoftDeleted('autores', ['id' => $autor->id]);
    }

    public function test_el_nombre_de_autor_debe_ser_unico_al_registrar(): void
    {
        Autor::create(['nombre' => 'Autor Existente']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/autores', [
                'nombre' => 'Autor Existente',
            ])
            ->assertSessionHasErrors('nombre');
    }

    public function test_actualizacion_ignora_el_nombre_propio(): void
    {
        $autor = Autor::create(['nombre' => 'Autor']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->put("/autores/{$autor->id}", [
                'nombre' => 'Autor',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/autores');
    }

    public function test_director_puede_ver_un_autor(): void
    {
        $autor = Autor::create(['nombre' => 'Autor Visible']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get("/autores/{$autor->id}")
            ->assertOk()
            ->assertSee('Autor Visible');
    }

    public function test_detalle_devuelve_404_para_autor_eliminado(): void
    {
        $autor = Autor::create(['nombre' => 'Autor Borrado']);
        $autor->delete();

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get("/autores/{$autor->id}")
            ->assertNotFound();
    }

    public function test_listado_soporta_filtro_de_busqueda(): void
    {
        Autor::create(['nombre' => 'Gabriel García Márquez']);
        Autor::create(['nombre' => 'Otro Autor']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/autores?search='.urlencode('garcía'))
            ->assertOk()
            ->assertSee('Gabriel García Márquez')
            ->assertDontSee('Otro Autor');
    }

    public function test_listado_pagina_quince_registros_por_pagina(): void
    {
        Autor::factory()->count(16)->create();

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/autores')
            ->assertOk()
            ->assertViewHas('autores', function ($paginator) {
                return $paginator->perPage() === 15 && $paginator->total() === 16;
            });
    }

    public function test_listado_valida_la_busqueda(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/autores?search='.str_repeat('a', 256))
            ->assertSessionHasErrors('search');
    }

    public function test_director_puede_registrar_un_autor_con_datos_completos(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/autores', [
                'nombre' => 'Gabriel',
                'apellido' => 'García Márquez',
                'fecha_nacimiento' => '1927-03-06',
                'nacionalidad' => 'Colombiana',
            ])
            ->assertRedirect('/autores')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('autores', [
            'nombre' => 'Gabriel',
            'apellido' => 'García Márquez',
            'nacionalidad' => 'Colombiana',
        ]);

        $this->assertSame(
            '1927-03-06',
            Autor::where('nombre', 'Gabriel')->where('apellido', 'García Márquez')->first()?->fecha_nacimiento?->format('Y-m-d')
        );
    }

    public function test_permite_homonimos_con_apellidos_distintos(): void
    {
        Autor::create(['nombre' => 'José', 'apellido' => 'Pérez']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/autores', [
                'nombre' => 'José',
                'apellido' => 'Gómez',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/autores');
    }

    public function test_fecha_de_nacimiento_no_puede_ser_futura(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/autores', [
                'nombre' => 'Autor Futuro',
                'fecha_nacimiento' => now()->addDay()->format('Y-m-d'),
            ])
            ->assertSessionHasErrors('fecha_nacimiento');
    }
}
