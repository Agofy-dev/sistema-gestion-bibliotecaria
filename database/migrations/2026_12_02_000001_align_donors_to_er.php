<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F3-T1 · Alinea `donors` con el diccionario de datos.
 *
 * Conserva `deleted_at` (ADR-0001 D1) y sustituye los marcadores legados
 * `status`/`disable` por el tipo de donante del RF-14.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donors', function (Blueprint $table): void {
            // El default permite el backfill de filas existentes; en PostgreSQL
            // se retira después para exigir el valor explícito en altas nuevas.
            $table->string('donor_type', 16)->default('PERSONA_NATURAL')->after('id');
            $table->string('phone', 30)->nullable()->after('name');
            $table->string('email', 255)->nullable()->after('phone');
        });

        Schema::table('donors', function (Blueprint $table): void {
            $table->string('name', 200)->change();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE donors ALTER COLUMN donor_type DROP DEFAULT");
            DB::statement("ALTER TABLE donors ADD CONSTRAINT donors_donor_type_check CHECK (donor_type IN ('PERSONA_NATURAL', 'PERSONA_JURIDICA'))");
        }

        Schema::table('donors', function (Blueprint $table): void {
            $table->dropColumn(['status', 'disable']);
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE donors DROP CONSTRAINT IF EXISTS donors_donor_type_check');
        }

        Schema::table('donors', function (Blueprint $table): void {
            $table->boolean('status')->default(true);
            $table->boolean('disable')->default(false);
        });

        Schema::table('donors', function (Blueprint $table): void {
            $table->dropColumn(['donor_type', 'phone', 'email']);
        });

        Schema::table('donors', function (Blueprint $table): void {
            $table->string('name')->change();
        });
    }
};
