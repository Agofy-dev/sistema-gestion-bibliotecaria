<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F7-T5 · Vista `v_valid_inspections` del diccionario §6.
 *
 * Una inspección es válida cuando ninguna otra la corrige. F4 resolvió esta
 * semántica en Eloquent (`Inspection::valid()`, `Reading::validInspection()`),
 * pero la vista PostgreSQL nunca se creó. Se agrega aquí para que el esquema
 * final coincida con el diccionario.
 *
 * SQLite no la crea: el equivalente Eloquent cubre los tests.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(
            'CREATE VIEW v_valid_inspections AS
             SELECT i.*
             FROM inspections i
             WHERE NOT EXISTS (
                 SELECT 1
                 FROM inspections c
                 WHERE c.corrects_inspection_id = i.id
             )'
        );
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP VIEW IF EXISTS v_valid_inspections');
    }
};
