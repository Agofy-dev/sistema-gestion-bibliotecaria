<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F5-T1 · Incidencias (RN-11).
 *
 * Una incidencia documenta un hecho protagonizado por un único Lector y la
 * registra exclusivamente el Director (RN-10). No genera sanción por sí misma:
 * empieza `PENDIENTE` y el Director decide después entre `SANCIONADA` y
 * `SIN_SANCION` (RN-11).
 *
 * La lectura y el ejemplar son opcionales. Cuando se informan ambos, la FK
 * compuesta `(reading_id, book_copy_id)` → `readings (id, book_copy_id)`
 * garantiza a nivel de base de datos que el ejemplar pertenece a la lectura
 * relacionada (RF-20).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incidents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reader_user_id')
                ->constrained(table: 'users', column: 'id')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreignId('registered_by_user_id')
                ->constrained(table: 'users', column: 'id')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->timestampTz('occurred_at');
            $table->text('description');
            $table->text('observations')->nullable();
            $table->unsignedBigInteger('reading_id')->nullable();
            $table->unsignedBigInteger('book_copy_id')->nullable();
            $table->string('status', 12)->default('PENDIENTE');
            $table->timestamps();

            $table->foreign('reading_id')
                ->references('id')
                ->on('readings')
                ->restrictOnDelete()
                ->restrictOnUpdate();
            $table->foreign('book_copy_id')
                ->references('id')
                ->on('book_copies')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            $table->foreign(
                ['reading_id', 'book_copy_id'],
                'incidents_reading_copy_foreign'
            )
                ->references(['id', 'book_copy_id'])
                ->on('readings')
                ->restrictOnDelete()
                ->restrictOnUpdate();

            $table->index(['reader_user_id', 'occurred_at']);
            $table->index('status');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                "ALTER TABLE incidents ADD CONSTRAINT incidents_status_check CHECK (status IN ('PENDIENTE', 'SANCIONADA', 'SIN_SANCION'))"
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('incidents');
    }
};
