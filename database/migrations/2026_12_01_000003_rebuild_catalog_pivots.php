<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F2-T2 · Recrea los pivotes de obra con PK compuesta, sin `id` ni timestamps.
 *
 * Conserva las filas existentes y verifica el conteo antes/después. Las FKs
 * usan `cascadeOnDelete` según el diccionario (§9).
 */
return new class extends Migration
{
    public function up(): void
    {
        $before = DB::table('author_book')->count();

        Schema::create('author_book_v2', function (Blueprint $table): void {
            $table->foreignId('book_id');
            $table->foreignId('author_id');

            $table->foreign('book_id', 'author_book_book_id_foreign')
                ->references('id')
                ->on('books')
                ->cascadeOnDelete();
            $table->foreign('author_id', 'author_book_author_id_foreign')
                ->references('id')
                ->on('authors')
                ->cascadeOnDelete();

            $table->primary(['book_id', 'author_id']);
        });

        DB::statement('INSERT INTO author_book_v2 (book_id, author_id) SELECT book_id, author_id FROM author_book');

        if (DB::table('author_book_v2')->count() !== $before) {
            throw new RuntimeException('author_book: el conteo cambió durante la migración.');
        }

        Schema::drop('author_book');
        Schema::rename('author_book_v2', 'author_book');

        $before = DB::table('book_category_book')->count();

        Schema::create('book_category_book_v2', function (Blueprint $table): void {
            $table->foreignId('book_id');
            $table->foreignId('book_category_id');

            $table->foreign('book_id', 'book_category_book_book_id_foreign')
                ->references('id')
                ->on('books')
                ->cascadeOnDelete();
            $table->foreign('book_category_id', 'book_category_book_book_category_id_foreign')
                ->references('id')
                ->on('book_categories')
                ->cascadeOnDelete();

            $table->primary(['book_id', 'book_category_id']);
        });

        DB::statement(
            'INSERT INTO book_category_book_v2 (book_id, book_category_id)
             SELECT book_id, book_category_id FROM book_category_book'
        );

        if (DB::table('book_category_book_v2')->count() !== $before) {
            throw new RuntimeException('book_category_book: el conteo cambió durante la migración.');
        }

        Schema::drop('book_category_book');
        Schema::rename('book_category_book_v2', 'book_category_book');
    }

    public function down(): void
    {
        $before = DB::table('author_book')->count();

        Schema::create('author_book_v1', function (Blueprint $table): void {
            $table->id();
            $table->timestamps();

            $table->foreignId('author_id');
            $table->foreignId('book_id');

            $table->foreign('author_id', 'author_book_author_id_foreign')
                ->references('id')
                ->on('authors')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('book_id', 'author_book_book_id_foreign')
                ->references('id')
                ->on('books')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->unique(['author_id', 'book_id']);
        });

        DB::statement('INSERT INTO author_book_v1 (book_id, author_id) SELECT book_id, author_id FROM author_book');

        if (DB::table('author_book_v1')->count() !== $before) {
            throw new RuntimeException('author_book (rollback): el conteo cambió.');
        }

        Schema::drop('author_book');
        Schema::rename('author_book_v1', 'author_book');

        $before = DB::table('book_category_book')->count();

        Schema::create('book_category_book_v1', function (Blueprint $table): void {
            $table->id();
            $table->timestamps();

            $table->foreignId('book_category_id');
            $table->foreignId('book_id');

            $table->foreign('book_category_id', 'book_category_book_book_category_id_foreign')
                ->references('id')
                ->on('book_categories')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('book_id', 'book_category_book_book_id_foreign')
                ->references('id')
                ->on('books')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->unique(['book_category_id', 'book_id']);
        });

        DB::statement(
            'INSERT INTO book_category_book_v1 (book_id, book_category_id)
             SELECT book_id, book_category_id FROM book_category_book'
        );

        if (DB::table('book_category_book_v1')->count() !== $before) {
            throw new RuntimeException('book_category_book (rollback): el conteo cambió.');
        }

        Schema::drop('book_category_book');
        Schema::rename('book_category_book_v1', 'book_category_book');
    }
};
