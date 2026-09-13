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
        Schema::create('reservations', function (Blueprint $table) {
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
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
