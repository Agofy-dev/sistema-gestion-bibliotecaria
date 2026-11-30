<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Author;
use App\Models\Book;
use App\Models\BookCategory;
use App\Models\BookCollection;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CatalogSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_reference_tables_match_the_target_columns(): void
    {
        $this->assertEqualsCanonicalizing(
            ['id', 'name', 'created_at', 'updated_at', 'deleted_at'],
            DB::getSchemaBuilder()->getColumnListing('authors')
        );

        $this->assertEqualsCanonicalizing(
            ['id', 'name', 'description', 'created_at', 'updated_at', 'deleted_at'],
            DB::getSchemaBuilder()->getColumnListing('book_categories')
        );

        $this->assertEqualsCanonicalizing(
            ['id', 'name', 'description', 'created_at', 'updated_at', 'deleted_at'],
            DB::getSchemaBuilder()->getColumnListing('book_collections')
        );
    }

    public function test_pivots_have_only_the_two_composite_key_columns(): void
    {
        $this->assertSame(['book_id', 'author_id'], DB::getSchemaBuilder()->getColumnListing('author_book'));
        $this->assertSame(
            ['book_id', 'book_category_id'],
            DB::getSchemaBuilder()->getColumnListing('book_category_book')
        );
        $this->assertSame(
            ['book_id', 'book_collection_id'],
            DB::getSchemaBuilder()->getColumnListing('book_book_collection')
        );
    }

    public function test_pivot_rejects_duplicate_pairs(): void
    {
        $book = Book::factory()->create();
        $author = Author::factory()->create();

        DB::table('author_book')->insert(['book_id' => $book->id, 'author_id' => $author->id]);

        $this->expectException(QueryException::class);

        DB::table('author_book')->insert(['book_id' => $book->id, 'author_id' => $author->id]);
    }

    public function test_relations_still_work_after_rebuilding_the_pivots(): void
    {
        $book = Book::factory()->create();
        $author = Author::factory()->create();
        $category = BookCategory::factory()->create();
        $collection = BookCollection::factory()->create();

        $book->authors()->attach($author->id);
        $book->categories()->attach($category->id);

        $this->assertTrue($book->authors()->whereKey($author->id)->exists());
        $this->assertTrue($book->categories()->whereKey($category->id)->exists());
        $this->assertContains('description', $collection->getFillable());
    }
}
