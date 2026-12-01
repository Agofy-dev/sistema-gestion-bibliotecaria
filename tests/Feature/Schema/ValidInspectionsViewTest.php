<?php

declare(strict_types=1);

namespace Tests\Feature\Schema;

use App\Models\Inspection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * F7-T5 · Vista `v_valid_inspections` (solo PostgreSQL).
 *
 * @group pgsql
 */
class ValidInspectionsViewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('v_valid_inspections solo existe en PostgreSQL.');
        }
    }

    public function test_the_view_hides_corrected_inspections(): void
    {
        $original = Inspection::factory()->create();
        $correction = Inspection::factory()->correcting($original)->create();

        $validIds = DB::table('v_valid_inspections')->pluck('id')->all();

        $this->assertNotContains($original->id, $validIds);
        $this->assertContains($correction->id, $validIds);
        $this->assertSame(1, DB::table('v_valid_inspections')->count());
    }

    public function test_the_view_exposes_the_inspection_columns(): void
    {
        $inspection = Inspection::factory()->create();

        $row = DB::table('v_valid_inspections')->where('id', $inspection->id)->first();

        $this->assertNotNull($row);
        $this->assertSame($inspection->reading_id, $row->reading_id);
        $this->assertSame($inspection->result, $row->result);
    }
}
