<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Línea base de reglas de sanción (F1-T5, RF-21).
 *
 * Cada regla fija una conducta, una gravedad y una única medida. La duración
 * solo aplica a `SUSPENSION_TEMPORAL`. La matriz de permisos restringidos es
 * explícita y cae en cascada al borrar la regla o el permiso.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reglas_sancion', function (Blueprint $table): void {
            $table->id();
            $table->string('conducta');
            $table->string('gravedad', 5);
            $table->string('tipo_medida', 25);
            $table->unsignedSmallInteger('dias_duracion')->nullable();
            $table->boolean('activa')->default(true);
            $table->timestamps();

            $table->index('gravedad');
            $table->index('tipo_medida');
            $table->index('activa');
        });

        Schema::create('regla_sancion_permiso', function (Blueprint $table): void {
            $table->foreignId('regla_sancion_id')
                ->constrained(table: 'reglas_sancion', column: 'id')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('permiso_id')
                ->constrained(table: 'permisos', column: 'id')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->primary(['regla_sancion_id', 'permiso_id']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                "ALTER TABLE reglas_sancion ADD CONSTRAINT reglas_sancion_gravedad_check CHECK (gravedad IN ('BAJO', 'MEDIO', 'ALTO'))"
            );
            DB::statement(
                "ALTER TABLE reglas_sancion ADD CONSTRAINT reglas_sancion_tipo_medida_check CHECK (tipo_medida IN ('AMONESTACION', 'SUSPENSION_TEMPORAL', 'REPOSICION_EJEMPLAR', 'BLOQUEO_DEFINITIVO'))"
            );
            DB::statement(
                "ALTER TABLE reglas_sancion ADD CONSTRAINT reglas_sancion_duracion_check CHECK (
                    (tipo_medida = 'SUSPENSION_TEMPORAL' AND dias_duracion IS NOT NULL AND dias_duracion > 0)
                    OR (tipo_medida <> 'SUSPENSION_TEMPORAL' AND dias_duracion IS NULL)
                )"
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('regla_sancion_permiso');
        Schema::dropIfExists('reglas_sancion');
    }
};
