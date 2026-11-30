<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorControllerTest extends TestCase
{
    use RefreshDatabase;

    protected Role $superAdminRole;

    protected Role $adminRole;

    protected Role $lectorRole;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdminRole = Role::create(['nombre' => 'director', 'descripcion' => 'Acceso total']);
        $this->adminRole = Role::create(['nombre' => 'bibliotecario', 'descripcion' => 'Gestión']);
        $this->lectorRole = Role::create(['nombre' => 'lector', 'descripcion' => 'Consulta']);

        $this->seedPermissions();
    }

    private function seedPermissions(): void
    {
        $lector = [
            'consult_catalog', 'consult_availability', 'consult_institutional_info',
            'consult_own_status', 'read_in_room',
        ];

        $bibliotecario = array_merge($lector, [
            'manage_readings', 'manage_returns', 'manage_books',
            'manage_book_copies', 'manage_categories', 'register_donations',
        ]);

        $director = array_merge($bibliotecario, [
            'decide_donations', 'manage_users', 'manage_user_roles',
            'manage_role_permissions', 'manage_reports', 'consult_history',
            'manage_incidents_sanctions', 'manage_sanction_rules',
        ]);

        foreach ($director as $code) {
            Permission::firstOrCreate(['codigo' => $code], ['descripcion' => $code]);
        }

        $this->superAdminRole->permissions()->sync(Permission::whereIn('codigo', $director)->pluck('id'));
        $this->adminRole->permissions()->sync(Permission::whereIn('codigo', $bibliotecario)->pluck('id'));
        $this->lectorRole->permissions()->sync(Permission::whereIn('codigo', $lector)->pluck('id'));
    }


    private function userWithRole(Role $role): User
    {
        return User::factory()->create(['rol_id' => $role->id]);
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
