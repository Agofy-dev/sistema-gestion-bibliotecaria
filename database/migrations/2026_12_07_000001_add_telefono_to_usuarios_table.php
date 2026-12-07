<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reintroduce el teléfono de contacto del usuario.
 *
 * ADR-0005 vuelve a incorporar `usuarios.telefono` como dato opcional para
 * registro y perfil. Se añade como columna nullable para no afectar a los
 * usuarios existentes ni al esquema de otras tablas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table): void {
            $table->string('telefono', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table): void {
            $table->dropColumn('telefono');
        });
    }
};
