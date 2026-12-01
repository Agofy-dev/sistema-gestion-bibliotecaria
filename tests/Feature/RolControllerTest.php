<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Permiso;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolControllerTest extends TestCase
{
    use RefreshDatabase;

    private Rol $director;

    private Rol $bibliotecario;

    private Rol $lector;

    protected function setUp(): void
    {
        parent::setUp();

        $this->director = Rol::create(['nombre' => 'director', 'descripcion' => 'Acceso total']);
        $this->bibliotecario = Rol::create(['nombre' => 'bibliotecario', 'descripcion' => 'Gestión']);
        $this->lector = Rol::create(['nombre' => 'lector', 'descripcion' => 'Consulta']);

        $codigos = [
            'consultar_catalogo', 'consultar_disponibilidad', 'consultar_informacion_institucional',
            'consultar_estado_propio', 'leer_en_sala', 'gestionar_lecturas', 'gestionar_devoluciones',
            'gestionar_libros', 'gestionar_ejemplares', 'gestionar_categorias',
            'registrar_donaciones', 'decidir_donaciones', 'gestionar_usuarios',
            'gestionar_roles_usuarios', 'gestionar_permisos_roles', 'gestionar_reportes',
            'consultar_historial', 'gestionar_incidencias_sanciones', 'administrar_reglas_sancion',
        ];

        foreach ($codigos as $codigo) {
            Permiso::create(['codigo' => $codigo, 'descripcion' => $codigo]);
        }

        $this->director->permisos()->sync(Permiso::pluck('id'));
        $this->bibliotecario->permisos()->sync(
            Permiso::whereIn('codigo', [
                'consultar_catalogo', 'consultar_disponibilidad', 'consultar_informacion_institucional',
                'consultar_estado_propio', 'leer_en_sala', 'gestionar_lecturas', 'gestionar_devoluciones',
                'gestionar_libros', 'gestionar_ejemplares', 'gestionar_categorias', 'registrar_donaciones',
            ])->pluck('id')
        );
        $this->lector->permisos()->sync(
            Permiso::whereIn('codigo', [
                'consultar_catalogo', 'consultar_disponibilidad', 'consultar_informacion_institucional',
                'consultar_estado_propio', 'leer_en_sala',
            ])->pluck('id')
        );
    }

    private function usuarioConRol(Rol $rol): Usuario
    {
        return Usuario::factory()->create(['rol_id' => $rol->id]);
    }

    public function test_listado_de_roles_exige_autenticacion(): void
    {
        $this->get('/roles')->assertRedirect('/login');
    }

    public function test_director_puede_ver_el_listado_de_roles(): void
    {
        $this->actingAs($this->usuarioConRol($this->director))
            ->get('/roles')
            ->assertOk()
            ->assertSee('director')
            ->assertSee('bibliotecario')
            ->assertSee('lector');
    }

    public function test_bibliotecario_no_puede_ver_el_listado_de_roles(): void
    {
        $this->actingAs($this->usuarioConRol($this->bibliotecario))
            ->get('/roles')
            ->assertForbidden();
    }

    public function test_lector_no_puede_ver_el_listado_de_roles(): void
    {
        $this->actingAs($this->usuarioConRol($this->lector))
            ->get('/roles')
            ->assertForbidden();
    }

    public function test_director_puede_editar_los_permisos_del_rol(): void
    {
        $this->actingAs($this->usuarioConRol($this->director))
            ->get("/roles/{$this->lector->id}/editar")
            ->assertOk()
            ->assertSee('Consultar catálogo')
            ->assertSee('Lectura en sala');
    }

    public function test_bibliotecario_no_puede_editar_los_permisos_del_rol(): void
    {
        $this->actingAs($this->usuarioConRol($this->bibliotecario))
            ->get("/roles/{$this->lector->id}/editar")
            ->assertForbidden();
    }

    public function test_director_puede_actualizar_la_descripcion_y_sincronizar_permisos(): void
    {
        $seleccionados = Permiso::whereIn('codigo', ['consultar_catalogo', 'consultar_estado_propio'])->pluck('id')->all();

        $this->actingAs($this->usuarioConRol($this->director))
            ->put("/roles/{$this->lector->id}", [
                'descripcion' => 'Lector con consulta básica.',
                'permisos' => $seleccionados,
            ])
            ->assertRedirect('/roles')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('roles', [
            'id' => $this->lector->id,
            'descripcion' => 'Lector con consulta básica.',
        ]);

        $this->assertEqualsCanonicalizing($seleccionados, $this->lector->fresh()->permisos->pluck('id')->all());
    }

    public function test_actualizar_exige_descripcion(): void
    {
        $this->actingAs($this->usuarioConRol($this->director))
            ->put("/roles/{$this->lector->id}", ['descripcion' => ''])
            ->assertSessionHasErrors('descripcion');
    }

    public function test_los_roles_son_fijos_y_las_rutas_crud_estan_retiradas(): void
    {
        $this->actingAs($this->usuarioConRol($this->director))
            ->post('/roles', ['nombre' => 'nuevo'])
            ->assertStatus(405);

        $this->actingAs($this->usuarioConRol($this->director))
            ->delete("/roles/{$this->lector->id}")
            ->assertStatus(405);
    }
}
