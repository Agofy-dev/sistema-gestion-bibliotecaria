<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Permiso;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermisoControllerTest extends TestCase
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
            Permiso::create(['codigo' => $codigo, 'descripcion' => "Descripción de {$codigo}"]);
        }

        $this->director->permisos()->sync(Permiso::pluck('id'));
        $this->bibliotecario->permisos()->sync(
            Permiso::whereIn('codigo', ['gestionar_libros', 'gestionar_lecturas', 'gestionar_devoluciones'])->pluck('id')
        );
        $this->lector->permisos()->sync(
            Permiso::whereIn('codigo', ['consultar_catalogo', 'consultar_estado_propio'])->pluck('id')
        );
    }

    private function usuarioConRol(Rol $rol): Usuario
    {
        return Usuario::factory()->create(['rol_id' => $rol->id]);
    }

    public function test_listado_de_permisos_exige_autenticacion(): void
    {
        $this->get('/permisos')->assertRedirect('/login');
    }

    public function test_director_puede_ver_el_listado_de_permisos(): void
    {
        $this->actingAs($this->usuarioConRol($this->director))
            ->get('/permisos')
            ->assertOk()
            ->assertSee('Consultar catálogo')
            ->assertSee('Administrar reglas de sanción');
    }

    public function test_bibliotecario_no_puede_ver_el_listado_de_permisos(): void
    {
        $this->actingAs($this->usuarioConRol($this->bibliotecario))
            ->get('/permisos')
            ->assertForbidden();
    }

    public function test_lector_no_puede_ver_el_listado_de_permisos(): void
    {
        $this->actingAs($this->usuarioConRol($this->lector))
            ->get('/permisos')
            ->assertForbidden();
    }

    public function test_el_catalogo_tiene_19_permisos(): void
    {
        $this->assertSame(19, Permiso::count());
    }

    public function test_las_rutas_crud_de_permisos_estan_retiradas(): void
    {
        $this->actingAs($this->usuarioConRol($this->director))
            ->get('/permisos/crear')
            ->assertNotFound();

        $this->actingAs($this->usuarioConRol($this->director))
            ->post('/permisos', ['nombre' => 'nuevo'])
            ->assertStatus(405);
    }
}
