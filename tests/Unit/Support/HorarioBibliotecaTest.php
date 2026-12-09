<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\HorarioBiblioteca;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

/**
 * Frente 5 · Horario de la biblioteca: lunes a viernes, 08:00–16:00.
 *
 * Fechas de referencia (2026): lun 07, vie 11, sáb 12, dom 13, lun 14.
 */
class HorarioBibliotecaTest extends TestCase
{
    private HorarioBiblioteca $horario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->horario = new HorarioBiblioteca;
    }

    private function momento(string $fechaHora): Carbon
    {
        return Carbon::parse($fechaHora, HorarioBiblioteca::ZONA_HORARIA);
    }

    public function test_monday_before_opening_is_closed(): void
    {
        $this->assertFalse($this->horario->estaAbierto($this->momento('2026-12-07 07:59:00')));
    }

    public function test_monday_at_opening_is_open(): void
    {
        $this->assertTrue($this->horario->estaAbierto($this->momento('2026-12-07 08:00:00')));
    }

    public function test_monday_before_closing_is_open(): void
    {
        $this->assertTrue($this->horario->estaAbierto($this->momento('2026-12-07 15:59:00')));
    }

    public function test_monday_at_closing_is_closed(): void
    {
        $this->assertFalse($this->horario->estaAbierto($this->momento('2026-12-07 16:00:00')));
    }

    public function test_saturday_and_sunday_are_closed(): void
    {
        $this->assertFalse($this->horario->estaAbierto($this->momento('2026-12-12 10:00:00')));
        $this->assertFalse($this->horario->estaAbierto($this->momento('2026-12-13 10:00:00')));
    }

    public function test_next_opening_from_friday_afternoon_is_monday_eight(): void
    {
        $apertura = $this->horario->proximaApertura($this->momento('2026-12-11 17:00:00'));

        $this->assertSame('2026-12-14 08:00', $apertura->format('Y-m-d H:i'));
        $this->assertSame(HorarioBiblioteca::ZONA_HORARIA, $apertura->timezoneName);
    }

    public function test_next_opening_from_the_weekend_is_monday_eight(): void
    {
        $apertura = $this->horario->proximaApertura($this->momento('2026-12-12 12:00:00'));

        $this->assertSame('2026-12-14 08:00', $apertura->format('Y-m-d H:i'));
    }

    public function test_next_opening_from_an_early_monday_is_the_same_monday(): void
    {
        $apertura = $this->horario->proximaApertura($this->momento('2026-12-07 07:59:00'));

        $this->assertSame('2026-12-07 08:00', $apertura->format('Y-m-d H:i'));
    }

    public function test_the_received_moment_is_not_mutated(): void
    {
        $momento = $this->momento('2026-12-11 17:00:00');
        $original = $momento->format('Y-m-d H:i:s e');

        $this->horario->estaAbierto($momento);
        $this->horario->proximaApertura($momento);
        $this->horario->proximaReserva($momento);
        $this->horario->mensajeFueraDeHorario($momento);

        $this->assertSame($original, $momento->format('Y-m-d H:i:s e'));
    }

    public function test_a_monday_pause_reserves_until_tuesday_at_four(): void
    {
        $reserva = $this->horario->proximaReserva($this->momento('2026-12-07 10:00:00'));

        $this->assertSame('2026-12-08 16:00', $reserva->format('Y-m-d H:i'));
        $this->assertSame(HorarioBiblioteca::ZONA_HORARIA, $reserva->timezoneName);
    }

    public function test_a_friday_pause_reserves_until_monday_at_four(): void
    {
        $reserva = $this->horario->proximaReserva($this->momento('2026-12-11 10:00:00'));

        $this->assertSame('2026-12-14 16:00', $reserva->format('Y-m-d H:i'));
    }

    public function test_a_weekend_pause_reserves_until_monday_at_four(): void
    {
        $this->assertSame(
            '2026-12-14 16:00',
            $this->horario->proximaReserva($this->momento('2026-12-12 10:00:00'))->format('Y-m-d H:i')
        );
        $this->assertSame(
            '2026-12-14 16:00',
            $this->horario->proximaReserva($this->momento('2026-12-13 10:00:00'))->format('Y-m-d H:i')
        );
    }

    public function test_a_pause_after_closing_reserves_the_next_business_day(): void
    {
        $this->assertSame(
            '2026-12-08 16:00',
            $this->horario->proximaReserva($this->momento('2026-12-07 17:00:00'))->format('Y-m-d H:i')
        );
        $this->assertSame(
            '2026-12-14 16:00',
            $this->horario->proximaReserva($this->momento('2026-12-11 17:00:00'))->format('Y-m-d H:i')
        );
    }

    public function test_the_out_of_schedule_message_states_the_schedule_and_next_opening(): void
    {
        $mensaje = $this->horario->mensajeFueraDeHorario($this->momento('2026-12-11 17:00:00'));

        $this->assertStringContainsString('lunes a viernes de 08:00 a 16:00', $mensaje);
        $this->assertStringContainsString('Próxima apertura: lunes 14/12/2026 08:00', $mensaje);
    }
}
