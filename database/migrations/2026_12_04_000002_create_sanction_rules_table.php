<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F5-T2 · Reglas de sanción y sus permisos restringidos (RF-21).
 *
 * Cada regla fija una conducta, una gravedad (BAJO/MEDIO/ALTO) y una única
 * medida. La duración en días solo existe para SUSPENSION_TEMPORAL y es
 * obligatoria en ese caso (diccionario §8.2).
 *
 * `sanction_rule_permissions` es la matriz explícita de permisos que la regla
 * restringe. Solo admite permisos de nivel Lector; esta regla no se deduce de
 * la gravedad (RF-21) y se valida en la aplicación (`LectorPermissionRule`).
 * La pivote cae en cascada al borrar la regla o el permiso.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sanction_rules', function (Blueprint $table): void {
            $table->id();
            $table->string('conduct', 255);
            $table->string('severity', 5);
            $table->string('measure_type', 25);
            $table->unsignedSmallInteger('duration_days')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('severity');
            $table->index('measure_type');
            $table->index('is_active');
        });

        Schema::create('sanction_rule_permissions', function (Blueprint $table): void {
            $table->foreignId('sanction_rule_id')
                ->constrained(table: 'sanction_rules', column: 'id')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('permission_id')
                ->constrained(table: 'permissions', column: 'id')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->primary(['sanction_rule_id', 'permission_id']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                "ALTER TABLE sanction_rules ADD CONSTRAINT sanction_rules_severity_check CHECK (severity IN ('BAJO', 'MEDIO', 'ALTO'))"
            );
            DB::statement(
                "ALTER TABLE sanction_rules ADD CONSTRAINT sanction_rules_measure_type_check CHECK (measure_type IN ('AMONESTACION', 'SUSPENSION_TEMPORAL', 'REPOSICION_EJEMPLAR', 'BLOQUEO_DEFINITIVO'))"
            );
            DB::statement(
                "ALTER TABLE sanction_rules ADD CONSTRAINT sanction_rules_duration_check CHECK (
                    (measure_type = 'SUSPENSION_TEMPORAL' AND duration_days IS NOT NULL AND duration_days > 0)
                    OR (measure_type <> 'SUSPENSION_TEMPORAL' AND duration_days IS NULL)
                )"
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sanction_rule_permissions');
        Schema::dropIfExists('sanction_rules');
    }
};
