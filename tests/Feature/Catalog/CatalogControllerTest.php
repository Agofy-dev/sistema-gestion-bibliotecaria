<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use App\Models\Author;
use App\Models\Book;
use App\Models\BookCategory;
use App\Models\BookCollection;
use App\Models\BookCopy;
use App\Models\Inspection;
use App\Models\Permission;
use App\Models\Reading;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F6-T5 · CU-04/CU-05: catálogo y disponibilidad de solo lectura.
 */
class CatalogControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);
    }

    private function userWithRole(string $roleKey): User
    {
        return User::factory()->create([
            'role_id' => Role::byKey($roleKey)->id,
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $book = Book::factory()->create();

        $this->get('/catalog')->assertRedirect('/login');
        $this->get('/catalog/'.$book->id)->assertRedirect('/login');
    }

    public function test_the_three_roles_can_consult_the_catalog(): void
    {
        $book = Book::factory()->create(['title' => 'Obra visible para todos']);

        foreach (['lector', 'bibliotecario', 'director'] as $roleKey) {
            $user = $this->userWithRole($roleKey);

            $this->actingAs($user)->get('/catalog')->assertOk()->assertSee('Obra visible para todos');
            $this->actingAs($user)->get('/catalog/'.$book->id)->assertOk()->assertSee('Obra visible para todos');
        }
    }

    public function test_a_role_without_consult_catalog_is_forbidden(): void
    {
        $book = Book::factory()->create();
        $permission = Permission::query()->where('name', 'consult_catalog')->firstOrFail();
        Role::byKey('lector')->permissions()->detach($permission->id);

        $lector = $this->userWithRole('lector');

        $this->actingAs($lector)->get('/catalog')->assertForbidden();
        $this->actingAs($lector)->get('/catalog/'.$book->id)->assertForbidden();
    }

    public function test_search_by_title_author_category_and_collection(): void
    {
        $author = Author::factory()->create(['name' => 'José Antonio Ramos Sucre']);
        $category = BookCategory::factory()->create(['name' => 'Poesía']);
        $collection = BookCollection::factory()->create(['name' => 'Obras patrimoniales']);

        $matching = Book::factory()->create(['title' => 'Obras completas']);
        $matching->authors()->attach($author->id);
        $matching->categories()->attach($category->id);
        $matching->collections()->attach($collection->id);

        $other = Book::factory()->create(['title' => 'Cumaná y su historia']);

        $lector = $this->userWithRole('lector');

        $this->actingAs($lector)->get('/catalog?search=Obras')
            ->assertOk()->assertSee('Obras completas')->assertDontSee('Cumaná y su historia');

        $this->actingAs($lector)->get('/catalog?author_id='.$author->id)
            ->assertOk()->assertSee('Obras completas')->assertDontSee('Cumaná y su historia');

        $this->actingAs($lector)->get('/catalog?category_id='.$category->id)
            ->assertOk()->assertSee('Obras completas')->assertDontSee('Cumaná y su historia');

        $this->actingAs($lector)->get('/catalog?collection_id='.$collection->id)
            ->assertOk()->assertSee('Obras completas')->assertDontSee('Cumaná y su historia');

        $this->actingAs($lector)->get('/catalog?search=No existe')
            ->assertOk()->assertSee('Sin resultados');
    }

    public function test_the_catalog_is_paginated(): void
    {
        Book::factory()->count(14)->create();
        $lector = $this->userWithRole('lector');

        $first = $this->actingAs($lector)->get('/catalog');
        $first->assertOk();
        $this->assertCount(12, $first->viewData('books')->items());

        $second = $this->actingAs($lector)->get('/catalog?page=2');
        $second->assertOk();
        $this->assertCount(2, $second->viewData('books')->items());
    }

    public function test_availability_is_derived_and_restricted_copies_are_marked(): void
    {
        $book = Book::factory()->create(['title' => 'Obra con ejemplares']);

        $available = BookCopy::factory()->create([
            'book_id' => $book->id,
            'barcode' => 'BC-INTERNO-01',
        ]);
        $occupied = BookCopy::factory()->create([
            'book_id' => $book->id,
            'barcode' => 'BC-INTERNO-02',
        ]);
        $lost = BookCopy::factory()->lost()->create([
            'book_id' => $book->id,
            'barcode' => 'BC-INTERNO-03',
        ]);
        $restricted = BookCopy::factory()->restricted()->create([
            'book_id' => $book->id,
            'barcode' => 'BC-INTERNO-04',
        ]);

        Reading::factory()->create(['book_copy_id' => $occupied->id]);

        $lector = $this->userWithRole('lector');

        $response = $this->actingAs($lector)->get('/catalog/'.$book->id);

        $response->assertOk()
            ->assertSee('Disponible')
            ->assertSee('En sala')
            ->assertSee('No disponible')
            ->assertSee('Solo consulta con el Director')
            ->assertDontSee('BC-INTERNO-01')
            ->assertDontSee('BC-INTERNO-02')
            ->assertDontSee('BC-INTERNO-03')
            ->assertDontSee('BC-INTERNO-04');

        $this->assertSame(2, $response->viewData('availableCount'));
        $this->assertCount(4, $response->viewData('copies'));
        $this->assertTrue($available->fresh()->isAvailable());
        $this->assertFalse($lost->fresh()->isAvailable());
        $this->assertTrue($restricted->fresh()->isAvailable());
        $this->assertTrue($restricted->is_restricted);
    }

    public function test_a_copy_with_a_damaged_last_inspection_is_not_available(): void
    {
        $book = Book::factory()->create();
        $copy = BookCopy::factory()->create(['book_id' => $book->id]);
        $reading = Reading::factory()->finalized()->create(['book_copy_id' => $copy->id]);

        Inspection::factory()->create([
            'reading_id' => $reading->id,
            'inspected_by_user_id' => $reading->registered_by_user_id,
            'result' => Inspection::RESULT_CON_DANOS,
            'inspected_at' => now(),
        ]);

        $lector = $this->userWithRole('lector');
        $response = $this->actingAs($lector)->get('/catalog/'.$book->id);

        $response->assertOk()->assertSee('No disponible');
        $this->assertSame(0, $response->viewData('availableCount'));
    }

    public function test_without_consult_availability_only_the_bibliographic_record_is_shown(): void
    {
        $book = Book::factory()->create();
        BookCopy::factory()->restricted()->create([
            'book_id' => $book->id,
            'barcode' => 'BC-PRIVADO-99',
        ]);

        $permission = Permission::query()->where('name', 'consult_availability')->firstOrFail();
        Role::byKey('lector')->permissions()->detach($permission->id);

        $lector = $this->userWithRole('lector');
        $response = $this->actingAs($lector)->get('/catalog/'.$book->id);

        $response->assertOk()
            ->assertSee('no tiene el permiso de consulta de disponibilidad')
            ->assertDontSee('Solo consulta con el Director')
            ->assertDontSee('BC-PRIVADO-99');

        $this->assertNull($response->viewData('availableCount'));
    }

    public function test_the_reader_catalog_has_no_administration_actions(): void
    {
        $book = Book::factory()->create();

        $lector = $this->userWithRole('lector');

        $this->actingAs($lector)->get('/catalog')
            ->assertOk()
            ->assertDontSee('Nuevo libro')
            ->assertDontSee('Editar')
            ->assertDontSee('Eliminar');

        $this->actingAs($lector)->get('/catalog/'.$book->id)
            ->assertOk()
            ->assertDontSee('Editar libro')
            ->assertDontSee('Eliminar');
    }
}
