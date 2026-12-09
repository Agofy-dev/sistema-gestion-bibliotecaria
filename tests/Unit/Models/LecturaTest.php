<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Ejemplar;
use App\Models\Inspeccion;
use App\Models\Lectura;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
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

    public function test_estado_is_derived_from_the_pause_and_return_columns(): void
    {
        $activa = Lectura::factory()->create();
        $pausada = Lectura::factory()->pausada()->create();
        $pendiente = Lectura::factory()->conDevolucionPendiente()->create();
        $finalizada = Lectura::factory()->finalizada()->create();

        $this->assertSame(Lectura::ESTADO_ACTIVA, $activa->estado());
        $this->assertSame('Activa', $activa->etiquetaEstado());
        $this->assertFalse($activa->estaPausada());
        $this->assertFalse($activa->enDevolucionPendiente());

        $this->assertSame(Lectura::ESTADO_PAUSADA, $pausada->estado());
        $this->assertSame('Pausada', $pausada->etiquetaEstado());
        $this->assertTrue($pausada->estaPausada());

        $this->assertSame(Lectura::ESTADO_DEVOLUCION_PENDIENTE, $pendiente->estado());
        $this->assertSame('Devolución pendiente', $pendiente->etiquetaEstado());
        $this->assertTrue($pendiente->enDevolucionPendiente());

        $this->assertSame(Lectura::ESTADO_FINALIZADA, $finalizada->estado());
        $this->assertSame('Finalizada', $finalizada->etiquetaEstado());
    }

    public function test_finalization_prevails_over_the_pause_columns(): void
    {
        $lectura = Lectura::factory()->pausada()->create(['finalizada_en' => now()]);

        $this->assertSame(Lectura::ESTADO_FINALIZADA, $lectura->estado());
        $this->assertFalse($lectura->estaPausada());
    }

    public function test_pause_and_return_scopes_ignore_closed_readings(): void
    {
        Lectura::factory()->create();
        $pausada = Lectura::factory()->pausada()->create();
        $pendiente = Lectura::factory()->conDevolucionPendiente()->create();
        Lectura::factory()->pausada()->create(['finalizada_en' => now()]);

        $this->assertSame([$pausada->id], Lectura::pausadas()->pluck('id')->all());
        $this->assertSame([$pendiente->id], Lectura::conDevolucionPendiente()->pluck('id')->all());
    }

    public function test_reserva_vencida_compares_against_the_given_moment(): void
    {
        $vence = Carbon::parse('2026-12-08 16:00:00', 'America/Caracas');
        $lectura = Lectura::factory()->pausada()->create(['reserva_vence_en' => $vence]);

        $this->assertFalse($lectura->reservaVencida($vence->copy()->subMinute()));
        $this->assertTrue($lectura->reservaVencida($vence->copy()));
        $this->assertTrue($lectura->reservaVencida($vence->copy()->addHour()));
        $this->assertFalse(Lectura::factory()->create()->reservaVencida());
    }

    public function test_reservas_vencidas_scope_returns_only_expired_open_reserves(): void
    {
        $ahora = Carbon::parse('2026-12-08 16:00:00', 'America/Caracas');

        $vencida = Lectura::factory()->pausada()->create([
            'reserva_vence_en' => $ahora->copy()->subHour(),
        ]);
        Lectura::factory()->pausada()->create([
            'reserva_vence_en' => $ahora->copy()->addHour(),
        ]);
        Lectura::factory()->pausada()->create([
            'reserva_vence_en' => $ahora->copy()->subHour(),
            'finalizada_en' => now(),
        ]);

        $this->assertSame([$vencida->id], Lectura::reservasVencidas($ahora)->pluck('id')->all());
    }
}
