<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Horario de atención de la biblioteca (Frente 5).
 *
 * Lunes a viernes, de 08:00 a 16:00 en `America/Caracas`. Las horas de entrega
 * y devolución se validan contra este horario; ningún método muta el momento
 * recibido: siempre opera sobre una copia. La reserva de una lectura pausada
 * vence a las 16:00 del siguiente día hábil (Frente 5B).
 */
class HorarioBiblioteca
{
    public const ZONA_HORARIA = 'America/Caracas';

    public const HORA_APERTURA = 8;

    public const HORA_CIERRE = 16;

    /** @var array<int, string> */
    private const DIAS = [
        1 => 'lunes',
        2 => 'martes',
        3 => 'miércoles',
        4 => 'jueves',
        5 => 'viernes',
        6 => 'sábado',
        7 => 'domingo',
    ];

    /**
     * Indica si el momento cae dentro del horario de atención.
     */
    public function estaAbierto(Carbon $momento): bool
    {
        $local = $momento->copy()->setTimezone(self::ZONA_HORARIA);

        if ($local->dayOfWeekIso > 5) {
            return false;
        }

        return $local->hour >= self::HORA_APERTURA && $local->hour < self::HORA_CIERRE;
    }

    /**
     * Devuelve la próxima apertura a partir del momento indicado.
     *
     * Si la biblioteca está abierta, devuelve el mismo instante en
     * `America/Caracas`. Si está cerrada, avanza hasta el siguiente día hábil
     * a las 08:00 (un viernes por la tarde abre el lunes).
     */
    public function proximaApertura(Carbon $momento): Carbon
    {
        $local = $momento->copy()->setTimezone(self::ZONA_HORARIA);

        if ($this->estaAbierto($local)) {
            return $local;
        }

        $candidato = $local->copy()->setTime(self::HORA_APERTURA, 0);

        while ($candidato->lessThanOrEqualTo($local) || ! $this->estaAbierto($candidato)) {
            $candidato = $candidato->copy()->addDay()->setTime(self::HORA_APERTURA, 0);
        }

        return $candidato;
    }

    /**
     * Vencimiento de la reserva de una lectura pausada (Frente 5B).
     *
     * La reserva dura hasta las 16:00 del siguiente día hábil: pausar un
     * viernes, un sábado o un domingo reserva hasta el lunes a las 16:00. Si
     * el momento ya pasó el cierre, el siguiente día hábil también es el
     * destino (un lunes por la tarde reserva hasta el martes).
     */
    public function proximaReserva(Carbon $momento): Carbon
    {
        $local = $momento->copy()->setTimezone(self::ZONA_HORARIA);

        $candidato = $local->copy()->addDay()->setTime(self::HORA_CIERRE, 0);

        while ($candidato->dayOfWeekIso > 5) {
            $candidato = $candidato->copy()->addDay()->setTime(self::HORA_CIERRE, 0);
        }

        return $candidato;
    }

    /**
     * Mensaje de rechazo con el horario y la próxima apertura.
     */
    public function mensajeFueraDeHorario(Carbon $momento): string
    {
        $apertura = $this->proximaApertura($momento);

        return sprintf(
            'La biblioteca atiende de lunes a viernes de 08:00 a 16:00 (America/Caracas). Próxima apertura: %s %s.',
            self::DIAS[$apertura->dayOfWeekIso],
            $apertura->format('d/m/Y H:i')
        );
    }
}
