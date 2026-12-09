<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Frente 2A · Catálogo: la identificación física del ejemplar pasa de
 * `codigo_barras` a `cota`.
 *
 * La cota es obligatoria y única entre ejemplares activos: se reemplaza el
 * `unique` físico por un índice único parcial que ignora las filas con
 * `deleted_at`, de modo que una cota pueda reutilizarse tras una baja lógica.
 * El índice parcial es compatible con PostgreSQL y SQLite.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE ejemplares DROP CONSTRAINT IF EXISTS ejemplares_codigo_barras_unique');
        } else {
            DB::statement('DROP INDEX IF EXISTS ejemplares_codigo_barras_unique');
        }

        Schema::table('ejemplares', function (Blueprint $table): void {
            $table->renameColumn('codigo_barras', 'cota');
        });

        DB::statement('CREATE UNIQUE INDEX ejemplares_cota_unique ON ejemplares (cota) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS ejemplares_cota_unique');

        Schema::table('ejemplares', function (Blueprint $table): void {
            $table->renameColumn('cota', 'codigo_barras');
        });

        Schema::table('ejemplares', function (Blueprint $table): void {
            $table->unique('codigo_barras');
        });
    }
};
