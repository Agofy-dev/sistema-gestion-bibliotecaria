<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F4-T1 · Lecturas en sala.
 *
 * Una lectura = un lector + un ejemplar (RN-01) y permanece activa hasta su
 * devolución definitiva (RN-03): `finalized_at IS NULL` es la única marca de
 * vigencia, sin vencimientos ni cierres por horario.
 *
 * Los índices únicos parciales impiden, a nivel de base de datos, dos lecturas
 * activas del mismo lector (RN-02) o del mismo ejemplar. PostgreSQL y SQLite
 * aceptan la misma sentencia `CREATE UNIQUE INDEX ... WHERE`.
 *
 * `UNIQUE (id, book_copy_id)` existe para la FK compuesta de `incidents`
 * (F5-T1), que exige un par referenciable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('readings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reader_user_id')
                ->constrained(table: 'users', column: 'id')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('book_copy_id')
                ->constrained(table: 'book_copies', column: 'id')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('registered_by_user_id')
                ->constrained(table: 'users', column: 'id')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->timestampTz('started_at');
            $table->timestampTz('finalized_at')->nullable();
            $table->timestamps();

            $table->unique(['id', 'book_copy_id'], 'readings_id_book_copy_unique');
        });

        // Índices únicos parciales: una sola lectura activa por lector y por
        // ejemplar. La sentencia es válida en PostgreSQL y SQLite.
        DB::statement(
            'CREATE UNIQUE INDEX readings_active_reader ON readings (reader_user_id) WHERE finalized_at IS NULL'
        );
        DB::statement(
            'CREATE UNIQUE INDEX readings_active_copy ON readings (book_copy_id) WHERE finalized_at IS NULL'
        );
        DB::statement(
            'CREATE INDEX readings_finalized_at_index ON readings (finalized_at)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('readings');
    }
};
