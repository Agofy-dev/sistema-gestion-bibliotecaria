<?php

namespace Tests\Feature;

use App\Models\BookCategory;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookCategoryTest extends TestCase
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
        $this->get('/book-categories')->assertRedirect('/login');
    }

    public function test_lector_cannot_access_the_module(): void
    {
        $lector = $this->createUserWithRole('lector');

        $this->actingAs($lector)
            ->get('/book-categories')
            ->assertForbidden();

        $this->actingAs($lector)
            ->post('/book-categories', [
                'nombre' => 'Categoría Inválida',
                'descripcion' => 'Sin permiso.',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('categorias_libro', 0);
    }

    public function test_admin_can_view_the_categories_index(): void
    {
        BookCategory::factory()->count(3)->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/book-categories')
            ->assertOk()
            ->assertSee('Gestión de Categorías');
    }

    public function test_super_admin_can_create_a_category(): void
    {
        $superAdmin = $this->createUserWithRole('super_admin');

        $response = $this->actingAs($superAdmin)
            ->post('/book-categories', [
                'nombre' => 'Novela Histórica',
                'descripcion' => 'Narrativa histórica.',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/book-categories')
            ->assertSessionHas('success', 'Categoría creada exitosamente.');

        $this->assertDatabaseHas('categorias_libro', [
            'nombre' => 'Novela Histórica',
            'descripcion' => 'Narrativa histórica.',
        ]);
    }

    public function test_name_is_required_on_creation(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/book-categories', [])
            ->assertSessionHasErrors(['nombre']);

        $this->assertDatabaseCount('categorias_libro', 0);
    }

    public function test_name_must_be_unique_ignoring_soft_deleted_records(): void
    {
        BookCategory::factory()->create(['nombre' => 'Categoría Activa']);
        BookCategory::factory()->create(['nombre' => 'Categoría Borrada'])->delete();

        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/book-categories', [
                'nombre' => 'Categoría Activa',
            ])
            ->assertSessionHasErrors('nombre');

        $this->actingAs($admin)
            ->post('/book-categories', [
                'nombre' => 'Categoría Borrada',
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_admin_can_update_a_category(): void
    {
        $category = BookCategory::factory()->create();
        $admin = $this->createUserWithRole('admin');

        $response = $this->actingAs($admin)
            ->put("/book-categories/{$category->id}", [
                'nombre' => 'Categoría Actualizada',
                'descripcion' => $category->descripcion,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/book-categories')
            ->assertSessionHas('success', 'Categoría actualizada correctamente.');

        $this->assertSame('Categoría Actualizada', $category->refresh()->nombre);
    }

    public function test_update_validates_name_against_other_records(): void
    {
        $other = BookCategory::factory()->create(['nombre' => 'Categoría Ajena']);
        $category = BookCategory::factory()->create(['nombre' => 'Categoría Propia']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->put("/book-categories/{$category->id}", [
                'nombre' => 'Categoría Propia',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->put("/book-categories/{$category->id}", [
                'nombre' => $other->nombre,
            ])
            ->assertSessionHasErrors('nombre');
    }

    public function test_admin_can_delete_a_category_with_soft_delete(): void
    {
        $category = BookCategory::factory()->create();
        $superAdmin = $this->createUserWithRole('super_admin');

        $response = $this->actingAs($superAdmin)
            ->delete("/book-categories/{$category->id}");

        $response
            ->assertRedirect('/book-categories')
            ->assertSessionHas('success', 'Categoría eliminada correctamente.');

        $this->assertSoftDeleted($category);
    }

    public function test_name_must_be_unique_on_creation(): void
    {
        BookCategory::factory()->create(['nombre' => 'Novela Única']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/book-categories', [
                'nombre' => 'Novela Única',
            ])
            ->assertSessionHasErrors('nombre');
    }

    public function test_update_ignores_own_name(): void
    {
        $category = BookCategory::factory()->create(['nombre' => 'Nombre Propio']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->put("/book-categories/{$category->id}", [
                'nombre' => 'Nombre Propio',
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_admin_can_view_a_category(): void
    {
        $category = BookCategory::factory()->create([
            'nombre' => 'Categoría Visible',
            'descripcion' => 'Descripción visible de la categoría.',
        ]);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get("/book-categories/{$category->id}")
            ->assertOk()
            ->assertSee('Categoría Visible')
            ->assertSee('Descripción visible de la categoría.');
    }

    public function test_show_returns_404_for_soft_deleted_category(): void
    {
        $category = BookCategory::factory()->create();
        $category->delete();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get("/book-categories/{$category->id}")
            ->assertNotFound();
    }

    public function test_index_supports_search_filter(): void
    {
        BookCategory::factory()->create(['nombre' => 'Novela Histórica']);
        BookCategory::factory()->create(['nombre' => 'Poesía Moderna']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/book-categories?search=novela')
            ->assertOk()
            ->assertSee('Novela Histórica')
            ->assertDontSee('Poesía Moderna');
    }

    public function test_index_paginates_fifteen_records_per_page(): void
    {
        BookCategory::factory()->count(16)->create();
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/book-categories')
            ->assertOk()
            ->assertViewHas('categories', function ($paginator) {
                return $paginator->perPage() === 15 && $paginator->total() === 16;
            });
    }

    public function test_index_validates_search(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get('/book-categories?search='.str_repeat('a', 256))
            ->assertSessionHasErrors('search');
    }
}
