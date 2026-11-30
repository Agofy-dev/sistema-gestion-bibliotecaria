<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F3-T2 · Crea `donations` según el diccionario de datos.
 *
 * La donación no se edita ni se elimina: nace en `RECIBIDA` y el Director la
 * decide una sola vez (`ACEPTADA` o `RECHAZADA`). Por eso no lleva soft delete.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donations', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('donor_id')
                ->constrained(table: 'donors', column: 'id');

            $table->foreignId('registered_by_user_id')
                ->constrained(table: 'users', column: 'id');

            $table->string('donation_type', 14);
            $table->timestampTz('received_at');
            $table->text('description');
            $table->text('observations')->nullable();
            $table->decimal('amount', 14, 2)->nullable();
            $table->string('currency', 10)->nullable();
            $table->string('status', 10)->default('RECIBIDA');

            $table->foreignId('decided_by_user_id')
                ->nullable()
                ->constrained(table: 'users', column: 'id')
                ->nullOnDelete();

            $table->timestampTz('decided_at')->nullable();
            $table->text('decision_observations')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('donation_type');
            $table->index('received_at');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE donations ADD CONSTRAINT donations_type_check CHECK (donation_type IN ('BIBLIOGRAFICA', 'ARTICULOS', 'MONETARIA'))");
            DB::statement("ALTER TABLE donations ADD CONSTRAINT donations_status_check CHECK (status IN ('RECIBIDA', 'ACEPTADA', 'RECHAZADA'))");
            DB::statement("ALTER TABLE donations ADD CONSTRAINT donations_currency_check CHECK (currency IS NULL OR currency IN ('BOLIVARES', 'DOLARES', 'EUROS'))");
            DB::statement("ALTER TABLE donations ADD CONSTRAINT donations_amount_check CHECK ((donation_type = 'MONETARIA' AND amount IS NOT NULL AND amount > 0 AND currency IS NOT NULL) OR (donation_type <> 'MONETARIA' AND amount IS NULL AND currency IS NULL))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('donations');
    }
};
