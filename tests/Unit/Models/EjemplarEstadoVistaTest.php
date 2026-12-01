<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Ejemplar;
use App\Models\Inspeccion;
use App\Models\Lectura;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * F4-T3 · Vista `v_estado_ejemplar` (solo PostgreSQL).
 *
 * @group pgsql
 */
class EjemplarEstadoVistaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('v_estado_ejemplar solo existe en PostgreSQL; en SQLite se usa el equivalente Eloquent.');
        }
    }

    public function test_la_vista_reporta_ejemplar_activo_intacto_como_disponible(): void
    {
        $ejemplar = Ejemplar::factory()->create();

        $row = DB::table('v_estado_ejemplar')->where('ejemplar_id', $ejemplar->id)->first();

        $this->assertNotNull($row);
        $this->assertNull($row->condicion_fisica);
        $this->assertFalse((bool) $row->tiene_lectura_activa);
        $this->assertTrue((bool) $row->esta_disponible);
    }

    public function test_la_vista_sigue_lectura_activa_e_inspeccion_valida(): void
    {
        $ejemplar = Ejemplar::factory()->create();
        $reading = Lectura::factory()->paraEjemplar($ejemplar)->create();

        $row = DB::table('v_estado_ejemplar')->where('ejemplar_id', $ejemplar->id)->first();
        $this->assertTrue((bool) $row->tiene_lectura_activa);
        $this->assertFalse((bool) $row->esta_disponible);

        $reading->update(['finalizada_en' => now()]);

        $inspection = Inspeccion::factory()->conDanios()->create(['lectura_id' => $reading->id]);

        $row = DB::table('v_estado_ejemplar')->where('ejemplar_id', $ejemplar->id)->first();
        $this->assertFalse((bool) $row->tiene_lectura_activa);
        $this->assertSame(Inspeccion::RESULTADO_CON_DANOS, $row->condicion_fisica);
        $this->assertFalse((bool) $row->esta_disponible);

        Inspeccion::factory()->corrigiendo($inspection)->create([
            'resultado' => Inspeccion::RESULTADO_BUENAS_CONDICIONES,
        ]);

        $row = DB::table('v_estado_ejemplar')->where('ejemplar_id', $ejemplar->id)->first();
        $this->assertSame(Inspeccion::RESULTADO_BUENAS_CONDICIONES, $row->condicion_fisica);
        $this->assertTrue((bool) $row->esta_disponible);
    }

    public function test_el_scope_eloquent_coincide_con_la_vista(): void
    {
        $available = Ejemplar::factory()->create();
        $busy = Ejemplar::factory()->create();
        Lectura::factory()->paraEjemplar($busy)->create();

        $viewIds = DB::table('v_estado_ejemplar')
            ->where('esta_disponible', true)
            ->pluck('ejemplar_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $scopeIds = Ejemplar::disponibles()->pluck('id')->all();

        sort($viewIds);
        sort($scopeIds);

        $this->assertContains($available->id, $viewIds);
        $this->assertNotContains($busy->id, $viewIds);
        $this->assertSame($viewIds, $scopeIds);
    }
}
