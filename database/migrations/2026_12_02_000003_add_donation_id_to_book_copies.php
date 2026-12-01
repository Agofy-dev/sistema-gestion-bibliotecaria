<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F3-T6 · Vincula cada ejemplar con la donación que lo originó.
 *
 * Backfill del legado:
 * - Cada `transactions.type = 'donacion'` con donante se convierte en una
 *   donación `BIBLIOGRAFICA` / `ACEPTADA`.
 * - Sus `transaction_details.book_copy_id` se enlazan al `donation_id`.
 * - Las transacciones sin donante no se pueden mapear (donation.donor_id es
 *   NOT NULL); sus ejemplares quedan sin vínculo y se documentan en el informe.
 * - El backfill es idempotente: si la donación histórica ya existe por
 *   donante + fecha + descripción, se reutiliza.
 *
 * `down()` elimina solo la columna y la FK. La tabla `donations` y los datos
 * originales de `transactions` se conservan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('book_copies', function (Blueprint $table): void {
            $table->foreignId('donation_id')
                ->nullable()
                ->after('book_id')
                ->constrained(table: 'donations', column: 'id')
                ->nullOnDelete();

            $table->index('donation_id');
        });

        $this->backfill();
    }

    public function down(): void
    {
        Schema::table('book_copies', function (Blueprint $table): void {
            $table->dropIndex(['donation_id']);
        });

        Schema::table('book_copies', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('donation_id');
        });
    }

    private function backfill(): void
    {
        $transactions = DB::table('transactions')
            ->where('type', 'donacion')
            ->whereNotNull('donor_id')
            ->orderBy('id')
            ->get();

        foreach ($transactions as $transaction) {
            $description = 'Donación histórica '.$transaction->code;

            $donationId = DB::table('donations')
                ->where('donor_id', $transaction->donor_id)
                ->where('received_at', $transaction->transaction_date)
                ->where('description', $description)
                ->value('id');

            if ($donationId === null) {
                $donationId = DB::table('donations')->insertGetId([
                    'donor_id' => $transaction->donor_id,
                    'registered_by_user_id' => $transaction->user_id,
                    'donation_type' => 'BIBLIOGRAFICA',
                    'received_at' => $transaction->transaction_date,
                    'description' => $description,
                    'observations' => null,
                    'amount' => null,
                    'currency' => null,
                    'status' => 'ACEPTADA',
                    'decided_by_user_id' => null,
                    'decided_at' => null,
                    'decision_observations' => null,
                    'created_at' => $transaction->created_at,
                    'updated_at' => $transaction->updated_at,
                ]);
            }

            $copyIds = DB::table('transaction_details')
                ->where('transaction_id', $transaction->id)
                ->pluck('book_copy_id');

            foreach ($copyIds as $copyId) {
                DB::table('book_copies')
                    ->where('id', $copyId)
                    ->whereNull('donation_id')
                    ->update(['donation_id' => $donationId]);
            }
        }
    }
};
