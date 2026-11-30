<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Línea base de catálogo (F1-T2): obras bibliográficas.
 *
 * `imagen_portada` es una extensión aprobada (ADR-0001 D2) que ya estaba en
 * español; `isbn` se conserva por ser un acrónimo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('libros', function (Blueprint $table): void {
            $table->id();
            $table->string('titulo');
            $table->string('isbn', 13)->nullable()->unique();
            $table->string('edicion', 60)->nullable();
            $table->string('ciudad_publicacion', 100)->nullable();
            $table->string('editorial', 150)->nullable();
            $table->smallInteger('anio_publicacion')->nullable();
            $table->integer('numero_paginas')->nullable();
            $table->string('volumen', 30)->nullable();
            $table->text('observaciones')->nullable();
            $table->string('codigo_dewey_cutter', 40)->nullable();
            $table->string('imagen_portada')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('libros');
    }
};
