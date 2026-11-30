<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Inspection;
use App\Models\Reading;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookCopyAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    private function copy(string $status): BookCopy
    {
        return BookCopy::factory()->create([
            'libro_id' => Book::factory()->create()->id,
            'estado_operativo' => $status,
        ]);
    }

    public function test_available_scope_returns_only_active_copies(): void
    {
        $active = $this->copy(BookCopy::STATUS_ACTIVO);
        $lost = $this->copy(BookCopy::STATUS_PERDIDO);
        $retired = $this->copy(BookCopy::STATUS_DE_BAJA);

        $ids = BookCopy::available()->pluck('id')->all();

        $this->assertContains($active->id, $ids);
        $this->assertNotContains($lost->id, $ids);
        $this->assertNotContains($retired->id, $ids);
        $this->assertCount(1, $ids);
    }

    public function test_lost_and_retired_copies_are_never_available(): void
    {
        $lost = $this->copy(BookCopy::STATUS_PERDIDO);
        $retired = $this->copy(BookCopy::STATUS_DE_BAJA);

        $this->assertFalse($lost->is_available);
        $this->assertFalse($retired->is_available);
    }

    public function test_active_copy_is_available_without_inspections(): void
    {
        $active = $this->copy(BookCopy::STATUS_ACTIVO);

        $this->assertTrue($active->is_available);
        $this->assertNull($active->physical_condition);
        $this->assertFalse($active->hasActiveReading());
    }

    public function test_availability_is_not_persisted_as_a_column(): void
    {
        $columns = \Illuminate\Support\Facades\Schema::getColumnListing('book_copies');

        $this->assertNotContains('is_available', $columns);
        $this->assertNotContains('physical_condition', $columns);
        $this->assertNotContains('condition', $columns);
    }

    public function test_a_copy_with_an_active_reading_is_not_available(): void
    {
        $copy = $this->copy(BookCopy::STATUS_ACTIVO);
        Reading::factory()->forCopy($copy)->create();

        $this->assertTrue($copy->hasActiveReading());
        $this->assertTrue($copy->fresh()->hasActiveReading());
        $this->assertFalse($copy->fresh()->is_available);
        $this->assertSame([], BookCopy::available()->pluck('id')->all());
    }

    public function test_a_finalized_reading_with_good_conditions_keeps_the_copy_available(): void
    {
        $copy = $this->copy(BookCopy::STATUS_ACTIVO);
        $reading = Reading::factory()->forCopy($copy)->finalized()->create();
        Inspection::factory()->create(['lectura_id' => $reading->id]);

        $copy->refresh();

        $this->assertSame(Inspection::RESULT_BUENAS_CONDICIONES, $copy->physical_condition);
        $this->assertTrue($copy->is_available);
    }

    public function test_a_valid_damage_inspection_makes_the_copy_unavailable(): void
    {
        $copy = $this->copy(BookCopy::STATUS_ACTIVO);
        $reading = Reading::factory()->forCopy($copy)->finalized()->create();
        Inspection::factory()->withDamage()->create(['lectura_id' => $reading->id]);

        $copy->refresh();

        $this->assertSame(Inspection::RESULT_CON_DANOS, $copy->physical_condition);
        $this->assertFalse($copy->is_available);
        $this->assertSame([], BookCopy::available()->pluck('id')->all());
    }

    public function test_a_corrected_damage_inspection_stops_blocking_availability(): void
    {
        $copy = $this->copy(BookCopy::STATUS_ACTIVO);
        $reading = Reading::factory()->forCopy($copy)->finalized()->create();
        $original = Inspection::factory()->withDamage()->create(['lectura_id' => $reading->id]);
        Inspection::factory()->correcting($original)->create([
            'resultado' => Inspection::RESULT_BUENAS_CONDICIONES,
        ]);

        $copy->refresh();

        $this->assertSame(Inspection::RESULT_BUENAS_CONDICIONES, $copy->physical_condition);
        $this->assertTrue($copy->is_available);
    }

    public function test_only_the_latest_valid_inspection_decides_the_condition(): void
    {
        $copy = $this->copy(BookCopy::STATUS_ACTIVO);
        $reading = Reading::factory()->forCopy($copy)->finalized()->create();

        Inspection::factory()->create([
            'lectura_id' => $reading->id,
            'inspeccionada_en' => now()->subDay(),
        ]);
        Inspection::factory()->withDamage()->create([
            'lectura_id' => $reading->id,
            'inspeccionada_en' => now(),
        ]);

        $copy->refresh();

        $this->assertSame(Inspection::RESULT_CON_DANOS, $copy->physical_condition);
        $this->assertFalse($copy->is_available);
    }
}
