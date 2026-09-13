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
        Schema::create('book_cases', function (Blueprint $table) {
            $table->id();

            $table
                ->foreignId('location_id')
                ->constrained(table: 'locations', column: 'id')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();

            $table->string('name');
            $table->string('code');
            $table->string('type');
            $table->boolean('status')->default(true);
            $table->boolean('disable')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['location_id', 'code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('book_cases');
    }
};
