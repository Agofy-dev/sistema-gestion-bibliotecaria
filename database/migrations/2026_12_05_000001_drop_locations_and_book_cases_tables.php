<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F7-T1 · Retira el modelo de ubicación física.
 *
 * Desde F2-T4 `book_copies` ya no referencia `book_cases` (la columna
 * `book_case_id` se eliminó) y la aplicación dejó de usar ambas tablas. El
 * destino del ER no modela ubicación física de ejemplares.
 *
 * `down()` recrea ambas tablas con el esquema vigente antes del retiro, para
 * que el rollback sea posible.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('book_cases');
        Schema::dropIfExists('locations');
    }

    public function down(): void
    {
        if (! Schema::hasTable('locations')) {
            Schema::create('locations', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('code')->unique();
                $table->boolean('status')->default(true);
                $table->boolean('disable')->default(false);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('book_cases')) {
            Schema::create('book_cases', function (Blueprint $table): void {
                $table->id();

                $table
                    ->foreignId('location_id')
                    ->constrained(table: 'locations', column: 'id')
                    ->cascadeOnDelete()
                    ->cascadeOnUpdate();

                $table->string('name');
                $table->string('code');
                $table->string('type');
                $table->boolean('status')->default(true);
                $table->boolean('disable')->default(false);
                $table->timestamps();
                $table->softDeletes();

                $table->unique(['location_id', 'code']);
            });
        }
    }
};
