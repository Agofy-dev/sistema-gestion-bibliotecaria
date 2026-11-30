<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F2-T4 · Alinea `book_copies` con el ER lógico.
 *
 * Agrega `is_restricted` y `operational_status`, hace backfill del estado
 * operativo y retira ubicación/estante/condición/estado legado.
 *
 * Criterio de backfill (documentado):
 * - `disable = true` (marcador legado de pérdida/baja) → `PERDIDO`.
 * - `condition` con valor de pérdida (`perdido`, `extraviado`) → `PERDIDO`,
 *   aunque `disable` sea falso.
 * - Cualquier otro caso → `ACTIVO`.
 *
 * Se conservan `barcode` (extensión D2) y `deleted_at` (D1). `donation_id`
 * se agrega en F3-T6.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('book_copies', function (Blueprint $table): void {
            $table->boolean('is_restricted')->default(false)->after('book_id');
            $table->string('operational_status', 10)->default('ACTIVO')->after('is_restricted');
        });

        DB::table('book_copies')->where('disable', true)->update(['operational_status' => 'PERDIDO']);

        DB::table('book_copies')
            ->whereRaw("LOWER(condition) IN ('perdido', 'extraviado')")
            ->update(['operational_status' => 'PERDIDO']);

        Schema::table('book_copies', function (Blueprint $table): void {
            $table->dropIndex('copies_book_status_idx');
            $table->dropIndex('copies_cota_idx');
            $table->dropIndex('copies_case_idx');
            $table->dropIndex('copies_status_disable_idx');
        });

        Schema::table('book_copies', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('book_case_id');
        });

        Schema::table('book_copies', function (Blueprint $table): void {
            $table->dropColumn(['cota', 'shelf_level', 'condition', 'status', 'disable']);
        });

        Schema::table('book_copies', function (Blueprint $table): void {
            $table->index('book_id', 'copies_book_id_idx');
        });
    }

    public function down(): void
    {
        Schema::table('book_copies', function (Blueprint $table): void {
            $table->dropIndex('copies_book_id_idx');
        });

        Schema::table('book_copies', function (Blueprint $table): void {
            $table->foreignId('book_case_id')
                ->nullable()
                ->constrained(table: 'book_cases', column: 'id')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->string('cota')->nullable();
            $table->string('shelf_level')->nullable();
            $table->string('condition')->nullable();
            $table->boolean('status')->default(true);
            $table->boolean('disable')->default(false);
        });

        DB::table('book_copies')->update([
            'condition' => 'bueno',
            'status' => true,
            'disable' => false,
        ]);

        DB::table('book_copies')->where('operational_status', 'PERDIDO')->update([
            'condition' => 'perdido',
            'status' => false,
            'disable' => true,
        ]);

        DB::table('book_copies')->where('operational_status', 'DE_BAJA')->update([
            'condition' => 'deteriorado',
            'status' => false,
            'disable' => true,
        ]);

        Schema::table('book_copies', function (Blueprint $table): void {
            $table->dropColumn(['is_restricted', 'operational_status']);
        });

        Schema::table('book_copies', function (Blueprint $table): void {
            $table->index(['book_id', 'status'], 'copies_book_status_idx');
            $table->index('cota', 'copies_cota_idx');
            $table->index('book_case_id', 'copies_case_idx');
            $table->index(['status', 'disable'], 'copies_status_disable_idx');
        });
    }
};
