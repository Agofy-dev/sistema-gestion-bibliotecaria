<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Frente 6 · Renglones de donación.
 *
 * Una donación agrupa uno o varios renglones: bibliográficos (título y autor),
 * artículos (nombre) o monetarios (importe y moneda). El encabezado de
 * `donaciones` conserva su contrato anterior (tipo, descripción, monto y
 * moneda) y toma el tipo del primer renglón; por eso no se altera su CHECK.
 *
 * Los CHECK de dominio solo se declaran en PostgreSQL (SQLite los valida en
 * `ServicioDonaciones` y en las pruebas). El backfill crea un renglón
 * equivalente por cada donación existente para no perder historia.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('renglones_donacion', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('donacion_id')
                ->constrained(table: 'donaciones', column: 'id')
                ->cascadeOnDelete();
            $table->string('tipo', 14);
            $table->text('descripcion');
            $table->string('autor', 150)->nullable();
            $table->unsignedSmallInteger('cantidad')->nullable();
            $table->decimal('monto', 14, 2)->nullable();
            $table->string('moneda', 10)->nullable();
            $table->timestamps();

            $table->index('donacion_id');
            $table->index('tipo');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE renglones_donacion ADD CONSTRAINT renglones_donacion_tipo_check CHECK (tipo IN ('BIBLIOGRAFICA', 'ARTICULOS', 'MONETARIA'))");
            DB::statement('ALTER TABLE renglones_donacion ADD CONSTRAINT renglones_donacion_cantidad_check CHECK (cantidad IS NULL OR (cantidad BETWEEN 1 AND 1000))');
            DB::statement("ALTER TABLE renglones_donacion ADD CONSTRAINT renglones_donacion_moneda_check CHECK (moneda IS NULL OR moneda IN ('BOLIVARES', 'DOLARES', 'EUROS'))");
            DB::statement("ALTER TABLE renglones_donacion ADD CONSTRAINT renglones_donacion_monto_check CHECK ((tipo = 'MONETARIA' AND monto IS NOT NULL AND monto > 0 AND moneda IS NOT NULL) OR (tipo <> 'MONETARIA' AND monto IS NULL AND moneda IS NULL))");
        }

        $this->rellenarRenglonesExistentes();
    }

    public function down(): void
    {
        Schema::dropIfExists('renglones_donacion');
    }

    /**
     * Crea un renglón equivalente por cada donación previa a la migración.
     */
    private function rellenarRenglonesExistentes(): void
    {
        DB::table('donaciones')
            ->select([
                'id', 'tipo_donacion', 'descripcion', 'monto', 'moneda',
                'created_at', 'updated_at',
            ])
            ->orderBy('id')
            ->chunkById(100, function ($donaciones): void {
                foreach ($donaciones as $donacion) {
                    $existe = DB::table('renglones_donacion')
                        ->where('donacion_id', $donacion->id)
                        ->exists();

                    if ($existe) {
                        continue;
                    }

                    $esMonetaria = $donacion->tipo_donacion === 'MONETARIA';

                    DB::table('renglones_donacion')->insert([
                        'donacion_id' => $donacion->id,
                        'tipo' => $donacion->tipo_donacion,
                        'descripcion' => $donacion->descripcion,
                        'autor' => null,
                        'cantidad' => $esMonetaria ? null : 1,
                        'monto' => $donacion->monto,
                        'moneda' => $donacion->moneda,
                        'created_at' => $donacion->created_at ?? now(),
                        'updated_at' => $donacion->updated_at ?? now(),
                    ]);
                }
            });
    }
};
