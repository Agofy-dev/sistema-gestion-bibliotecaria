<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Incidencia;
use App\Models\Permiso;
use App\Models\Sancion;
use App\Models\ReglaSancion;
use App\Models\Usuario;
use App\Services\ServicioSanciones;
use Database\Seeders\PermisoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * F5-T8 · Vista `v_restricciones_activas` (solo PostgreSQL).
 *
 * @group pgsql
 */
class RestriccionesActivasVistaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('v_restricciones_activas solo existe en PostgreSQL; en SQLite se usa Usuario::restriccionesActivas().');
        }

        $this->seed(PermisoSeeder::class);
    }

    public function test_la_vista_expone_solo_restricciones_de_sanciones_vigentes(): void
    {
        $reader = Usuario::factory()->create();
        $director = Usuario::factory()->create();
        $permission = Permiso::query()->where('codigo', 'leer_en_sala')->firstOrFail();
        $rule = ReglaSancion::factory()->restringiendo($permission)->create();
        $incident = Incidencia::factory()->pendiente()->create([
            'lector_id' => $reader->id,
        ]);

        $sanction = app(ServicioSanciones::class)->aplicar($incident, $rule, $director);

        $rows = DB::table('v_restricciones_activas')->where('lector_id', $reader->id)->get();

        $this->assertCount(1, $rows);
        $this->assertSame('leer_en_sala', $rows->first()->permiso_codigo);
        $this->assertSame($sanction->id, $rows->first()->sancion_id);

        // Al levantar la sanción desaparece de la vista.
        app(ServicioSanciones::class)->cerrar($sanction, $director, Sancion::ESTADO_LEVANTADA);

        $this->assertSame(
            0,
            DB::table('v_restricciones_activas')->where('lector_id', $reader->id)->count()
        );
    }

    public function test_la_vista_ignora_sanciones_vigentes_con_vence_en_pasado(): void
    {
        $reader = Usuario::factory()->create();
        $director = Usuario::factory()->create();
        $permission = Permiso::query()->where('codigo', 'leer_en_sala')->firstOrFail();
        // Suspensión temporal: el CHECK de sanciones solo admite `vence_en`
        // en esa medida.
        $rule = ReglaSancion::factory()->restringiendo($permission)->create([
            'tipo_medida' => ReglaSancion::MEDIDA_SUSPENSION_TEMPORAL,
            'dias_duracion' => 30,
        ]);
        $incident = Incidencia::factory()->pendiente()->create([
            'lector_id' => $reader->id,
        ]);

        $sanction = app(ServicioSanciones::class)->aplicar($incident, $rule, $director);

        // Vigente con vencimiento futuro: la vista la expone.
        $sanction->update(['vence_en' => now()->addDay()]);

        $this->assertSame(
            1,
            DB::table('v_restricciones_activas')->where('lector_id', $reader->id)->count()
        );

        // El comando diario aún no corrió: sigue VIGENTE, pero ya venció.
        $sanction->update(['vence_en' => now()->subMinute()]);

        $this->assertSame(Sancion::ESTADO_VIGENTE, $sanction->fresh()->estado);
        $this->assertSame(
            0,
            DB::table('v_restricciones_activas')->where('lector_id', $reader->id)->count()
        );
    }
}
