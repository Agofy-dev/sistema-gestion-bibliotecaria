<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\Author;
use App\Models\Book;
use App\Models\BookCategory;
use App\Models\BookCopy;
use App\Models\TransactionDetail;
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

        $book = $this->service()->createBook([
            'titulo' => 'Servicio Libro',
            'isbn' => '978-3333333333',
            'stock' => 3,
            'estado' => Book::STATUS_DISPONIBLE,
            'authors' => [$author->id],
            'categories' => [$category->id],
        ]);

        $this->assertTrue($book->authors()->whereKey($author->id)->exists());
        $this->assertTrue($book->categories()->whereKey($category->id)->exists());
    }

    public function test_update_book_detaches_empty_pivots(): void
    {
        $book = Book::factory()->create();
        $book->authors()->attach(Author::factory()->create()->id);

        $this->service()->updateBook($book, [
            'titulo' => 'Actualizado',
            'authors' => [],
            'categories' => [],
        ]);

        $this->assertCount(0, $book->refresh()->authors);
    }

    public function test_filtered_copies_searches_barcode(): void
    {
        $book = Book::factory()->create();
        BookCopy::factory()->create(['book_id' => $book->id, 'barcode' => 'BC-UNIQUE-1']);
        BookCopy::factory()->create(['book_id' => $book->id, 'barcode' => 'BC-OTHER-2']);

        $this->assertEquals(1, $this->service()->filteredCopies('BC-UNIQUE-1')->count());
    }

    public function test_assert_copy_available_passes_when_free(): void
    {
        $copy = BookCopy::factory()->create(['status' => true]);

        $this->service()->assertCopyAvailable($copy);

        $this->assertTrue(true);
    }

    public function test_assert_copy_on_active_loan_aborts_422(): void
    {
        $copy = BookCopy::factory()->create(['status' => false]);
        $trx = \App\Models\Transaction::factory()->create(['status' => \App\Models\Transaction::STATUS_ACTIVA]);
        TransactionDetail::factory()->create(['transaction_id' => $trx->id, 'book_copy_id' => $copy->id, 'status' => TransactionDetail::STATUS_PRESTADO]);

        $this->expectException(HttpException::class);
        $this->service()->assertCopyAvailable($copy);
    }

    public function test_filtered_query_combines_search_and_estado(): void
    {
        Book::factory()->create(['titulo' => 'Filtro Estado', 'estado' => Book::STATUS_DISPONIBLE]);
        Book::factory()->create(['titulo' => 'Filtro Estado', 'estado' => Book::STATUS_INACTIVO]);

        $this->assertEquals(1, $this->service()->filteredQuery('Filtro Estado', null, null, Book::STATUS_INACTIVO)->count());
    }
}
