<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Solicitudes de lectura en sala (Frente 4).
 *
 * Una solicitud nace `EN_REVISION`, la decide el Bibliotecario
 * (`APROBADA`/`RECHAZADA`) y, al entregar el ejemplar, se convierte en una
 * lectura en sala (`ENTREGADA`). El índice único parcial impide dos
 * solicitudes activas del mismo lector sobre el mismo ejemplar; PostgreSQL y
 * SQLite aceptan la misma sentencia `CREATE UNIQUE INDEX ... WHERE`.
 *
 * El CHECK de estados solo se declara en PostgreSQL; SQLite (tests) valida los
 * estados en el modelo y en el servicio.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitudes_lectura', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lector_id')
                ->constrained(table: 'usuarios', column: 'id')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('libro_id')
                ->constrained(table: 'libros', column: 'id')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('ejemplar_id')
                ->constrained(table: 'ejemplares', column: 'id')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('estado', 12)->default('EN_REVISION');
            $table->text('motivo_rechazo')->nullable();
            $table->foreignId('revisado_por_id')
                ->nullable()
                ->constrained(table: 'usuarios', column: 'id')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->timestampTz('revisada_en')->nullable();
            $table->timestampTz('entregada_en')->nullable();
            $table->foreignId('lectura_id')
                ->nullable()
                ->unique()
                ->constrained(table: 'lecturas', column: 'id')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->timestamps();

            $table->index('estado');
            $table->index('lector_id');
            $table->index('libro_id');
            $table->index('ejemplar_id');
            $table->index(['lector_id', 'estado'], 'solicitudes_lectura_lector_estado_index');
        });

        DB::statement(
            "CREATE UNIQUE INDEX solicitudes_lectura_activa ON solicitudes_lectura (lector_id, ejemplar_id) WHERE estado IN ('EN_REVISION', 'APROBADA')"
        );

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                "ALTER TABLE solicitudes_lectura ADD CONSTRAINT solicitudes_lectura_estado_check CHECK (estado IN ('EN_REVISION', 'APROBADA', 'RECHAZADA', 'ENTREGADA'))"
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitudes_lectura');
    }
};
