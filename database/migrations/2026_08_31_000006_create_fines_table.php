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
        Schema::create('fines', function (Blueprint $table) {
            $table->id();

            $table
                ->foreignId('loan_id')
                ->constrained(table: 'loans', column: 'id')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->decimal('monto', 10, 2);
            $table->string('motivo');
            $table->boolean('pagada')->default(false);
            $table->dateTime('fecha_pago')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fines');
    }
};
