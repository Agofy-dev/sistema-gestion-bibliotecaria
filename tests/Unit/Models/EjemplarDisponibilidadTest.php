<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Ejemplar;
use App\Models\Inspeccion;
use App\Models\Libro;
use App\Models\Lectura;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EjemplarDisponibilidadTest extends TestCase
{
    use RefreshDatabase;

    private function ejemplar(string $status): Ejemplar
    {
        return Ejemplar::factory()->create([
            'libro_id' => Libro::factory()->create()->id,
            'estado_operativo' => $status,
        ]);
    }

    public function test_scope_disponibles_devuelve_solo_ejemplares_activos(): void
    {
        $active = $this->ejemplar(Ejemplar::ESTADO_ACTIVO);
        $lost = $this->ejemplar(Ejemplar::ESTADO_PERDIDO);
        $retired = $this->ejemplar(Ejemplar::ESTADO_DE_BAJA);

        $ids = Ejemplar::disponibles()->pluck('id')->all();

        $this->assertContains($active->id, $ids);
        $this->assertNotContains($lost->id, $ids);
        $this->assertNotContains($retired->id, $ids);
        $this->assertCount(1, $ids);
    }

    public function test_ejemplares_perdidos_y_de_baja_nunca_estan_disponibles(): void
    {
        $lost = $this->ejemplar(Ejemplar::ESTADO_PERDIDO);
        $retired = $this->ejemplar(Ejemplar::ESTADO_DE_BAJA);

        $this->assertFalse($lost->esta_disponible);
        $this->assertFalse($retired->esta_disponible);
    }

    public function test_ejemplar_activo_esta_disponible_sin_inspecciones(): void
    {
        $active = $this->ejemplar(Ejemplar::ESTADO_ACTIVO);

        $this->assertTrue($active->esta_disponible);
        $this->assertNull($active->condicion_fisica);
        $this->assertFalse($active->tieneLecturaActiva());
    }

    public function test_disponibilidad_no_se_persiste_como_columna(): void
    {
        $columns = Schema::getColumnListing('ejemplares');

        $this->assertNotContains('esta_disponible', $columns);
        $this->assertNotContains('condicion_fisica', $columns);
        $this->assertNotContains('condition', $columns);
    }

    public function test_ejemplar_con_lectura_activa_no_esta_disponible(): void
    {
        $ejemplar = $this->ejemplar(Ejemplar::ESTADO_ACTIVO);
        Lectura::factory()->paraEjemplar($ejemplar)->create();

        $this->assertTrue($ejemplar->tieneLecturaActiva());
        $this->assertTrue($ejemplar->fresh()->tieneLecturaActiva());
        $this->assertFalse($ejemplar->fresh()->esta_disponible);
        $this->assertSame([], Ejemplar::disponibles()->pluck('id')->all());
    }

    public function test_lectura_finalizada_en_buenas_condiciones_mantiene_disponible_el_ejemplar(): void
    {
        $ejemplar = $this->ejemplar(Ejemplar::ESTADO_ACTIVO);
        $reading = Lectura::factory()->paraEjemplar($ejemplar)->finalizada()->create();
        Inspeccion::factory()->create(['lectura_id' => $reading->id]);

        $ejemplar->refresh();

        $this->assertSame(Inspeccion::RESULTADO_BUENAS_CONDICIONES, $ejemplar->condicion_fisica);
        $this->assertTrue($ejemplar->esta_disponible);
    }

    public function test_inspeccion_valida_con_danos_deja_no_disponible_el_ejemplar(): void
    {
        $ejemplar = $this->ejemplar(Ejemplar::ESTADO_ACTIVO);
        $reading = Lectura::factory()->paraEjemplar($ejemplar)->finalizada()->create();
        Inspeccion::factory()->conDanios()->create(['lectura_id' => $reading->id]);

        $ejemplar->refresh();

        $this->assertSame(Inspeccion::RESULTADO_CON_DANOS, $ejemplar->condicion_fisica);
        $this->assertFalse($ejemplar->esta_disponible);
        $this->assertSame([], Ejemplar::disponibles()->pluck('id')->all());
    }

    public function test_inspeccion_con_danos_corregida_deja_de_bloquear_la_disponibilidad(): void
    {
        $ejemplar = $this->ejemplar(Ejemplar::ESTADO_ACTIVO);
        $reading = Lectura::factory()->paraEjemplar($ejemplar)->finalizada()->create();
        $original = Inspeccion::factory()->conDanios()->create(['lectura_id' => $reading->id]);
        Inspeccion::factory()->corrigiendo($original)->create([
            'resultado' => Inspeccion::RESULTADO_BUENAS_CONDICIONES,
        ]);

        $ejemplar->refresh();

        $this->assertSame(Inspeccion::RESULTADO_BUENAS_CONDICIONES, $ejemplar->condicion_fisica);
        $this->assertTrue($ejemplar->esta_disponible);
    }

    public function test_solo_la_ultima_inspeccion_valida_decide_la_condicion(): void
    {
        $ejemplar = $this->ejemplar(Ejemplar::ESTADO_ACTIVO);
        $reading = Lectura::factory()->paraEjemplar($ejemplar)->finalizada()->create();

        Inspeccion::factory()->create([
            'lectura_id' => $reading->id,
            'inspeccionada_en' => now()->subDay(),
        ]);
        Inspeccion::factory()->conDanios()->create([
            'lectura_id' => $reading->id,
            'inspeccionada_en' => now(),
        ]);

        $ejemplar->refresh();

        $this->assertSame(Inspeccion::RESULTADO_CON_DANOS, $ejemplar->condicion_fisica);
        $this->assertFalse($ejemplar->esta_disponible);
    }
}
