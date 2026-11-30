<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F4-T3 · Vista derivada de disponibilidad por ejemplar (solo PostgreSQL).
 *
 * `physical_condition` es el resultado de la última inspección válida del
 * ejemplar (la que ninguna regularización corrige). `is_available` combina:
 * estado operativo ACTIVO + sin lectura activa + sin daño vigente o sin
 * inspecciones. La aplicación mantiene un equivalente Eloquent para SQLite
 * (tests), según §4.6 de la arquitectura.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_book_copy_status AS
            SELECT
                bc.id AS book_copy_id,
                insp.result AS physical_condition,
                (act.id IS NOT NULL) AS has_active_reading,
                (
                    bc.operational_status = 'ACTIVO'
                    AND act.id IS NULL
                    AND (insp.result IS NULL OR insp.result = 'BUENAS_CONDICIONES')
                ) AS is_available
            FROM book_copies bc
            LEFT JOIN LATERAL (
                SELECT i.result
                FROM inspections i
                INNER JOIN readings r ON r.id = i.reading_id
                WHERE r.book_copy_id = bc.id
                  AND NOT EXISTS (
                      SELECT 1 FROM inspections c
                      WHERE c.corrects_inspection_id = i.id
                  )
                ORDER BY i.inspected_at DESC, i.id DESC
                LIMIT 1
            ) insp ON TRUE
            LEFT JOIN LATERAL (
                SELECT r.id
                FROM readings r
                WHERE r.book_copy_id = bc.id
                  AND r.finalized_at IS NULL
                LIMIT 1
            ) act ON TRUE
            SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP VIEW IF EXISTS v_book_copy_status');
    }
};
