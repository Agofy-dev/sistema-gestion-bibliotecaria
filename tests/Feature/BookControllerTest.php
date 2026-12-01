<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Book;
use App\Models\BookCategory;
use App\Models\BookCollection;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookControllerTest extends TestCase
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

    /**
     * @return array<string, mixed>
     */
    private function bookPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Cien Años de Soledad',
            'isbn' => '9780307474728',
            'edition' => '1a edición',
            'publication_city' => 'Buenos Aires',
            'publisher' => 'Sudamericana',
            'publication_year' => 1967,
            'page_count' => 471,
            'volume' => null,
            'observations' => 'Novela del realismo mágico.',
            'dewey_cutter' => '863.6 G216',
        ], $overrides);
    }

    public function test_books_index_requires_authentication(): void
    {
        $this->get('/books')->assertRedirect('/login');
    }

    public function test_lector_cannot_access_books_management(): void
    {
        $this->actingAs($this->userWithRole($this->lectorRole))
            ->get('/books')
            ->assertForbidden();

        $this->actingAs($this->userWithRole($this->lectorRole))
            ->get('/books/create')
            ->assertForbidden();
    }

    public function test_super_admin_can_view_books_index(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/books')
            ->assertOk();
    }

    public function test_super_admin_can_store_a_book_with_all_pivots(): void
    {
        $authors = Author::factory()->count(2)->create();
        $category = BookCategory::factory()->create();
        $collections = BookCollection::factory()->count(2)->create();

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/books', $this->bookPayload([
                'authors' => $authors->pluck('id')->all(),
                'categories' => [$category->id],
                'collections' => $collections->pluck('id')->all(),
            ]))
            ->assertRedirect('/books')
            ->assertSessionHas('success');

        $book = Book::where('isbn', '9780307474728')->firstOrFail();

        $this->assertSame('Cien Años de Soledad', $book->title);
        $this->assertSame(1967, $book->publication_year);
        $this->assertSame(471, $book->page_count);
        $this->assertCount(2, $book->authors);
        $this->assertCount(1, $book->categories);
        $this->assertCount(2, $book->collections);
    }

    public function test_bibliotecario_can_manage_books(): void
    {
        $this->actingAs($this->userWithRole($this->adminRole))
            ->get('/books/create')
            ->assertOk();

        $this->actingAs($this->userWithRole($this->adminRole))
            ->post('/books', $this->bookPayload(['isbn' => '9780000000003']))
            ->assertRedirect('/books')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('books', ['isbn' => '9780000000003']);
    }

    public function test_book_can_be_created_without_isbn(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/books', $this->bookPayload(['title' => 'Obra sin ISBN', 'isbn' => null]))
            ->assertRedirect('/books')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('books', ['title' => 'Obra sin ISBN', 'isbn' => null]);
    }

    public function test_title_is_required_on_creation(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/books', [])
            ->assertSessionHasErrors(['title']);

        $this->assertDatabaseCount('books', 0);
    }

    public function test_publication_year_and_page_count_are_validated(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/books', $this->bookPayload([
                'publication_year' => 999,
                'page_count' => 0,
            ]))
            ->assertSessionHasErrors(['publication_year', 'page_count']);
    }

    public function test_isbn_must_be_unique_on_store(): void
    {
        Book::factory()->create(['isbn' => '9780307474728']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/books', $this->bookPayload())
            ->assertSessionHasErrors('isbn');
    }

    public function test_isbn_can_be_reused_after_soft_delete(): void
    {
        Book::factory()->create(['isbn' => '9780307474728'])->delete();

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/books', $this->bookPayload())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('books', ['isbn' => '9780307474728']);
    }

    public function test_super_admin_can_update_a_book_and_sync_pivots(): void
    {
        $book = Book::factory()->create();
        $author = Author::factory()->create();
        $category = BookCategory::factory()->create();
        $collection = BookCollection::factory()->create();

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->put("/books/{$book->id}", $this->bookPayload([
                'title' => 'El Amor en los Tiempos del Cólera',
                'authors' => [$author->id],
                'categories' => [$category->id],
                'collections' => [$collection->id],
            ]))
            ->assertRedirect('/books')
            ->assertSessionHas('success');

        $book->refresh();

        $this->assertSame('El Amor en los Tiempos del Cólera', $book->title);
        $this->assertTrue($book->authors()->whereKey($author->id)->exists());
        $this->assertTrue($book->categories()->whereKey($category->id)->exists());
        $this->assertTrue($book->collections()->whereKey($collection->id)->exists());
    }

    public function test_update_ignores_own_isbn(): void
    {
        $book = Book::factory()->create(['isbn' => '9780307474728']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->put("/books/{$book->id}", $this->bookPayload())
            ->assertSessionHasNoErrors()
            ->assertRedirect('/books');
    }

    public function test_super_admin_can_soft_delete_a_book(): void
    {
        $book = Book::factory()->create();

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->delete("/books/{$book->id}")
            ->assertRedirect('/books')
            ->assertSessionHas('success');

        $this->assertSoftDeleted('books', ['id' => $book->id]);
    }

    public function test_super_admin_can_view_a_book_with_its_copies(): void
    {
        $book = Book::factory()->create(['title' => 'Libro Visible']);
        \App\Models\BookCopy::factory()->create(['book_id' => $book->id]);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get("/books/{$book->id}")
            ->assertOk()
            ->assertSee('Libro Visible')
            ->assertSee($book->isbn);
    }

    public function test_show_returns_404_for_soft_deleted_book(): void
    {
        $book = Book::factory()->create();
        $book->delete();

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get("/books/{$book->id}")
            ->assertNotFound();
    }

    public function test_index_supports_search_filter(): void
    {
        Book::factory()->create(['title' => 'Cien Años de Soledad', 'isbn' => '9780307474728']);
        Book::factory()->create(['title' => 'Otro Libro', 'isbn' => '9780000000000']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/books?search=soledad')
            ->assertOk()
            ->assertSee('Cien Años de Soledad')
            ->assertDontSee('Otro Libro');
    }

    public function test_index_paginates_fifteen_records_per_page(): void
    {
        Book::factory()->count(16)->create();

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/books')
            ->assertOk()
            ->assertViewHas('books', function ($paginator) {
                return $paginator->perPage() === 15 && $paginator->total() === 16;
            });
    }

    public function test_index_filters_by_author(): void
    {
        $author = Author::factory()->create();
        $matching = Book::factory()->create(['title' => 'Libro del Autor']);
        $matching->authors()->attach($author->id);
        Book::factory()->create(['title' => 'Libro sin Autor']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get("/books?author_id={$author->id}")
            ->assertOk()
            ->assertSee('Libro del Autor')
            ->assertDontSee('Libro sin Autor');
    }

    public function test_index_filters_by_category(): void
    {
        $category = BookCategory::factory()->create();
        $matching = Book::factory()->create(['title' => 'Libro Categorizado']);
        $matching->categories()->attach($category->id);
        Book::factory()->create(['title' => 'Libro sin Categoría']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get("/books?category_id={$category->id}")
            ->assertOk()
            ->assertSee('Libro Categorizado')
            ->assertDontSee('Libro sin Categoría');
    }

    public function test_index_filters_by_collection(): void
    {
        $collection = BookCollection::factory()->create();
        $matching = Book::factory()->create(['title' => 'Libro en Colección']);
        $matching->collections()->attach($collection->id);
        Book::factory()->create(['title' => 'Libro Fuera de Colección']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get("/books?collection_id={$collection->id}")
            ->assertOk()
            ->assertSee('Libro en Colección')
            ->assertDontSee('Libro Fuera de Colección');
    }

    public function test_index_combines_search_with_filters(): void
    {
        $author = Author::factory()->create();
        $matching = Book::factory()->create(['title' => 'Crónica del Autor']);
        $matching->authors()->attach($author->id);
        Book::factory()->create(['title' => 'Crónica Ajena']);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get("/books?search=".urlencode('crónica')."&author_id={$author->id}")
            ->assertOk()
            ->assertSee('Crónica del Autor')
            ->assertDontSee('Crónica Ajena');
    }

    public function test_index_rejects_invalid_filter_values(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get('/books?author_id=999999&collection_id=999999')
            ->assertSessionHasErrors(['author_id', 'collection_id']);
    }

    public function test_store_without_pivots_creates_book(): void
    {
        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->post('/books', array_merge(
                $this->bookPayload(['isbn' => '9780000000001']),
                ['authors' => [], 'categories' => [], 'collections' => []]
            ))
            ->assertRedirect('/books')
            ->assertSessionHas('success');

        $book = Book::where('isbn', '9780000000001')->firstOrFail();

        $this->assertCount(0, $book->authors);
        $this->assertCount(0, $book->categories);
        $this->assertCount(0, $book->collections);
    }

    public function test_update_detaches_pivots_when_empty(): void
    {
        $author = Author::factory()->create();
        $book = Book::factory()->create(['isbn' => '9780000000002']);
        $book->authors()->attach($author->id);

        $payload = $this->bookPayload(['isbn' => '9780000000002', 'title' => 'Título Actualizado']);
        $payload['authors'] = [];
        $payload['categories'] = [];
        $payload['collections'] = [];

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->put("/books/{$book->id}", $payload)
            ->assertRedirect('/books');

        $this->assertCount(0, $book->refresh()->authors);
    }

    public function test_show_displays_copies(): void
    {
        $book = Book::factory()->create(['title' => 'Libro Con Ejemplares']);
        \App\Models\BookCopy::factory()->create(['book_id' => $book->id]);

        $this->actingAs($this->userWithRole($this->superAdminRole))
            ->get("/books/{$book->id}")
            ->assertOk()
            ->assertSee('Libro Con Ejemplares');
    }
}
