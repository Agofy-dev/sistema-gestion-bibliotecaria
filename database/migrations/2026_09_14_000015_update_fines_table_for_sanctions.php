<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('fines', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained(table: 'users', column: 'id')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('transaction_id')->nullable()->constrained(table: 'transactions', column: 'id')->nullOnDelete()->cascadeOnUpdate();
            $table->foreignId('transaction_detail_id')->nullable()->constrained(table: 'transaction_details', column: 'id')->nullOnDelete()->cascadeOnUpdate();
            $table->foreignId('book_copy_id')->nullable()->constrained(table: 'book_copies', column: 'id')->nullOnDelete()->cascadeOnUpdate();
            $table->string('tipo');
            $table->string('status')->default('PENDIENTE');
            $table->integer('dias_suspension')->nullable();
            $table->timestamp('suspension_hasta')->nullable();
            $table->foreignId('created_by')->nullable()->constrained(table: 'users', column: 'id')->nullOnDelete()->cascadeOnUpdate();
        });

        Schema::table('fines', function (Blueprint $table) {
            $table->decimal('monto', 10, 2)->nullable()->change();
            $table->foreignId('loan_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fines', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn(['suspension_hasta', 'dias_suspension', 'status', 'tipo', 'book_copy_id', 'transaction_detail_id', 'transaction_id', 'user_id']);
        });

        Schema::table('fines', function (Blueprint $table) {
            $table->decimal('monto', 10, 2)->nullable(false)->change();
            $table->foreignId('loan_id')->nullable(false)->change();
        });
    }
};
