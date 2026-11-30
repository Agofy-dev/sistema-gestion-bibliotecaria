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
            'rol_id' => Role::byKey($roleKey)->id,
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
                'nombre' => 'Colección Inválida',
                'descripcion' => 'Sin permiso.',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('colecciones_libro', 0);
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
                'nombre' => 'Literatura Venezolana',
                'descripcion' => 'Obras venezolanas.',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/book-collections')
            ->assertSessionHas('success', 'Colección creada exitosamente.');

        $this->assertDatabaseHas('colecciones_libro', [
            'nombre' => 'Literatura Venezolana',
            'descripcion' => 'Obras venezolanas.',
        ]);
    }

    public function test_name_is_required_on_creation(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/book-collections', [])
            ->assertSessionHasErrors(['nombre']);

        $this->assertDatabaseCount('colecciones_libro', 0);
    }

    public function test_name_must_be_unique_ignoring_soft_deleted_records(): void
    {
        BookCollection::factory()->create(['nombre' => 'Colección Activa']);
        BookCollection::factory()->create(['nombre' => 'Colección Borrada'])->delete();

        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/book-collections', [
                'nombre' => 'Colección Activa',
            ])
            ->assertSessionHasErrors('nombre');

        $this->actingAs($admin)
            ->post('/book-collections', [
                'nombre' => 'Colección Borrada',
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_admin_can_update_a_collection(): void
    {
        $collection = BookCollection::factory()->create();
        $admin = $this->createUserWithRole('admin');

        $response = $this->actingAs($admin)
            ->put("/book-collections/{$collection->id}", [
                'nombre' => 'Colección Actualizada',
                'descripcion' => $collection->descripcion,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/book-collections')
            ->assertSessionHas('success', 'Colección actualizada correctamente.');

        $this->assertSame('Colección Actualizada', $collection->refresh()->nombre);
    }

    public function test_update_validates_name_against_other_records(): void
    {
        $other = BookCollection::factory()->create(['nombre' => 'Colección Ajena']);
        $collection = BookCollection::factory()->create(['nombre' => 'Colección Propia']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->put("/book-collections/{$collection->id}", [
                'nombre' => 'Colección Propia',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->put("/book-collections/{$collection->id}", [
                'nombre' => $other->nombre,
            ])
            ->assertSessionHasErrors('nombre');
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
        BookCollection::factory()->create(['nombre' => 'Colección Única']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/book-collections', [
                'nombre' => 'Colección Única',
            ])
            ->assertSessionHasErrors('nombre');
    }

    public function test_update_ignores_own_name(): void
    {
        $collection = BookCollection::factory()->create(['nombre' => 'Nombre Propio']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->put("/book-collections/{$collection->id}", [
                'nombre' => 'Nombre Propio',
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_admin_can_view_a_collection_with_its_books(): void
    {
        $collection = BookCollection::factory()->create([
            'nombre' => 'Colección Visible',
            'descripcion' => 'Descripción de la colección.',
        ]);
        $book = \App\Models\Book::factory()->create(['titulo' => 'Libro Asociado']);
        $book->collections()->attach($collection->id);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get("/book-collections/{$collection->id}")
            ->assertOk()
            ->assertSee('Colección Visible')
            ->assertSee('Descripción de la colección.')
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
        BookCollection::factory()->create(['nombre' => 'Literatura Venezolana']);
        BookCollection::factory()->create(['nombre' => 'Ciencia Ficción']);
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
