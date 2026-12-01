<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F5-T8 · Restricciones efectivas por sanciones vigentes (RF-20).
 *
 * Vista derivada: para cada Lector expone los permisos que le retiran sus
 * sanciones `VIGENTE`. La autorización de la aplicación usa el equivalente
 * Eloquent (`User::activeRestrictions()`); la vista permite auditar en SQL.
 *
 * Solo PostgreSQL; en SQLite la consulta Eloquent cubre la misma semántica.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(<<<'SQL'
            CREATE VIEW v_active_restrictions AS
            SELECT
                incidents.reader_user_id,
                sanctions.id AS sanction_id,
                sanction_permissions.permission_id,
                permissions.name AS permission_name
            FROM sanctions
            INNER JOIN incidents ON incidents.id = sanctions.incident_id
            INNER JOIN sanction_permissions ON sanction_permissions.sanction_id = sanctions.id
            INNER JOIN permissions ON permissions.id = sanction_permissions.permission_id
            WHERE sanctions.status = 'VIGENTE'
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP VIEW IF EXISTS v_active_restrictions');
    }
};
