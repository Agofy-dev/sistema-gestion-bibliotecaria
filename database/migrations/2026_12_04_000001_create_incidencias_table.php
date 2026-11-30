<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Línea base de incidencias (F1-T5, RN-11).
 *
 * Una incidencia documenta un hecho protagonizado por un lector y registrado
 * por el Director. Nace `PENDIENTE` y luego se decide entre `SANCIONADA` y
 * `SIN_SANCION`. Si se informan lectura y ejemplar, la FK compuesta garantiza
 * que el ejemplar pertenece a la lectura.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incidencias', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lector_id')
                ->constrained(table: 'usuarios', column: 'id')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('registrado_por_id')
                ->constrained(table: 'usuarios', column: 'id')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->timestampTz('ocurrida_en');
            $table->text('descripcion');
            $table->text('observaciones')->nullable();
            $table->unsignedBigInteger('lectura_id')->nullable();
            $table->unsignedBigInteger('ejemplar_id')->nullable();
            $table->string('estado', 12)->default('PENDIENTE');
            $table->timestamps();

            $table->foreign('lectura_id')
                ->references('id')
                ->on('lecturas')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreign('ejemplar_id')
                ->references('id')
                ->on('ejemplares')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            $table->foreign(
                ['lectura_id', 'ejemplar_id'],
                'incidencias_lectura_ejemplar_foreign'
            )
                ->references(['id', 'ejemplar_id'])
                ->on('lecturas')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            $table->index(['lector_id', 'ocurrida_en']);
            $table->index('estado');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                "ALTER TABLE incidencias ADD CONSTRAINT incidencias_estado_check CHECK (estado IN ('PENDIENTE', 'SANCIONADA', 'SIN_SANCION'))"
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('incidencias');
    }
};
