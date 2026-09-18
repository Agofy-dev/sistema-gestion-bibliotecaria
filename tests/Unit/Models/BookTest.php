<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Author;
use App\Models\Book;
use App\Models\BookCategory;
use App\Models\BookCollection;
use App\Models\BookCopy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_constants(): void
    {
        $this->assertEquals('disponible', Book::STATUS_DISPONIBLE);
        $this->assertEquals('prestado', Book::STATUS_PRESTADO);
        $this->assertEquals('reservado', Book::STATUS_RESERVADO);
        $this->assertEquals('inactivo', Book::STATUS_INACTIVO);
    }

    public function test_stock_casts_to_integer(): void
    {
        $book = Book::factory()->create(['stock' => '7']);

        $this->assertSame(7, $book->refresh()->stock);
    }

    public function test_belongs_to_many_authors(): void
    {
        $book = Book::factory()->create();
        $author = Author::factory()->create();
        $book->authors()->attach($author->id);

        $this->assertTrue($book->authors()->whereKey($author->id)->exists());
    }

    public function test_belongs_to_many_categories(): void
    {
        $book = Book::factory()->create();
        $category = BookCategory::factory()->create();
        $book->categories()->attach($category->id);

        $this->assertTrue($book->categories()->whereKey($category->id)->exists());
    }

    public function test_belongs_to_collection_with_trashed(): void
    {
        $collection = BookCollection::factory()->create();
        $book = Book::factory()->create(['book_collection_id' => $collection->id]);
        $collection->delete();

        $this->assertNotNull($book->refresh()->collection);
        $this->assertEquals($collection->id, $book->collection->id);
    }

    public function test_has_many_copies(): void
    {
        $book = Book::factory()->create();
        BookCopy::factory()->create(['book_id' => $book->id]);

        $this->assertCount(1, $book->copies);
    }

    public function test_soft_deletes_book(): void
    {
        $book = Book::factory()->create();
        $book->delete();

        $this->assertSoftDeleted('books', ['id' => $book->id]);
        $this->assertNull(Book::find($book->id));
    }

    public function test_filtered_query_searches_titulo_and_isbn(): void
    {
        $service = app(\App\Services\BookService::class);
        Book::factory()->create(['titulo' => 'Rayuela Única', 'isbn' => '978-1111111111']);
        Book::factory()->create(['titulo' => 'Otro Título', 'isbn' => '978-2222222222']);

        $this->assertEquals(1, $service->filteredQuery('rayuela')->count());
        $this->assertEquals(1, $service->filteredQuery('978-2222222222')->count());
    }
}
