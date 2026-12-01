<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Vistas derivadas (F1-T6).
 *
 * Solo PostgreSQL: SQLite no las crea y la aplicación usa las consultas
 * Eloquent equivalentes en tests. Las columnas expuestas se nombran en
 * español siguiendo el glosario:
 *
 * - `v_estado_ejemplar`: `ejemplar_id`, `condicion_fisica`,
 *   `tiene_lectura_activa`, `esta_disponible`.
 * - `v_inspecciones_validas`: columnas de `inspecciones`.
 * - `v_restricciones_activas`: `lector_id`, `sancion_id`, `permiso_id`,
 *   `permiso_codigo`.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE VIEW v_estado_ejemplar AS
            SELECT
                e.id AS ejemplar_id,
                insp.resultado AS condicion_fisica,
                (act.id IS NOT NULL) AS tiene_lectura_activa,
                (
                    e.estado_operativo = 'ACTIVO'
                    AND act.id IS NULL
                    AND (insp.resultado IS NULL OR insp.resultado = 'BUENAS_CONDICIONES')
                ) AS esta_disponible
            FROM ejemplares e
            LEFT JOIN LATERAL (
                SELECT i.resultado
                FROM inspecciones i
                INNER JOIN lecturas l ON l.id = i.lectura_id
                WHERE l.ejemplar_id = e.id
                  AND NOT EXISTS (
                      SELECT 1 FROM inspecciones c
                      WHERE c.corrige_inspeccion_id = i.id
                  )
                ORDER BY i.inspeccionada_en DESC, i.id DESC
                LIMIT 1
            ) insp ON TRUE
            LEFT JOIN LATERAL (
                SELECT l.id
                FROM lecturas l
                WHERE l.ejemplar_id = e.id
                  AND l.finalizada_en IS NULL
                LIMIT 1
            ) act ON TRUE
        SQL);

        DB::statement(<<<'SQL'
            CREATE VIEW v_inspecciones_validas AS
            SELECT i.*
            FROM inspecciones i
            WHERE NOT EXISTS (
                SELECT 1
                FROM inspecciones c
                WHERE c.corrige_inspeccion_id = i.id
            )
        SQL);

        DB::statement(<<<'SQL'
            CREATE VIEW v_restricciones_activas AS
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

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP VIEW IF EXISTS v_restricciones_activas');
        DB::statement('DROP VIEW IF EXISTS v_inspecciones_validas');
        DB::statement('DROP VIEW IF EXISTS v_estado_ejemplar');
    }
};
