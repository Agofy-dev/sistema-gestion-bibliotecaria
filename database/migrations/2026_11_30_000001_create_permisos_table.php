<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Línea base de RBAC (F1-T1): catálogo de permisos y matriz rol→permiso.
 *
 * Los códigos (`permisos.codigo`) se mantienen temporalmente en inglés hasta
 * F3; la columna ya usa el nombre español del glosario.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permisos', function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 60)->unique();
            $table->string('descripcion', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('rol_permiso', function (Blueprint $table): void {
            $table->foreignId('rol_id')
                ->constrained(table: 'roles', column: 'id')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('permiso_id')
                ->constrained(table: 'permisos', column: 'id')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->primary(['rol_id', 'permiso_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rol_permiso');
        Schema::dropIfExists('permisos');
    }
};
