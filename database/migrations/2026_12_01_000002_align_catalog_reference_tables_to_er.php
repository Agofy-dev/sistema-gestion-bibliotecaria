<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F2-T2 · Alinea autores, categorías y colecciones con el ER lógico.
 *
 * - `authors`: elimina `code` y `status` (conserva `deleted_at` por D1).
 * - `book_categories`: agrega `description`; elimina `code` y `status`.
 * - `book_collections`: agrega `description`; elimina `code`, `status` y
 *   `disable`.
 *
 * No toca `books.book_collection_id`; lo retira F2-T3 después del backfill.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('authors', function (Blueprint $table): void {
            $table->dropColumn(['code', 'status']);
        });

        Schema::table('book_categories', function (Blueprint $table): void {
            $table->dropUnique(['code']);
        });

        Schema::table('book_categories', function (Blueprint $table): void {
            $table->string('description', 255)->nullable()->after('name');
            $table->dropColumn(['code', 'status']);
        });

        Schema::table('book_collections', function (Blueprint $table): void {
            $table->dropUnique(['code']);
        });

        Schema::table('book_collections', function (Blueprint $table): void {
            $table->string('description', 255)->nullable()->after('name');
            $table->dropColumn(['code', 'status', 'disable']);
        });
    }

    public function down(): void
    {
        Schema::table('authors', function (Blueprint $table): void {
            $table->string('code')->nullable()->after('name');
            $table->boolean('status')->default(true)->after('code');
        });

        foreach (DB::table('authors')->select('id')->orderBy('id')->pluck('id') as $id) {
            DB::table('authors')->where('id', $id)->update(['code' => 'AUTH-'.$id]);
        }

        Schema::table('authors', function (Blueprint $table): void {
            $table->string('code')->nullable(false)->change();
        });

        Schema::table('book_categories', function (Blueprint $table): void {
            $table->string('code')->nullable()->after('name');
            $table->boolean('status')->default(true)->after('code');
        });

        foreach (DB::table('book_categories')->select('id')->orderBy('id')->pluck('id') as $id) {
            DB::table('book_categories')->where('id', $id)->update(['code' => 'CAT-'.$id]);
        }

        Schema::table('book_categories', function (Blueprint $table): void {
            $table->string('code')->nullable(false)->change();
            $table->unique('code');
            $table->dropColumn('description');
        });

        Schema::table('book_collections', function (Blueprint $table): void {
            $table->string('code')->nullable()->after('name');
            $table->boolean('status')->default(true)->after('code');
            $table->boolean('disable')->default(false)->after('status');
        });

        foreach (DB::table('book_collections')->select('id')->orderBy('id')->pluck('id') as $id) {
            DB::table('book_collections')->where('id', $id)->update(['code' => 'COL-'.$id]);
        }

        Schema::table('book_collections', function (Blueprint $table): void {
            $table->string('code')->nullable(false)->change();
            $table->unique('code');
            $table->dropColumn('description');
        });
    }
};
