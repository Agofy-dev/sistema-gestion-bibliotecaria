<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Ejemplar;
use App\Models\Inspection;
use App\Models\Reading;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReadingTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_scope_returns_only_readings_without_finalized_at(): void
    {
        $active = Reading::factory()->create();
        $finalized = Reading::factory()->finalized()->create();

        $ids = Reading::active()->pluck('id')->all();

        $this->assertContains($active->id, $ids);
        $this->assertNotContains($finalized->id, $ids);
        $this->assertTrue($active->isActive());
        $this->assertFalse($finalized->isActive());
    }

    public function test_finalized_scope_returns_only_closed_readings(): void
    {
        Reading::factory()->create();
        $finalized = Reading::factory()->finalized()->create();

        $ids = Reading::finalized()->pluck('id')->all();

        $this->assertSame([$finalized->id], $ids);
    }

    public function test_reading_relations_are_exposed(): void
    {
        $reader = Usuario::factory()->create();
        $librarian = Usuario::factory()->create();
        $ejemplar = Ejemplar::factory()->create();

        $reading = Reading::factory()
            ->forReader($reader)
            ->forCopy($ejemplar)
            ->create(['registrado_por_id' => $librarian->id]);

        $this->assertTrue($reading->reader->is($reader));
        $this->assertTrue($reading->registeredBy->is($librarian));
        $this->assertTrue($reading->ejemplar->is($ejemplar));
        $this->assertCount(0, $reading->inspections);
    }

    public function test_valid_inspection_ignores_corrected_ones(): void
    {
        $reading = Reading::factory()->finalized()->create();

        $original = Inspection::factory()->withDamage()->create(['lectura_id' => $reading->id]);
        $correction = Inspection::factory()
            ->correcting($original)
            ->create(['resultado' => Inspection::RESULT_BUENAS_CONDICIONES]);

        $valid = $reading->validInspection();

        $this->assertNotNull($valid);
        $this->assertTrue($valid->is($correction));
        $this->assertFalse($valid->is($original));
    }
}
