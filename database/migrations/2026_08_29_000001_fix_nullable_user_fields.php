<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Neutralizada: las columnas second_name/second_last_name ya nacen
        // nullable() en 2026_06_07_234816 y last_name se mantiene NOT NULL
        // por decisión de negocio. Se conserva el archivo como no-op para
        // mantener limpio el historial con migrate:fresh --seed.
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op: acompaña al up() neutralizado.
    }
};
