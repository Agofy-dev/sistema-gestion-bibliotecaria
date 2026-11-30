<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F2-T1 · Alinea `books` con el ER lógico v1.0.1.
 *
 * - Renombra `titulo` → `title` y `descripcion` → `observations`.
 * - Agrega la ficha bibliográfica del ER.
 * - `isbn` pasa a VARCHAR(13) nullable y único.
 * - Elimina `stock` y `estado`: la disponibilidad se deriva (F2-T7).
 * - Conserva `imagen_portada` (extensión D2) y `deleted_at` (D1).
 * - NO toca `book_collection_id`; lo retira F2-T3 tras el backfill al pivote.
 */
return new class extends Migration
{
    public function up(): void
    {
        // El índice depende de `estado`; en SQLite no se puede eliminar la
        // columna mientras el índice exista.
        Schema::table('books', function (Blueprint $table): void {
            $table->dropIndex('books_estado_idx');
        });

        Schema::table('books', function (Blueprint $table): void {
            $table->renameColumn('titulo', 'title');
            $table->renameColumn('descripcion', 'observations');
        });

        Schema::table('books', function (Blueprint $table): void {
            $table->string('edition', 60)->nullable()->after('title');
            $table->string('publication_city', 100)->nullable()->after('edition');
            $table->string('publisher', 150)->nullable()->after('publication_city');
            $table->smallInteger('publication_year')->nullable()->after('publisher');
            $table->integer('page_count')->nullable()->after('publication_year');
            $table->string('volume', 30)->nullable()->after('page_count');
            $table->string('dewey_cutter', 40)->nullable()->after('isbn');
        });

        // Normaliza los ISBN heredados (guiones/espacios) antes de estrechar la
        // columna. Si el resultado excede 13 caracteres se conserva el valor y
        // PostgreSQL rechazará el cambio: en ese caso hay que limpiar el dato
        // (D4 permite `migrate:fresh` en desarrollo).
        DB::table('books')
            ->select(['id', 'isbn'])
            ->whereNotNull('isbn')
            ->orderBy('id')
            ->chunkById(100, function ($books): void {
                foreach ($books as $book) {
                    $normalized = preg_replace('/[^0-9X]/i', '', (string) $book->isbn);

                    if (is_string($normalized) && $normalized !== '' && mb_strlen($normalized) <= 13) {
                        DB::table('books')->where('id', $book->id)->update(['isbn' => $normalized]);
                    }
                }
            });

        Schema::table('books', function (Blueprint $table): void {
            $table->string('isbn', 13)->nullable()->change();
        });

        Schema::table('books', function (Blueprint $table): void {
            $table->dropColumn(['stock', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table): void {
            $table->integer('stock')->default(0);
            $table->string('estado')->default('disponible');
        });

        // `isbn` vuelve a NOT NULL: rellena los vacíos con un valor único.
        DB::table('books')->whereNull('isbn')->orderBy('id')->each(function ($book): void {
            DB::table('books')
                ->where('id', $book->id)
                ->update(['isbn' => 'LEGACY-'.$book->id]);
        });

        Schema::table('books', function (Blueprint $table): void {
            $table->string('isbn', 20)->nullable(false)->change();
        });

        Schema::table('books', function (Blueprint $table): void {
            $table->dropColumn([
                'edition',
                'publication_city',
                'publisher',
                'publication_year',
                'page_count',
                'volume',
                'dewey_cutter',
            ]);
        });

        Schema::table('books', function (Blueprint $table): void {
            $table->renameColumn('title', 'titulo');
            $table->renameColumn('observations', 'descripcion');
            $table->index('estado', 'books_estado_idx');
        });
    }
};
