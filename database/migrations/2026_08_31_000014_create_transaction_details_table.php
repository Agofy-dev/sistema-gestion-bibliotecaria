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
        Schema::create('transaction_details', function (Blueprint $table) {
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

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transaction_details');
    }
};
