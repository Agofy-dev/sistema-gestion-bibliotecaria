<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Línea base de donaciones (F1-T3): donaciones y su vínculo con ejemplares.
 *
 * La donación nace `RECIBIDA` y el Director la decide una sola vez
 * (`ACEPTADA`/`RECHAZADA`); no se edita ni se elimina, por eso no lleva
 * soft delete. Los CHECK monetarios y de dominio solo se declaran en
 * PostgreSQL (SQLite los valida en Form Request y tests).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donaciones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('donante_id')
                ->constrained(table: 'donantes', column: 'id')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('registrado_por_id')
                ->constrained(table: 'usuarios', column: 'id');
            $table->string('tipo_donacion', 14);
            $table->timestampTz('recibida_en');
            $table->text('descripcion');
            $table->text('observaciones')->nullable();
            $table->decimal('monto', 14, 2)->nullable();
            $table->string('moneda', 10)->nullable();
            $table->string('estado', 10)->default('RECIBIDA');
            $table->foreignId('decidido_por_id')
                ->nullable()
                ->constrained(table: 'usuarios', column: 'id')
                ->nullOnDelete();
            $table->timestampTz('decidida_en')->nullable();
            $table->text('observaciones_decision')->nullable();
            $table->timestamps();

            $table->index('estado');
            $table->index('tipo_donacion');
            $table->index('recibida_en');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE donaciones ADD CONSTRAINT donaciones_tipo_check CHECK (tipo_donacion IN ('BIBLIOGRAFICA', 'ARTICULOS', 'MONETARIA'))");
            DB::statement("ALTER TABLE donaciones ADD CONSTRAINT donaciones_estado_check CHECK (estado IN ('RECIBIDA', 'ACEPTADA', 'RECHAZADA'))");
            DB::statement("ALTER TABLE donaciones ADD CONSTRAINT donaciones_moneda_check CHECK (moneda IS NULL OR moneda IN ('BOLIVARES', 'DOLARES', 'EUROS'))");
            DB::statement("ALTER TABLE donaciones ADD CONSTRAINT donaciones_monto_check CHECK ((tipo_donacion = 'MONETARIA' AND monto IS NOT NULL AND monto > 0 AND moneda IS NOT NULL) OR (tipo_donacion <> 'MONETARIA' AND monto IS NULL AND moneda IS NULL))");
        }

        Schema::table('ejemplares', function (Blueprint $table): void {
            $table->foreignId('donacion_id')
                ->nullable()
                ->after('libro_id')
                ->constrained(table: 'donaciones', column: 'id')
                ->nullOnDelete();

            $table->index('donacion_id');
        });
    }

    public function down(): void
    {
        Schema::table('ejemplares', function (Blueprint $table): void {
            $table->dropIndex(['donacion_id']);
            $table->dropConstrainedForeignId('donacion_id');
        });

        Schema::dropIfExists('donaciones');
    }
};
