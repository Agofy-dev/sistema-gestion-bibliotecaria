<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Frente 5 · Hasta tres lecturas activas simultáneas por lector.
 *
 * El índice parcial `lecturas_lector_activa` deja de ser único: el límite de
 * tres se valida en `ServicioLecturas` con bloqueo de la fila del lector. El
 * índice conserva su nombre histórico y sigue sirviendo al conteo de lecturas
 * activas. El índice `lecturas_ejemplar_activo` permanece único porque un
 * ejemplar solo puede estar en una lectura activa (RN-02).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('DROP INDEX IF EXISTS lecturas_lector_activa');
        DB::statement(
            'CREATE INDEX lecturas_lector_activa ON lecturas (lector_id) WHERE finalizada_en IS NULL'
        );
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS lecturas_lector_activa');
        DB::statement(
            'CREATE UNIQUE INDEX lecturas_lector_activa ON lecturas (lector_id) WHERE finalizada_en IS NULL'
        );
    }
};
