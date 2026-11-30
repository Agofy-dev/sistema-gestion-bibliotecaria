<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Línea base de catálogo (F1-T2): autores.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('autores', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('autores');
    }
};
