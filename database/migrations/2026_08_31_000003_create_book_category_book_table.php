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
        Schema::create('book_category_book', function (Blueprint $table) {
            $table->id();
            $table->timestamps();

            $table
                ->foreignId('book_category_id')
                ->constrained(table: 'book_categories', column: 'id')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table
                ->foreignId('book_id')
                ->constrained(table: 'books', column: 'id')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->unique(['book_category_id', 'book_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('book_category_book');
    }
};
