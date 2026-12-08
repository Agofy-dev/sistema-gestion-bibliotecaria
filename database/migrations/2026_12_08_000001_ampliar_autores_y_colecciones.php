<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Frente 2B · Catálogo: amplía autores y colecciones de libro con los campos
 * del diccionario. Todas las columnas son nullable para no romper los
 * registros existentes ni los seeders.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('autores', function (Blueprint $table): void {
            $table->string('apellido', 150)->nullable()->after('nombre');
            $table->date('fecha_nacimiento')->nullable()->after('apellido');
            $table->string('nacionalidad', 100)->nullable()->after('fecha_nacimiento');
            $table->index('apellido');
        });

        Schema::table('colecciones_libro', function (Blueprint $table): void {
            $table->string('tipo', 60)->nullable()->after('nombre');
            $table->string('editorial', 150)->nullable()->after('tipo');
            $table->unsignedSmallInteger('anio')->nullable()->after('editorial');
            $table->index('tipo');
        });
    }

    public function down(): void
    {
        Schema::table('autores', function (Blueprint $table): void {
            $table->dropIndex(['apellido']);
            $table->dropColumn(['apellido', 'fecha_nacimiento', 'nacionalidad']);
        });

        Schema::table('colecciones_libro', function (Blueprint $table): void {
            $table->dropIndex(['tipo']);
            $table->dropColumn(['tipo', 'editorial', 'anio']);
        });
    }
};
