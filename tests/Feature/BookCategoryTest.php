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
            'role_id' => Role::where('key', $roleKey)->first()->id,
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
                'name' => 'Categoría Inválida',
                'code' => 'CAT-9999',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('book_categories', 0);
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
                'name' => 'Novela Histórica',
                'code' => 'CAT-0001',
                'status' => 1,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/book-categories')
            ->assertSessionHas('success', 'Categoría creada exitosamente.');

        $this->assertDatabaseHas('book_categories', [
            'name' => 'Novela Histórica',
            'code' => 'CAT-0001',
            'status' => true,
        ]);
    }

    public function test_name_and_code_are_required_on_creation(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/book-categories', [])
            ->assertSessionHasErrors(['name', 'code']);

        $this->assertDatabaseCount('book_categories', 0);
    }

    public function test_code_must_be_unique_ignoring_soft_deleted_records(): void
    {
        BookCategory::factory()->create(['code' => 'CAT-0001']);
        BookCategory::factory()->create(['code' => 'CAT-0002'])->delete();

        $admin = $this->createUserWithRole('admin');

        // Un código activo duplicado falla...
        $this->actingAs($admin)
            ->post('/book-categories', [
                'name' => 'Categoría Duplicada',
                'code' => 'CAT-0001',
                'status' => 1,
            ])
            ->assertSessionHasErrors('code');

        // ...pero el código de un registro eliminado (soft delete) puede reutilizarse.
        $this->actingAs($admin)
            ->post('/book-categories', [
                'name' => 'Categoría Reutilizada',
                'code' => 'CAT-0002',
                'status' => 1,
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_admin_can_update_a_category(): void
    {
        $category = BookCategory::factory()->create();
        $admin = $this->createUserWithRole('admin');

        $response = $this->actingAs($admin)
            ->put("/book-categories/{$category->id}", [
                'name' => 'Categoría Actualizada',
                'code' => $category->code,
                'status' => 0,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/book-categories')
            ->assertSessionHas('success', 'Categoría actualizada correctamente.');

        $this->assertSame('Categoría Actualizada', $category->refresh()->name);
        $this->assertFalse($category->refresh()->status);
    }

    public function test_update_validates_code_against_other_records(): void
    {
        $other = BookCategory::factory()->create(['code' => 'CAT-1111']);
        $category = BookCategory::factory()->create(['code' => 'CAT-2222']);
        $admin = $this->createUserWithRole('admin');

        // Mantener su propio código es válido...
        $this->actingAs($admin)
            ->put("/book-categories/{$category->id}", [
                'name' => $category->name,
                'code' => 'CAT-2222',
                'status' => 1,
            ])
            ->assertSessionHasNoErrors();

        // ...pero apropiarse del código ajeno no lo es.
        $this->actingAs($admin)
            ->put("/book-categories/{$category->id}", [
                'name' => $other->name,
                'code' => 'CAT-1111',
                'status' => 1,
            ])
            ->assertSessionHasErrors('code');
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
        BookCategory::factory()->create(['name' => 'Novela Única', 'code' => 'CAT-0001']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->post('/book-categories', [
                'name' => 'Novela Única',
                'code' => 'CAT-0002',
                'status' => 1,
            ])
            ->assertSessionHasErrors('name');
    }

    public function test_update_ignores_own_name(): void
    {
        $category = BookCategory::factory()->create(['name' => 'Nombre Propio']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->put("/book-categories/{$category->id}", [
                'name' => 'Nombre Propio',
                'code' => $category->code,
                'status' => 1,
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_admin_can_view_a_category(): void
    {
        $category = BookCategory::factory()->create(['name' => 'Categoría Visible']);
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->get("/book-categories/{$category->id}")
            ->assertOk()
            ->assertSee('Categoría Visible')
            ->assertSee($category->code);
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
        BookCategory::factory()->create(['name' => 'Novela Histórica', 'code' => 'CAT-HIS']);
        BookCategory::factory()->create(['name' => 'Poesía Moderna', 'code' => 'CAT-POE']);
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
