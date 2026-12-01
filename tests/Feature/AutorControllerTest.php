<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Permiso;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorControllerTest extends TestCase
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

    public function test_authors_index_requires_authentication(): void
    {
        $this->get('/authors')->assertRedirect('/login');
    }

    public function test_lector_cannot_access_authors_management(): void
    {
        $this->actingAs($this->userWithRole($this->lectorRole))
            ->get('/authors')
            ->assertForbidden();

        $this->actingAs($this->userWithRole($this->lectorRole))
            ->get('/authors/create')
            ->assertForbidden();
    }

    public function test_super_admin_can_view_authors_index(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/authors')
            ->assertOk();
    }

    public function test_admin_can_view_authors_index(): void
    {
        $this->actingAs($this->userWithRole($this->adminRole))
            ->get('/authors')
            ->assertOk();
    }

    public function test_super_admin_can_store_an_author(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/authors', [
                'nombre' => 'Gabriel García Márquez',
            ])
            ->assertRedirect('/authors')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('autores', ['nombre' => 'Gabriel García Márquez']);
    }

    public function test_super_admin_can_update_an_author(): void
    {
        $author = Author::create(['nombre' => 'Autor']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->put("/authors/{$author->id}", [
                'nombre' => 'Autor Actualizado',
            ])
            ->assertRedirect('/authors')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('autores', ['id' => $author->id, 'nombre' => 'Autor Actualizado']);
    }

    public function test_super_admin_can_soft_delete_an_author(): void
    {
        $author = Author::create(['nombre' => 'Autor']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->delete("/authors/{$author->id}")
            ->assertRedirect('/authors')
            ->assertSessionHas('success');

        $this->assertSoftDeleted('autores', ['id' => $author->id]);
    }

    public function test_author_name_must_be_unique_on_store(): void
    {
        Author::create(['nombre' => 'Autor Existente']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/authors', [
                'nombre' => 'Autor Existente',
            ])
            ->assertSessionHasErrors('nombre');
    }

    public function test_update_ignores_own_name(): void
    {
        $author = Author::create(['nombre' => 'Autor']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->put("/authors/{$author->id}", [
                'nombre' => 'Autor',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/authors');
    }

    public function test_super_admin_can_view_an_author(): void
    {
        $author = Author::create(['nombre' => 'Autor Visible']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get("/authors/{$author->id}")
            ->assertOk()
            ->assertSee('Autor Visible');
    }

    public function test_show_returns_404_for_soft_deleted_author(): void
    {
        $author = Author::create(['nombre' => 'Autor Borrado']);
        $author->delete();

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get("/authors/{$author->id}")
            ->assertNotFound();
    }

    public function test_index_supports_search_filter(): void
    {
        Author::create(['nombre' => 'Gabriel García Márquez']);
        Author::create(['nombre' => 'Otro Autor']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/authors?search='.urlencode('garcía'))
            ->assertOk()
            ->assertSee('Gabriel García Márquez')
            ->assertDontSee('Otro Autor');
    }

    public function test_index_paginates_fifteen_records_per_page(): void
    {
        Author::factory()->count(16)->create();

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/authors')
            ->assertOk()
            ->assertViewHas('authors', function ($paginator) {
                return $paginator->perPage() === 15 && $paginator->total() === 16;
            });
    }

    public function test_index_validates_search(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/authors?search='.str_repeat('a', 256))
            ->assertSessionHasErrors('search');
    }
}
