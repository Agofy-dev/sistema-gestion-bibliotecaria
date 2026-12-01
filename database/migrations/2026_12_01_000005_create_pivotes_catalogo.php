<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Línea base de catálogo (F1-T2): pivotes N:M de obra.
 *
 * Orden de dominio en el nombre (`autor_libro`, `libro_categoria`,
 * `libro_coleccion`) y PK compuesta sin id ni timestamps.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('autor_libro', function (Blueprint $table): void {
            $table->foreignId('libro_id')
                ->constrained(table: 'libros', column: 'id')
                ->cascadeOnDelete();
            $table->foreignId('autor_id')
                ->constrained(table: 'autores', column: 'id')
                ->cascadeOnDelete();

            $table->primary(['libro_id', 'autor_id']);
        });

        Schema::create('libro_categoria', function (Blueprint $table): void {
            $table->foreignId('libro_id')
                ->constrained(table: 'libros', column: 'id')
                ->cascadeOnDelete();
            $table->foreignId('categoria_libro_id')
                ->constrained(table: 'categorias_libro', column: 'id')
                ->cascadeOnDelete();

            $table->primary(['libro_id', 'categoria_libro_id']);
        });

        Schema::create('libro_coleccion', function (Blueprint $table): void {
            $table->foreignId('libro_id')
                ->constrained(table: 'libros', column: 'id')
                ->cascadeOnDelete();
            $table->foreignId('coleccion_libro_id')
                ->constrained(table: 'colecciones_libro', column: 'id')
                ->cascadeOnDelete();

            $table->primary(['libro_id', 'coleccion_libro_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('libro_coleccion');
        Schema::dropIfExists('libro_categoria');
        Schema::dropIfExists('autor_libro');
    }
};
