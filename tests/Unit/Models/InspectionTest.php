<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Inspection;
use App\Models\Reading;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InspectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_result_domain_constants_and_labels(): void
    {
        $this->assertSame('BUENAS_CONDICIONES', Inspection::RESULT_BUENAS_CONDICIONES);
        $this->assertSame('CON_DAÑOS', Inspection::RESULT_CON_DANOS);
        $this->assertSame(
            [Inspection::RESULT_BUENAS_CONDICIONES, Inspection::RESULT_CON_DANOS],
            array_keys(Inspection::results())
        );

        $inspection = Inspection::factory()->withDamage()->create();

        $this->assertSame('Con daños', $inspection->resultLabel());
    }

    public function test_valid_scope_excludes_corrected_inspections(): void
    {
        $reading = Reading::factory()->finalized()->create();
        $original = Inspection::factory()->create(['lectura_id' => $reading->id]);
        $correction = Inspection::factory()->correcting($original)->create();

        $validIds = Inspection::valid()->pluck('id')->all();

        $this->assertNotContains($original->id, $validIds);
        $this->assertContains($correction->id, $validIds);
        $this->assertFalse($original->fresh()->isValid());
        $this->assertTrue($correction->fresh()->isValid());
    }

    public function test_originals_scope_excludes_corrections(): void
    {
        $reading = Reading::factory()->finalized()->create();
        $original = Inspection::factory()->create(['lectura_id' => $reading->id]);
        $correction = Inspection::factory()->correcting($original)->create();

        $originalIds = Inspection::originals()->pluck('id')->all();

        $this->assertContains($original->id, $originalIds);
        $this->assertNotContains($correction->id, $originalIds);
        $this->assertFalse($original->isCorrection());
        $this->assertTrue($correction->isCorrection());
    }

    public function test_inspection_relations_are_exposed(): void
    {
        $inspector = Usuario::factory()->create();
        $reading = Reading::factory()->finalized()->create();

        $original = Inspection::factory()->create([
            'lectura_id' => $reading->id,
            'inspeccionado_por_id' => $inspector->id,
        ]);
        $correction = Inspection::factory()->correcting($original)->create([
            'inspeccionado_por_id' => $inspector->id,
        ]);

        $this->assertTrue($original->reading->is($reading));
        $this->assertTrue($original->inspectedBy->is($inspector));
        $this->assertNull($original->corrects);
        $this->assertTrue($original->correction->is($correction));
        $this->assertTrue($correction->corrects->is($original));
        $this->assertNull($correction->correction);
    }
}
