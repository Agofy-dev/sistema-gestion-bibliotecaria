<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Línea base de sanciones (F1-T5, RF-20).
 *
 * Una incidencia produce como máximo una sanción (`incidencia_id` UNIQUE). La
 * sanción conserva la instantánea de la regla aplicada y copia los permisos
 * restringidos en `sancion_permiso`. Los CHECK condicionales solo se declaran
 * en PostgreSQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sanciones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('incidencia_id')
                ->unique()
                ->constrained(table: 'incidencias', column: 'id')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('regla_sancion_id')
                ->constrained(table: 'reglas_sancion', column: 'id')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('decidido_por_id')
                ->constrained(table: 'usuarios', column: 'id')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->timestampTz('aplicada_en');
            $table->string('estado', 10)->default('VIGENTE');
            $table->timestampTz('vence_en')->nullable();
            $table->timestampTz('cerrada_en')->nullable();
            $table->foreignId('cerrado_por_id')
                ->nullable()
                ->constrained(table: 'usuarios', column: 'id')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('conducta_instantanea');
            $table->string('gravedad_instantanea', 5);
            $table->string('medida_instantanea', 25);
            $table->unsignedSmallInteger('dias_duracion_instantanea')->nullable();
            $table->timestamps();

            $table->index('estado');
            $table->index('vence_en');
        });

        Schema::create('sancion_permiso', function (Blueprint $table): void {
            $table->foreignId('sancion_id')
                ->constrained(table: 'sanciones', column: 'id')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('permiso_id')
                ->constrained(table: 'permisos', column: 'id')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->primary(['sancion_id', 'permiso_id']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                "ALTER TABLE sanciones ADD CONSTRAINT sanciones_estado_check CHECK (estado IN ('VIGENTE', 'LEVANTADA', 'CUMPLIDA'))"
            );
            DB::statement(
                "ALTER TABLE sanciones ADD CONSTRAINT sanciones_vence_check CHECK (medida_instantanea = 'SUSPENSION_TEMPORAL' OR vence_en IS NULL)"
            );
            DB::statement(
                "ALTER TABLE sanciones ADD CONSTRAINT sanciones_cierre_check CHECK (
                    estado = 'VIGENTE'
                    OR (medida_instantanea = 'SUSPENSION_TEMPORAL' AND cerrada_en IS NULL AND cerrado_por_id IS NULL)
                    OR (cerrada_en IS NOT NULL AND cerrado_por_id IS NOT NULL)
                )"
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sancion_permiso');
        Schema::dropIfExists('sanciones');
    }
};
