<?php

namespace Tests\Feature;

use App\Models\BookCollection;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookCollectionControllerTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $roleKey): User
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);

        return User::factory()->create([
            'role_id' => Role::where('key', $roleKey)->first()->id,
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/book-collections')->assertRedirect('/login');
    }

    public function test_lector_cannot_access_the_module(): void
    {
        $lector = $this->createUserWithRole('lector');

        $this->actingAs($lector)
            ->get('/book-collections')
            ->assertForbidden();

        $this->actingAs($lector)
            ->post('/book-collections', [
                'name' => 'Colección Inválida',
                'code' => 'COL-9999',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('book_collections', 0);
    }

    public function test_admin_can_view_the_collections_index(): void
    {
        BookCollection::factory()->count(3)->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/book-collections')
            ->assertOk()
            ->assertSee('Gestión de Colecciones');
    }

    public function test_super_admin_can_create_a_collection(): void
    {
        $superAdmin = $this->createUserWithRole('super_admin');

        $response = $this->actingAs($superAdmin)
            ->post('/book-collections', [
                'name' => 'Literatura Venezolana',
                'code' => 'COL-0001',
                'status' => 1,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/book-collections')
            ->assertSessionHas('success', 'Colección creada exitosamente.');

        $this->assertDatabaseHas('book_collections', [
            'name' => 'Literatura Venezolana',
            'code' => 'COL-0001',
            'status' => true,
        ]);
    }

    public function test_name_and_code_are_required_on_creation(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/book-collections', [])
            ->assertSessionHasErrors(['name', 'code']);

        $this->assertDatabaseCount('book_collections', 0);
    }

    public function test_code_must_be_unique_ignoring_soft_deleted_records(): void
    {
        BookCollection::factory()->create(['code' => 'COL-0001']);
        BookCollection::factory()->create(['code' => 'COL-0002'])->delete();

        $admin = $this->createUserWithRole('admin');

        // Un código activo duplicado falla...
        $this->actingAs($admin)
            ->post('/book-collections', [
                'name' => 'Colección Duplicada',
                'code' => 'COL-0001',
                'status' => 1,
            ])
            ->assertSessionHasErrors('code');

        // ...pero el código de un registro eliminado (soft delete) puede reutilizarse.
        $this->actingAs($admin)
            ->post('/book-collections', [
                'name' => 'Colección Reutilizada',
                'code' => 'COL-0002',
                'status' => 1,
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_admin_can_update_a_collection(): void
    {
        $collection = BookCollection::factory()->create();
        $admin = $this->createUserWithRole('admin');

        $response = $this->actingAs($admin)
            ->put("/book-collections/{$collection->id}", [
                'name' => 'Colección Actualizada',
                'code' => $collection->code,
                'status' => 0,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/book-collections')
            ->assertSessionHas('success', 'Colección actualizada correctamente.');

        $this->assertSame('Colección Actualizada', $collection->refresh()->name);
        $this->assertFalse($collection->refresh()->status);
    }

    public function test_update_validates_code_against_other_records(): void
    {
        $other = BookCollection::factory()->create(['code' => 'COL-1111']);
        $collection = BookCollection::factory()->create(['code' => 'COL-2222']);
        $admin = $this->createUserWithRole('admin');

        // Mantener su propio código es válido...
        $this->actingAs($admin)
            ->put("/book-collections/{$collection->id}", [
                'name' => $collection->name,
                'code' => 'COL-2222',
                'status' => 1,
            ])
            ->assertSessionHasNoErrors();

        // ...pero apropiarse del código ajeno no lo es.
        $this->actingAs($admin)
            ->put("/book-collections/{$collection->id}", [
                'name' => $other->name,
                'code' => 'COL-1111',
                'status' => 1,
            ])
            ->assertSessionHasErrors('code');
    }

    public function test_admin_can_delete_a_collection_with_soft_delete(): void
    {
        $collection = BookCollection::factory()->create();
        $superAdmin = $this->createUserWithRole('super_admin');

        $response = $this->actingAs($superAdmin)
            ->delete("/book-collections/{$collection->id}");

        $response
            ->assertRedirect('/book-collections')
            ->assertSessionHas('success', 'Colección eliminada correctamente.');

        $this->assertSoftDeleted($collection);
    }

    public function test_name_must_be_unique_on_creation(): void
    {
        BookCollection::factory()->create(['name' => 'Colección Única', 'code' => 'COL-0001']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/book-collections', [
                'name' => 'Colección Única',
                'code' => 'COL-0002',
                'status' => 1,
            ])
            ->assertSessionHasErrors('name');
    }

    public function test_update_ignores_own_name(): void
    {
        $collection = BookCollection::factory()->create(['name' => 'Nombre Propio']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->put("/book-collections/{$collection->id}", [
                'name' => 'Nombre Propio',
                'code' => $collection->code,
                'status' => 1,
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_admin_can_view_a_collection_with_its_books(): void
    {
        $collection = BookCollection::factory()->create(['name' => 'Colección Visible']);
        \App\Models\Book::factory()->create([
            'titulo' => 'Libro Asociado',
            'book_collection_id' => $collection->id,
        ]);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get("/book-collections/{$collection->id}")
            ->assertOk()
            ->assertSee('Colección Visible')
            ->assertSee($collection->code)
            ->assertSee('Libro Asociado');
    }

    public function test_show_returns_404_for_soft_deleted_collection(): void
    {
        $collection = BookCollection::factory()->create();
        $collection->delete();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get("/book-collections/{$collection->id}")
            ->assertNotFound();
    }

    public function test_index_supports_search_filter(): void
    {
        BookCollection::factory()->create(['name' => 'Literatura Venezolana', 'code' => 'COL-VEN']);
        BookCollection::factory()->create(['name' => 'Ciencia Ficción', 'code' => 'COL-CIF']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/book-collections?search=venezolana')
            ->assertOk()
            ->assertSee('Literatura Venezolana')
            ->assertDontSee('Ciencia Ficción');
    }

    public function test_index_paginates_fifteen_records_per_page(): void
    {
        BookCollection::factory()->count(16)->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/book-collections')
            ->assertOk()
            ->assertViewHas('collections', function ($paginator) {
                return $paginator->perPage() === 15 && $paginator->total() === 16;
            });
    }

    public function test_index_validates_search(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/book-collections?search='.str_repeat('a', 256))
            ->assertSessionHasErrors('search');
    }
}
