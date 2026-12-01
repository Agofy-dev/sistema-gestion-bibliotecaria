<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\BookCopy;
use App\Models\Inspection;
use App\Models\Reading;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * F4-T3 · Vista `v_estado_ejemplar` (solo PostgreSQL).
 *
 * @group pgsql
 */
class BookCopyStatusViewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('v_estado_ejemplar solo existe en PostgreSQL; en SQLite se usa el equivalente Eloquent.');
        }
    }

    public function test_the_view_reports_an_untouched_active_copy_as_available(): void
    {
        $copy = BookCopy::factory()->create();

        $row = DB::table('v_estado_ejemplar')->where('ejemplar_id', $copy->id)->first();

        $this->assertNotNull($row);
        $this->assertNull($row->condicion_fisica);
        $this->assertFalse((bool) $row->tiene_lectura_activa);
        $this->assertTrue((bool) $row->esta_disponible);
    }

    public function test_the_view_follows_active_reading_and_valid_inspection(): void
    {
        $copy = BookCopy::factory()->create();
        $reading = Reading::factory()->forCopy($copy)->create();

        $row = DB::table('v_estado_ejemplar')->where('ejemplar_id', $copy->id)->first();
        $this->assertTrue((bool) $row->tiene_lectura_activa);
        $this->assertFalse((bool) $row->esta_disponible);

        $reading->update(['finalizada_en' => now()]);

        $inspection = Inspection::factory()->withDamage()->create(['lectura_id' => $reading->id]);

        $row = DB::table('v_estado_ejemplar')->where('ejemplar_id', $copy->id)->first();
        $this->assertFalse((bool) $row->tiene_lectura_activa);
        $this->assertSame(Inspection::RESULT_CON_DANOS, $row->condicion_fisica);
        $this->assertFalse((bool) $row->esta_disponible);

        Inspection::factory()->correcting($inspection)->create([
            'resultado' => Inspection::RESULT_BUENAS_CONDICIONES,
        ]);

        $row = DB::table('v_estado_ejemplar')->where('ejemplar_id', $copy->id)->first();
        $this->assertSame(Inspection::RESULT_BUENAS_CONDICIONES, $row->condicion_fisica);
        $this->assertTrue((bool) $row->esta_disponible);
    }

    public function test_the_eloquent_scope_matches_the_view(): void
    {
        $available = BookCopy::factory()->create();
        $busy = BookCopy::factory()->create();
        Reading::factory()->forCopy($busy)->create();

        $viewIds = DB::table('v_estado_ejemplar')
            ->where('esta_disponible', true)
            ->pluck('ejemplar_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $scopeIds = BookCopy::available()->pluck('id')->all();

        sort($viewIds);
        sort($scopeIds);

        $this->assertContains($available->id, $viewIds);
        $this->assertNotContains($busy->id, $viewIds);
        $this->assertSame($viewIds, $scopeIds);
    }
}
