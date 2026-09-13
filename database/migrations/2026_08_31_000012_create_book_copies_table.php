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
        Schema::create('book_copies', function (Blueprint $table) {
            $table->id();

            $table
                ->foreignId('book_id')
                ->constrained(table: 'books', column: 'id')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table
                ->foreignId('book_case_id')
                ->constrained(table: 'book_cases', column: 'id')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->string('cota');
            $table->string('barcode')->unique();
            $table->string('shelf_level');
            $table->string('condition');
            $table->boolean('status')->default(true);
            $table->boolean('disable')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('book_copies');
    }
};
