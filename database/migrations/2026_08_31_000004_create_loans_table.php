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
        Schema::create('loans', function (Blueprint $table) {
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
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
