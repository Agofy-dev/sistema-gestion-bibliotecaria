<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F2-T3 · Crea el pivote N:M `book_book_collection` y hace backfill desde
 * `books.book_collection_id`. La columna se retira en la migración siguiente.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_book_collection', function (Blueprint $table): void {
            $table->foreignId('book_id');
            $table->foreignId('book_collection_id');

            $table->foreign('book_id', 'book_book_collection_book_id_foreign')
                ->references('id')
                ->on('books')
                ->cascadeOnDelete();
            $table->foreign('book_collection_id', 'book_book_collection_book_collection_id_foreign')
                ->references('id')
                ->on('book_collections')
                ->cascadeOnDelete();

            $table->primary(['book_id', 'book_collection_id']);
        });

        $before = DB::table('books')->whereNotNull('book_collection_id')->count();

        DB::statement(
            'INSERT INTO book_book_collection (book_id, book_collection_id)
             SELECT id, book_collection_id FROM books WHERE book_collection_id IS NOT NULL'
        );

        if (DB::table('book_book_collection')->count() !== $before) {
            throw new RuntimeException('book_book_collection: el backfill no coincide con las obras con colección.');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('book_book_collection');
    }
};
