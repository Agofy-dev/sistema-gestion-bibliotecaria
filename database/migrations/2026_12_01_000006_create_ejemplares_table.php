<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Línea base de catálogo (F1-T2): ejemplares físicos.
 *
 * La condición física y la disponibilidad son derivadas (RN-02, RN-04); solo
 * se persisten el estado operativo y la marca de restricción patrimonial.
 * `donacion_id` se agrega en la migración de donaciones (F1-T3) para respetar
 * el orden de dominio.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ejemplares', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('libro_id')
                ->constrained(table: 'libros', column: 'id')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('codigo_barras')->unique();
            $table->boolean('es_restringido')->default(false);
            $table->string('estado_operativo', 10)->default('ACTIVO');
            $table->timestamps();
            $table->softDeletes();

            $table->index('libro_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE ejemplares ADD CONSTRAINT ejemplares_estado_operativo_check CHECK (estado_operativo IN ('ACTIVO', 'PERDIDO', 'DE_BAJA'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ejemplares');
    }
};
