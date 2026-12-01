<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Author;
use App\Models\Book;
use App\Models\BookCategory;
use App\Models\BookCollection;
use App\Models\BookCopy;
use App\Services\BookService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BookTest extends TestCase
{
    use RefreshDatabase;

    public function test_book_can_be_created_without_isbn(): void
    {
        $book = Book::create([
            'titulo' => 'Obra sin ISBN',
            'observaciones' => 'Ficha incompleta.',
        ]);

        $this->assertNull($book->isbn);
        $this->assertDatabaseHas('libros', [
            'id' => $book->id,
            'titulo' => 'Obra sin ISBN',
            'isbn' => null,
        ]);
    }

    public function test_book_persists_the_bibliographic_fields(): void
    {
        $book = Book::create([
            'titulo' => 'Rayuela',
            'edicion' => '2a edición',
            'ciudad_publicacion' => 'Cumaná',
            'editorial' => 'Editorial Institucional',
            'anio_publicacion' => '1963',
            'numero_paginas' => '736',
            'volumen' => 'Tomo I',
            'isbn' => '9780307474728',
            'observaciones' => 'Primera impresión.',
            'codigo_dewey_cutter' => '863.6 C828',
            'imagen_portada' => 'portadas/rayuela.webp',
        ]);

        $book->refresh();

        $this->assertSame('Rayuela', $book->titulo);
        $this->assertSame('2a edición', $book->edicion);
        $this->assertSame('Cumaná', $book->ciudad_publicacion);
        $this->assertSame('Editorial Institucional', $book->editorial);
        $this->assertSame(1963, $book->anio_publicacion);
        $this->assertSame(736, $book->numero_paginas);
        $this->assertSame('Tomo I', $book->volumen);
        $this->assertSame('9780307474728', $book->isbn);
        $this->assertSame('Primera impresión.', $book->observaciones);
        $this->assertSame('863.6 C828', $book->codigo_dewey_cutter);
        $this->assertSame('portadas/rayuela.webp', $book->imagen_portada);
    }

    public function test_books_table_matches_the_target_columns(): void
    {
        $columns = DB::getSchemaBuilder()->getColumnListing('libros');

        $this->assertEqualsCanonicalizing([
            'id',
            'titulo',
            'edicion',
            'ciudad_publicacion',
            'editorial',
            'anio_publicacion',
            'numero_paginas',
            'volumen',
            'isbn',
            'observaciones',
            'codigo_dewey_cutter',
            'imagen_portada',
            'created_at',
            'updated_at',
            'deleted_at',
        ], $columns);

        $this->assertNotContains('coleccion_libro_id', $columns);

        $this->assertNotContains('title', $columns);
        $this->assertNotContains('description', $columns);
        $this->assertNotContains('stock', $columns);
        $this->assertNotContains('estado', $columns);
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

    public function test_book_belongs_to_many_collections(): void
    {
        $book = Book::factory()->create();
        $first = BookCollection::factory()->create();
        $second = BookCollection::factory()->create();

        $book->collections()->attach([$first->id, $second->id]);

        $this->assertEqualsCanonicalizing(
            [$first->id, $second->id],
            $book->refresh()->collections->pluck('id')->all()
        );
    }

    public function test_soft_deleted_collection_still_visible_in_relation(): void
    {
        $book = Book::factory()->create();
        $collection = BookCollection::factory()->create();
        $book->collections()->attach($collection->id);
        $collection->delete();

        $this->assertNotNull($book->refresh()->collections->first());
        $this->assertEquals($collection->id, $book->collections->first()->id);
    }

    public function test_has_many_copies(): void
    {
        $book = Book::factory()->create();
        BookCopy::factory()->create(['libro_id' => $book->id]);

        $this->assertCount(1, $book->fresh()->copies);
    }

    public function test_soft_deletes_book(): void
    {
        $book = Book::factory()->create();
        $book->delete();

        $this->assertSoftDeleted('libros', ['id' => $book->id]);
        $this->assertNull(Book::find($book->id));
    }

    public function test_filtered_query_searches_title_and_isbn(): void
    {
        $service = app(BookService::class);
        Book::factory()->create(['titulo' => 'Rayuela Única', 'isbn' => '9781111111111']);
        Book::factory()->create(['titulo' => 'Otro Título', 'isbn' => '9782222222222']);

        $this->assertEquals(1, $service->filteredQuery('rayuela')->count());
        $this->assertEquals(1, $service->filteredQuery('9782222222222')->count());
    }
}
