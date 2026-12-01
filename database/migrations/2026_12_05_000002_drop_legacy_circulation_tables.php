<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F7-T2 · Retira las tablas del modelo de préstamo circulante.
 *
 * Sólo `fines` se había renombrado a `legacy_fines` en F5-T9; el resto de
 * tablas conservó su nombre original hasta este cierre. La migración elimina
 * ambos nombres por robustez.
 *
 * D4 (ADR-0001): los datos de desarrollo son descartables, por lo que no se
 * exportan. `down()` recrea las tablas vacías con su esquema, pero no recupera
 * filas.
 */
return new class extends Migration
{
    public function up(): void
    {
        // La tabla de multas referencia a transactions/loans: se elimina primero.
        Schema::dropIfExists('legacy_fines');
        Schema::dropIfExists('fines');

        // Detalles antes que transacciones (FK transaction_id).
        Schema::dropIfExists('legacy_transaction_details');
        Schema::dropIfExists('transaction_details');

        Schema::dropIfExists('legacy_transactions');
        Schema::dropIfExists('transactions');

        Schema::dropIfExists('legacy_loans');
        Schema::dropIfExists('loans');

        Schema::dropIfExists('legacy_reservations');
        Schema::dropIfExists('reservations');
    }

    public function down(): void
    {
        $this->createReservations();
        $this->createLoans();
        $this->createTransactions();
        $this->createTransactionDetails();
        $this->createLegacyFines();
    }

    private function createReservations(): void
    {
        if (Schema::hasTable('reservations')) {
            return;
        }

        Schema::create('reservations', function (Blueprint $table): void {
            $table->id();

            $table
                ->foreignId('user_id')
                ->constrained(table: 'users', column: 'id')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table
                ->foreignId('book_id')
                ->constrained(table: 'books', column: 'id')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->dateTime('fecha_reserva');
            $table->string('estado')->default('pendiente');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'estado'], 'resvs_user_estado_idx');
            $table->index('book_id', 'resvs_book_idx');
        });
    }

    private function createLoans(): void
    {
        if (Schema::hasTable('loans')) {
            return;
        }

        Schema::create('loans', function (Blueprint $table): void {
            $table->id();

            $table
                ->foreignId('user_id')
                ->constrained(table: 'users', column: 'id')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table
                ->foreignId('book_id')
                ->constrained(table: 'books', column: 'id')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->dateTime('fecha_prestamo');
            $table->dateTime('fecha_devolucion');
            $table->dateTime('fecha_retorno')->nullable();
            $table->string('estado')->default('activo');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'estado'], 'loans_user_estado_idx');
            $table->index('book_id', 'loans_book_idx');
        });
    }

    private function createTransactions(): void
    {
        if (Schema::hasTable('transactions')) {
            return;
        }

        Schema::create('transactions', function (Blueprint $table): void {
            $table->id();

            $table
                ->foreignId('user_id')
                ->constrained(table: 'users', column: 'id')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table
                ->foreignId('donor_id')
                ->nullable()
                ->constrained(table: 'donors', column: 'id')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->string('type');
            $table->string('code')->unique();
            $table->string('status');
            $table->string('reading_desk')->nullable();
            $table->dateTime('transaction_date');
            $table->dateTime('due_date')->nullable();
            $table->dateTime('return_date')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    private function createTransactionDetails(): void
    {
        if (Schema::hasTable('transaction_details')) {
            return;
        }

        Schema::create('transaction_details', function (Blueprint $table): void {
            $table->id();

            $table
                ->foreignId('transaction_id')
                ->constrained(table: 'transactions', column: 'id')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table
                ->foreignId('book_copy_id')
                ->constrained(table: 'book_copies', column: 'id')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->string('status');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    private function createLegacyFines(): void
    {
        if (Schema::hasTable('legacy_fines')) {
            return;
        }

        Schema::create('legacy_fines', function (Blueprint $table): void {
            $table->id();

            $table
                ->foreignId('loan_id')
                ->nullable()
                ->constrained(table: 'loans', column: 'id')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->decimal('monto', 10, 2)->nullable();
            $table->string('motivo');
            $table->boolean('pagada')->default(false);
            $table->dateTime('fecha_pago')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table
                ->foreignId('user_id')
                ->constrained(table: 'users', column: 'id')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table
                ->foreignId('transaction_id')
                ->nullable()
                ->constrained(table: 'transactions', column: 'id')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table
                ->foreignId('transaction_detail_id')
                ->nullable()
                ->constrained(table: 'transaction_details', column: 'id')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table
                ->foreignId('book_copy_id')
                ->nullable()
                ->constrained(table: 'book_copies', column: 'id')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->string('tipo');
            $table->string('status')->default('PENDIENTE');
            $table->integer('dias_suspension')->nullable();
            $table->timestamp('suspension_hasta')->nullable();

            $table
                ->foreignId('created_by')
                ->nullable()
                ->constrained(table: 'users', column: 'id')
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->index(['user_id', 'status', 'tipo'], 'fines_user_status_tipo_idx');
            $table->index(['status', 'tipo'], 'fines_status_tipo_idx');
            $table->index('suspension_hasta', 'fines_susp_hasta_idx');
            $table->index('transaction_id', 'fines_trx_id_idx');
            $table->index('book_copy_id', 'fines_copy_id_idx');
            $table->index('created_by', 'fines_created_by_idx');
            $table->index('loan_id', 'fines_loan_id_idx');
        });
    }
};
