<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F7-T5 · Retira `users.suspended_until`.
 *
 * La columna se agregó en 2026-09-14 para el módulo de multas y F1 la conservó
 * de forma transitoria hasta que F5 retirara ese módulo. Las suspensiones
 * vigentes viven ahora en `sanctions` + `v_active_restrictions`, y la columna
 * no está en el diccionario.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('suspended_until');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('suspended_until')->nullable();
        });
    }
};
