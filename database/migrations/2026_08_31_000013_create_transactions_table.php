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
        Schema::create('transactions', function (Blueprint $table) {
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

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
