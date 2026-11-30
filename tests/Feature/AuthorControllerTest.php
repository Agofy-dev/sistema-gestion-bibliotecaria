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

        $this->superAdminRole = Role::create(['name' => 'director', 'description' => 'Acceso total']);
        $this->adminRole = Role::create(['name' => 'bibliotecario', 'description' => 'Gestión']);
        $this->lectorRole = Role::create(['name' => 'lector', 'description' => 'Consulta']);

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
            Permission::firstOrCreate(['name' => $code], ['description' => $code]);
        }

        $this->superAdminRole->permissions()->sync(Permission::whereIn('name', $director)->pluck('id'));
        $this->adminRole->permissions()->sync(Permission::whereIn('name', $bibliotecario)->pluck('id'));
        $this->lectorRole->permissions()->sync(Permission::whereIn('name', $lector)->pluck('id'));
    }


    private function userWithRole(Role $role): User
    {
        return User::factory()->create(['role_id' => $role->id]);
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
                'name' => 'Gabriel García Márquez',
                'code' => 'AUT-001',
                'status' => true,
            ])
            ->assertRedirect('/authors')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('authors', ['name' => 'Gabriel García Márquez', 'code' => 'AUT-001']);
    }

    public function test_author_code_must_be_unique_on_store(): void
    {
        Author::create(['name' => 'Autor Existente', 'code' => 'AUT-001', 'status' => true]);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/authors', [
                'name' => 'Otro Autor',
                'code' => 'AUT-001',
                'status' => true,
            ])
            ->assertSessionHasErrors('code');
    }

    public function test_super_admin_can_update_an_author(): void
    {
        $author = Author::create(['name' => 'Autor', 'code' => 'AUT-001', 'status' => true]);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->put("/authors/{$author->id}", [
                'name' => 'Autor Actualizado',
                'code' => 'AUT-002',
                'status' => false,
            ])
            ->assertRedirect('/authors')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('authors', ['id' => $author->id, 'name' => 'Autor Actualizado', 'code' => 'AUT-002', 'status' => false]);
    }

    public function test_super_admin_can_soft_delete_an_author(): void
    {
        $author = Author::create(['name' => 'Autor', 'code' => 'AUT-001', 'status' => true]);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->delete("/authors/{$author->id}")
            ->assertRedirect('/authors')
            ->assertSessionHas('success');

        $this->assertSoftDeleted('authors', ['id' => $author->id]);
    }

    public function test_author_name_must_be_unique_on_store(): void
    {
        Author::create(['name' => 'Autor Existente', 'code' => 'AUT-001', 'status' => true]);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/authors', [
                'name' => 'Autor Existente',
                'code' => 'AUT-002',
                'status' => true,
            ])
            ->assertSessionHasErrors('name');
    }

    public function test_update_ignores_own_name_and_code(): void
    {
        $author = Author::create(['name' => 'Autor', 'code' => 'AUT-001', 'status' => true]);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->put("/authors/{$author->id}", [
                'name' => 'Autor',
                'code' => 'AUT-001',
                'status' => true,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/authors');
    }

    public function test_super_admin_can_view_an_author(): void
    {
        $author = Author::create(['name' => 'Autor Visible', 'code' => 'AUT-009', 'status' => true]);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get("/authors/{$author->id}")
            ->assertOk()
            ->assertSee('Autor Visible')
            ->assertSee('AUT-009');
    }

    public function test_show_returns_404_for_soft_deleted_author(): void
    {
        $author = Author::create(['name' => 'Autor Borrado', 'code' => 'AUT-010', 'status' => true]);
        $author->delete();

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get("/authors/{$author->id}")
            ->assertNotFound();
    }

    public function test_index_supports_search_filter(): void
    {
        Author::create(['name' => 'Gabriel García Márquez', 'code' => 'AUT-GGM', 'status' => true]);
        Author::create(['name' => 'Otro Autor', 'code' => 'AUT-OTR', 'status' => true]);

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
