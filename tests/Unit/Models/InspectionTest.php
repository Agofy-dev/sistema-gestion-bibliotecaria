<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Inspeccion;
use App\Models\Lectura;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InspectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_result_domain_constants_and_labels(): void
    {
        $this->assertSame('BUENAS_CONDICIONES', Inspeccion::RESULTADO_BUENAS_CONDICIONES);
        $this->assertSame('CON_DAÑOS', Inspeccion::RESULTADO_CON_DANOS);
        $this->assertSame(
            [Inspeccion::RESULTADO_BUENAS_CONDICIONES, Inspeccion::RESULTADO_CON_DANOS],
            array_keys(Inspeccion::resultados())
        );

        $inspection = Inspeccion::factory()->conDanios()->create();

        $this->assertSame('Con daños', $inspection->etiquetaResultado());
    }

    public function test_valid_scope_excludes_corrected_inspections(): void
    {
        $reading = Lectura::factory()->finalizada()->create();
        $original = Inspeccion::factory()->create(['lectura_id' => $reading->id]);
        $correction = Inspeccion::factory()->corrigiendo($original)->create();

        $validIds = Inspeccion::validas()->pluck('id')->all();

        $this->assertNotContains($original->id, $validIds);
        $this->assertContains($correction->id, $validIds);
        $this->assertFalse($original->fresh()->esValida());
        $this->assertTrue($correction->fresh()->esValida());
    }

    public function test_originals_scope_excludes_corrections(): void
    {
        $reading = Lectura::factory()->finalizada()->create();
        $original = Inspeccion::factory()->create(['lectura_id' => $reading->id]);
        $correction = Inspeccion::factory()->corrigiendo($original)->create();

        $originalIds = Inspeccion::originales()->pluck('id')->all();

        $this->assertContains($original->id, $originalIds);
        $this->assertNotContains($correction->id, $originalIds);
        $this->assertFalse($original->esCorreccion());
        $this->assertTrue($correction->esCorreccion());
    }

    public function test_inspection_relations_are_exposed(): void
    {
        $inspector = Usuario::factory()->create();
        $reading = Lectura::factory()->finalizada()->create();

        $original = Inspeccion::factory()->create([
            'lectura_id' => $reading->id,
            'inspeccionado_por_id' => $inspector->id,
        ]);
        $correction = Inspeccion::factory()->corrigiendo($original)->create([
            'inspeccionado_por_id' => $inspector->id,
        ]);

        $this->assertTrue($original->lectura->is($reading));
        $this->assertTrue($original->inspeccionadoPor->is($inspector));
        $this->assertNull($original->corrige);
        $this->assertTrue($original->correcciones->is($correction));
        $this->assertTrue($correction->corrige->is($original));
        $this->assertNull($correction->correcciones);
    }
}
