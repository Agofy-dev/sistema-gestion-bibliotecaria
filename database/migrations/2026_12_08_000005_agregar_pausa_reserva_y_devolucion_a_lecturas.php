<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Frente 5B · Pausa, reserva y devolución solicitada de una lectura.
 *
 * `finalizada_en` sigue siendo el cierre definitivo (solo lo escribe la
 * inspección física obligatoria); los demás estados se derivan de estas
 * columnas:
 *
 *   - `pausada_en` + `motivo_pausa` = CONTINUARE_MANANA o NO_SEGUIR/TERMINE.
 *   - `reserva_vence_en` = 16:00 del siguiente día hábil cuando se pausa para
 *     continuar mañana; el ejemplar queda reservado hasta ese momento.
 *   - `devolucion_solicitada_en` = el lector pidió devolver; el Bibliotecario
 *     confirma con la inspección.
 *
 * El índice parcial de la reserva acelera la alerta de reservas vencidas. El
 * CHECK de `motivo_pausa` solo se declara en PostgreSQL (patrón del proyecto);
 * SQLite valida el dominio en el modelo y el servicio.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lecturas', function (Blueprint $table): void {
            $table->timestampTz('pausada_en')->nullable();
            $table->string('motivo_pausa', 20)->nullable();
            $table->timestampTz('reserva_vence_en')->nullable();
            $table->timestampTz('devolucion_solicitada_en')->nullable();
        });

        DB::statement(
            'CREATE INDEX lecturas_reserva_vence_index ON lecturas (reserva_vence_en) WHERE reserva_vence_en IS NOT NULL'
        );

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                "ALTER TABLE lecturas ADD CONSTRAINT lecturas_motivo_pausa_check CHECK (motivo_pausa IS NULL OR motivo_pausa IN ('CONTINUARE_MANANA', 'NO_SEGUIR', 'TERMINE'))"
            );
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE lecturas DROP CONSTRAINT IF EXISTS lecturas_motivo_pausa_check');
        }

        DB::statement('DROP INDEX IF EXISTS lecturas_reserva_vence_index');

        Schema::table('lecturas', function (Blueprint $table): void {
            $table->dropColumn([
                'pausada_en',
                'motivo_pausa',
                'reserva_vence_en',
                'devolucion_solicitada_en',
            ]);
        });
    }
};
