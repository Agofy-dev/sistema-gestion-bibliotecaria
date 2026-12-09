<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * `v_restricciones_activas` respeta `vence_en` (RF-20).
 *
 * Una suspensión temporal cuya fecha de vencimiento ya pasó deja de restringir
 * en el mismo instante del vencimiento, sin esperar a que el comando diario
 * `sanciones:expirar` la marque CUMPLIDA. Solo PostgreSQL: en SQLite la
 * aplicación usa `Usuario::restriccionesActivas()`, que aplica el mismo filtro.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_restricciones_activas AS
            SELECT
                inc.lector_id,
                s.id AS sancion_id,
                sp.permiso_id,
                p.codigo AS permiso_codigo
            FROM sanciones s
            INNER JOIN incidencias inc ON inc.id = s.incidencia_id
            INNER JOIN sancion_permiso sp ON sp.sancion_id = s.id
            INNER JOIN permisos p ON p.id = sp.permiso_id
            WHERE s.estado = 'VIGENTE'
              AND (s.vence_en IS NULL OR s.vence_en > now())
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // Restaura la definición anterior (solo por `estado`), de modo que la
        // migración sea reversible sin tocar la migración ya aplicada.
        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_restricciones_activas AS
            SELECT
                inc.lector_id,
                s.id AS sancion_id,
                sp.permiso_id,
                p.codigo AS permiso_codigo
            FROM sanciones s
            INNER JOIN incidencias inc ON inc.id = s.incidencia_id
            INNER JOIN sancion_permiso sp ON sp.sancion_id = s.id
            INNER JOIN permisos p ON p.id = sp.permiso_id
            WHERE s.estado = 'VIGENTE'
        SQL);
    }
};
