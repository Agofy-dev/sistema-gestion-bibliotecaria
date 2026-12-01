<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F4-T2 · Inspecciones físicas obligatorias (RN-04).
 *
 * Una lectura se finaliza creando su inspección; no existe finalización sin
 * inspección. Cada inspección original puede corregirse **una sola vez** y la
 * corrección debe pertenecer a la misma lectura.
 *
 * La FK compuesta `(corrects_inspection_id, reading_id)` →
 * `inspections(id, reading_id)` exige `UNIQUE (id, reading_id)` en el destino
 * (PostgreSQL lo requiere; SQLite lo admite en el mismo CREATE TABLE).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reading_id')
                ->constrained(table: 'readings', column: 'id')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('inspected_by_user_id')
                ->constrained(table: 'users', column: 'id')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->timestampTz('inspected_at');
            $table->string('result', 20);
            $table->text('observations')->nullable();
            $table->unsignedBigInteger('corrects_inspection_id')->nullable();
            $table->timestamps();

            $table->unique(['id', 'reading_id'], 'inspections_id_reading_unique');
            $table->unique('corrects_inspection_id', 'inspections_corrects_unique');

            $table->foreign(
                ['corrects_inspection_id', 'reading_id'],
                'inspections_corrects_reading_foreign'
            )
                ->references(['id', 'reading_id'])
                ->on('inspections')
                ->restrictOnDelete()
                ->restrictOnUpdate();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                "ALTER TABLE inspections ADD CONSTRAINT inspections_result_check CHECK (result IN ('BUENAS_CONDICIONES', 'CON_DAÑOS'))"
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inspections');
    }
};
