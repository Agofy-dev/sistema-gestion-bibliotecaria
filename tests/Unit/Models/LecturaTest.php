<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Ejemplar;
use App\Models\Inspeccion;
use App\Models\Lectura;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LecturaTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_scope_returns_only_readings_without_finalized_at(): void
    {
        $active = Lectura::factory()->create();
        $finalized = Lectura::factory()->finalizada()->create();

        $ids = Lectura::activas()->pluck('id')->all();

        $this->assertContains($active->id, $ids);
        $this->assertNotContains($finalized->id, $ids);
        $this->assertTrue($active->estaActiva());
        $this->assertFalse($finalized->estaActiva());
    }

    public function test_finalized_scope_returns_only_closed_readings(): void
    {
        Lectura::factory()->create();
        $finalized = Lectura::factory()->finalizada()->create();

        $ids = Lectura::finalizadas()->pluck('id')->all();

        $this->assertSame([$finalized->id], $ids);
    }

    public function test_reading_relations_are_exposed(): void
    {
        $reader = Usuario::factory()->create();
        $librarian = Usuario::factory()->create();
        $ejemplar = Ejemplar::factory()->create();

        $reading = Lectura::factory()
            ->paraLector($reader)
            ->paraEjemplar($ejemplar)
            ->create(['registrado_por_id' => $librarian->id]);

        $this->assertTrue($reading->lector->is($reader));
        $this->assertTrue($reading->registradoPor->is($librarian));
        $this->assertTrue($reading->ejemplar->is($ejemplar));
        $this->assertCount(0, $reading->inspecciones);
    }

    public function test_valid_inspection_ignores_corrected_ones(): void
    {
        $reading = Lectura::factory()->finalizada()->create();

        $original = Inspeccion::factory()->conDanios()->create(['lectura_id' => $reading->id]);
        $correction = Inspeccion::factory()
            ->corrigiendo($original)
            ->create(['resultado' => Inspeccion::RESULTADO_BUENAS_CONDICIONES]);

        $valid = $reading->inspeccionValida();

        $this->assertNotNull($valid);
        $this->assertTrue($valid->is($correction));
        $this->assertFalse($valid->is($original));
    }
}
