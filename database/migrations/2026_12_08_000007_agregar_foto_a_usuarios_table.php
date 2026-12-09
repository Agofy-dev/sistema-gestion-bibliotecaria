<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Añade la foto de perfil del usuario.
 *
 * El archivo vive en el disco público (`storage/app/public/fotos`) y la
 * columna guarda su ruta relativa. Es nullable: quien no tenga foto conserva
 * las iniciales o el icono del rol en la interfaz.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table): void {
            $table->string('foto')->nullable()->after('telefono');
        });
    }

    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table): void {
            $table->dropColumn('foto');
        });
    }
};
