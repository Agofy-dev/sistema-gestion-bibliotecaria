<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\Author;
use App\Models\Book;
use App\Models\BookCategory;
use App\Models\BookCollection;
use App\Models\BookCopy;
use App\Models\Reading;
use App\Services\BookService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class BookServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): BookService
    {
        return new BookService;
    }

    public function test_create_book_syncs_pivots(): void
    {
        $author = Author::factory()->create();
        $category = BookCategory::factory()->create();
        $collection = BookCollection::factory()->create();

        $book = $this->service()->createBook([
            'titulo' => 'Servicio Libro',
            'isbn' => '9783333333333',
            'observaciones' => 'Creado desde el servicio.',
            'authors' => [$author->id],
            'categories' => [$category->id],
            'collections' => [$collection->id],
        ]);

        $this->assertSame('Servicio Libro', $book->titulo);
        $this->assertTrue($book->authors()->whereKey($author->id)->exists());
        $this->assertTrue($book->categories()->whereKey($category->id)->exists());
        $this->assertTrue($book->collections()->whereKey($collection->id)->exists());
    }

    public function test_update_book_detaches_empty_pivots(): void
    {
        $book = Book::factory()->create();
        $book->authors()->attach(Author::factory()->create()->id);

        $this->service()->updateBook($book, [
            'titulo' => 'Actualizado',
            'authors' => [],
            'categories' => [],
            'collections' => [],
        ]);

        $this->assertCount(0, $book->refresh()->authors);
    }

    public function test_filtered_copies_searches_barcode(): void
    {
        $book = Book::factory()->create();
        BookCopy::factory()->create(['libro_id' => $book->id, 'codigo_barras' => 'BC-UNIQUE-1']);
        BookCopy::factory()->create(['libro_id' => $book->id, 'codigo_barras' => 'BC-OTHER-2']);

        $this->assertEquals(1, $this->service()->filteredCopies('BC-UNIQUE-1')->count());
    }

    public function test_filtered_copies_filters_by_operational_status(): void
    {
        $book = Book::factory()->create();
        BookCopy::factory()->create(['libro_id' => $book->id, 'estado_operativo' => BookCopy::STATUS_ACTIVO]);
        BookCopy::factory()->create(['libro_id' => $book->id, 'estado_operativo' => BookCopy::STATUS_PERDIDO]);

        $this->assertEquals(
            1,
            $this->service()->filteredCopies('', BookCopy::STATUS_PERDIDO)->count()
        );
    }

    public function test_assert_copy_available_passes_when_free(): void
    {
        $copy = BookCopy::factory()->create();

        $this->service()->assertCopyAvailable($copy);

        $this->assertTrue(true);
    }

    public function test_assert_copy_with_active_reading_aborts_422(): void
    {
        $copy = BookCopy::factory()->create();
        Reading::factory()->forCopy($copy)->create();

        $this->expectException(HttpException::class);
        $this->service()->assertCopyAvailable($copy);
    }

    public function test_filtered_query_combines_search_and_collection(): void
    {
        $collection = BookCollection::factory()->create();
        $matching = Book::factory()->create(['titulo' => 'Filtro Colección']);
        $matching->collections()->attach($collection->id);
        Book::factory()->create(['titulo' => 'Filtro Colección']);

        $this->assertEquals(
            1,
            $this->service()->filteredQuery('Filtro Colección', null, null, $collection->id)->count()
        );
    }
}
