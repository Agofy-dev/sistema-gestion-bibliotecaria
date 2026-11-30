<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookCopyAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    private function copy(string $status): BookCopy
    {
        return BookCopy::factory()->create([
            'book_id' => Book::factory()->create()->id,
            'operational_status' => $status,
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
}
