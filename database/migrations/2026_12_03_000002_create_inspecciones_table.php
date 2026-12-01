<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Línea base de inspecciones físicas obligatorias (F1-T4, RN-04).
 *
 * Cada inspección original puede corregirse una sola vez y la corrección debe
 * pertenecer a la misma lectura. La FK compuesta
 * `(corrige_inspeccion_id, lectura_id)` → `inspecciones(id, lectura_id)`
 * exige el UNIQUE correspondiente en el destino.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspecciones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lectura_id')
                ->constrained(table: 'lecturas', column: 'id')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('inspeccionado_por_id')
                ->constrained(table: 'usuarios', column: 'id')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->timestampTz('inspeccionada_en');
            $table->string('resultado', 20);
            $table->text('observaciones')->nullable();
            $table->unsignedBigInteger('corrige_inspeccion_id')->nullable();
            $table->timestamps();

            $table->unique(['id', 'lectura_id'], 'inspecciones_id_lectura_unique');
            $table->unique('corrige_inspeccion_id', 'inspecciones_corrige_unique');

            $table->foreign(
                ['corrige_inspeccion_id', 'lectura_id'],
                'inspecciones_corrige_lectura_foreign'
            )
                ->references(['id', 'lectura_id'])
                ->on('inspecciones')
                ->restrictOnDelete()
                ->restrictOnUpdate();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                "ALTER TABLE inspecciones ADD CONSTRAINT inspecciones_resultado_check CHECK (resultado IN ('BUENAS_CONDICIONES', 'CON_DAÑOS'))"
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inspecciones');
    }
};
