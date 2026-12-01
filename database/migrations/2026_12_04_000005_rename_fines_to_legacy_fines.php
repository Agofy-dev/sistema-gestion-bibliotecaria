<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * F5-T9 · Archivo del módulo monetario `fines` (RF-20).
 *
 * El RF elimina las multas monetarias y las sustituye por incidencias, reglas y
 * sanciones. **No se mapean** las multas a sanciones: no tienen incidencia ni
 * regla asociada y su dominio (montos, pagos, condonaciones) no existe en el
 * modelo nuevo.
 *
 * La tabla se conserva renombrada como `legacy_fines` para no perder historia.
 * Sus FK hacia `transactions`/`loans` se resolverán al archivar esas tablas en
 * F7-T2.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('fines') || Schema::hasTable('legacy_fines')) {
            return;
        }

        Schema::rename('fines', 'legacy_fines');
    }

    public function down(): void
    {
        if (! Schema::hasTable('legacy_fines') || Schema::hasTable('fines')) {
            return;
        }

        Schema::rename('legacy_fines', 'fines');
    }
};
