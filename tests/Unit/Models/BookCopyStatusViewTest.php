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
 * F4-T3 · Vista `v_book_copy_status` (solo PostgreSQL).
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
            $this->markTestSkipped('v_book_copy_status solo existe en PostgreSQL; en SQLite se usa el equivalente Eloquent.');
        }
    }

    public function test_the_view_reports_an_untouched_active_copy_as_available(): void
    {
        $copy = BookCopy::factory()->create();

        $row = DB::table('v_book_copy_status')->where('book_copy_id', $copy->id)->first();

        $this->assertNotNull($row);
        $this->assertNull($row->physical_condition);
        $this->assertFalse((bool) $row->has_active_reading);
        $this->assertTrue((bool) $row->is_available);
    }

    public function test_the_view_follows_active_reading_and_valid_inspection(): void
    {
        $copy = BookCopy::factory()->create();
        $reading = Reading::factory()->forCopy($copy)->create();

        $row = DB::table('v_book_copy_status')->where('book_copy_id', $copy->id)->first();
        $this->assertTrue((bool) $row->has_active_reading);
        $this->assertFalse((bool) $row->is_available);

        $reading->update(['finalized_at' => now()]);

        $inspection = Inspection::factory()->withDamage()->create(['reading_id' => $reading->id]);

        $row = DB::table('v_book_copy_status')->where('book_copy_id', $copy->id)->first();
        $this->assertFalse((bool) $row->has_active_reading);
        $this->assertSame(Inspection::RESULT_CON_DANOS, $row->physical_condition);
        $this->assertFalse((bool) $row->is_available);

        Inspection::factory()->correcting($inspection)->create([
            'result' => Inspection::RESULT_BUENAS_CONDICIONES,
        ]);

        $row = DB::table('v_book_copy_status')->where('book_copy_id', $copy->id)->first();
        $this->assertSame(Inspection::RESULT_BUENAS_CONDICIONES, $row->physical_condition);
        $this->assertTrue((bool) $row->is_available);
    }

    public function test_the_eloquent_scope_matches_the_view(): void
    {
        $available = BookCopy::factory()->create();
        $busy = BookCopy::factory()->create();
        Reading::factory()->forCopy($busy)->create();

        $viewIds = DB::table('v_book_copy_status')
            ->where('is_available', true)
            ->pluck('book_copy_id')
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
