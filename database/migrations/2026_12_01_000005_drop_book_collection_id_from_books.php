<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F2-T3 · Retira `books.book_collection_id` una vez creado el pivote.
 *
 * El `down()` restaura la columna 1:N y toma la primera colección del pivote
 * (orden por id) para cada obra; el pivote puede contener más de una.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table): void {
            $table->dropIndex('books_collection_idx');
        });

        Schema::table('books', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('book_collection_id');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table): void {
            $table->foreignId('book_collection_id')
                ->nullable()
                ->after('id')
                ->constrained(table: 'book_collections', column: 'id')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::table('books', function (Blueprint $table): void {
            $table->index('book_collection_id', 'books_collection_idx');
        });

        $pairs = DB::table('book_book_collection')
            ->orderBy('book_collection_id')
            ->get(['book_id', 'book_collection_id']);

        $assigned = [];

        foreach ($pairs as $pair) {
            if (isset($assigned[$pair->book_id])) {
                continue;
            }

            $assigned[$pair->book_id] = true;

            DB::table('books')
                ->where('id', $pair->book_id)
                ->update(['book_collection_id' => $pair->book_collection_id]);
        }
    }
};
