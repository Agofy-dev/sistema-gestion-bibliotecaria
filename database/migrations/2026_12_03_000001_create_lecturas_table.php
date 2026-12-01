<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Línea base de lecturas en sala (F1-T4).
 *
 * Una lectura vincula un lector con un ejemplar y permanece activa mientras
 * `finalizada_en` sea nula. Los índices únicos parciales impiden dos lecturas
 * activas del mismo lector o del mismo ejemplar (RN-02); PostgreSQL y SQLite
 * aceptan la misma sentencia `CREATE UNIQUE INDEX ... WHERE`.
 *
 * `UNIQUE (id, ejemplar_id)` existe para la FK compuesta de `incidencias`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lecturas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lector_id')
                ->constrained(table: 'usuarios', column: 'id')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('ejemplar_id')
                ->constrained(table: 'ejemplares', column: 'id')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('registrado_por_id')
                ->constrained(table: 'usuarios', column: 'id')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->timestampTz('iniciada_en');
            $table->timestampTz('finalizada_en')->nullable();
            $table->timestamps();

            $table->unique(['id', 'ejemplar_id'], 'lecturas_id_ejemplar_unique');
        });

        DB::statement(
            'CREATE UNIQUE INDEX lecturas_lector_activa ON lecturas (lector_id) WHERE finalizada_en IS NULL'
        );
        DB::statement(
            'CREATE UNIQUE INDEX lecturas_ejemplar_activo ON lecturas (ejemplar_id) WHERE finalizada_en IS NULL'
        );
        DB::statement(
            'CREATE INDEX lecturas_finalizada_en_index ON lecturas (finalizada_en)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('lecturas');
    }
};
