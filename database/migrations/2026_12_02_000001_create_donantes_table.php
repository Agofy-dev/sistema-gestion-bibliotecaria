<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Línea base de donaciones (F1-T3): donantes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donantes', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 200);
            $table->string('tipo_donante', 16);
            $table->string('telefono', 30)->nullable();
            $table->string('correo')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE donantes ADD CONSTRAINT donantes_tipo_donante_check CHECK (tipo_donante IN ('PERSONA_NATURAL', 'PERSONA_JURIDICA'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('donantes');
    }
};
