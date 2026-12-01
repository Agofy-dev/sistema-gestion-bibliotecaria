<?php

declare(strict_types=1);

namespace Tests\Feature\Schema;

use App\Models\Inspeccion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * F7-T5 · Vista `v_inspecciones_validas` (solo PostgreSQL).
 *
 * @group pgsql
 */
class InspeccionesValidasVistaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('v_inspecciones_validas solo existe en PostgreSQL.');
        }
    }

    public function test_the_view_hides_corrected_inspections(): void
    {
        $original = Inspeccion::factory()->create();
        $correction = Inspeccion::factory()->corrigiendo($original)->create();

        $validIds = DB::table('v_inspecciones_validas')->pluck('id')->all();

        $this->assertNotContains($original->id, $validIds);
        $this->assertContains($correction->id, $validIds);
        $this->assertSame(1, DB::table('v_inspecciones_validas')->count());
    }

    public function test_the_view_exposes_the_inspection_columns(): void
    {
        $inspection = Inspeccion::factory()->create();

        $row = DB::table('v_inspecciones_validas')->where('id', $inspection->id)->first();

        $this->assertNotNull($row);
        $this->assertSame($inspection->lectura_id, $row->lectura_id);
        $this->assertSame($inspection->resultado, $row->resultado);
    }
}
