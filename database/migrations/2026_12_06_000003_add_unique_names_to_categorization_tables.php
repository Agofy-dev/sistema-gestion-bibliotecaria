<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F7-T6 · UNIQUE de `name` en categorías y colecciones.
 *
 * El diccionario §2.2 y §2.3 declara `name` como UQ; la alineación de F2 no lo
 * había aplicado. La auditoría automática de F7-T6 lo detectó.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('book_categories', function (Blueprint $table): void {
            $table->unique('name');
        });

        Schema::table('book_collections', function (Blueprint $table): void {
            $table->unique('name');
        });
    }

    public function down(): void
    {
        Schema::table('book_categories', function (Blueprint $table): void {
            $table->dropUnique(['name']);
        });

        Schema::table('book_collections', function (Blueprint $table): void {
            $table->dropUnique(['name']);
        });
    }
};
