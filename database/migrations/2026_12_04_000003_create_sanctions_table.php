<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F5-T3 · Sanciones aplicadas y sus permisos restringidos (RF-20).
 *
 * Una incidencia produce como máximo una sanción: `incident_id` es UNIQUE. La
 * sanción conserva una fotografía de la regla aplicada (`*_snapshot`) y copia
 * en `sanction_permissions` los permisos que restringía la regla, de modo que
 * modificar o deshabilitar la regla no altera antecedentes.
 *
 * Reglas condicionales del diccionario §8:
 *  - `expires_at` solo puede existir en `SUSPENSION_TEMPORAL`;
 *  - una sanción cerrada (`LEVANTADA`/`CUMPLIDA`) exige `closed_at` y
 *    `closed_by_user_id`, salvo la suspensión temporal vencida, que el sistema
 *    marca `CUMPLIDA` sin cierre manual.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sanctions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('incident_id')
                ->unique()
                ->constrained(table: 'incidents', column: 'id')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('sanction_rule_id')
                ->constrained(table: 'sanction_rules', column: 'id')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('decided_by_user_id')
                ->constrained(table: 'users', column: 'id')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->timestampTz('applied_at');
            $table->string('status', 10)->default('VIGENTE');
            $table->timestampTz('expires_at')->nullable();
            $table->timestampTz('closed_at')->nullable();
            $table->foreignId('closed_by_user_id')
                ->nullable()
                ->constrained(table: 'users', column: 'id')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->string('conduct_snapshot', 255);
            $table->string('severity_snapshot', 5);
            $table->string('measure_snapshot', 25);
            $table->unsignedSmallInteger('duration_days_snapshot')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('expires_at');
        });

        Schema::create('sanction_permissions', function (Blueprint $table): void {
            $table->foreignId('sanction_id')
                ->constrained(table: 'sanctions', column: 'id')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('permission_id')
                ->constrained(table: 'permissions', column: 'id')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->primary(['sanction_id', 'permission_id']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                "ALTER TABLE sanctions ADD CONSTRAINT sanctions_status_check CHECK (status IN ('VIGENTE', 'LEVANTADA', 'CUMPLIDA'))"
            );
            DB::statement(
                "ALTER TABLE sanctions ADD CONSTRAINT sanctions_expires_check CHECK (measure_snapshot = 'SUSPENSION_TEMPORAL' OR expires_at IS NULL)"
            );
            DB::statement(
                "ALTER TABLE sanctions ADD CONSTRAINT sanctions_closure_check CHECK (
                    status = 'VIGENTE'
                    OR (measure_snapshot = 'SUSPENSION_TEMPORAL' AND closed_at IS NULL AND closed_by_user_id IS NULL)
                    OR (closed_at IS NOT NULL AND closed_by_user_id IS NOT NULL)
                )"
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sanction_permissions');
        Schema::dropIfExists('sanctions');
    }
};
