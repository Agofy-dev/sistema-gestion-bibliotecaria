<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Horario de atención
    |--------------------------------------------------------------------------
    |
    | Frente 5: las entregas y devoluciones solo se registran de lunes a
    | viernes, de 08:00 a 16:00 (America/Caracas). Las suites de pruebas y el
    | E2E desactivan la validación (BIBLIOTECA_VALIDAR_HORARIO=false) para no
    | depender de la hora real; los tests de la regla la activan y congelan el
    | reloj con Carbon::setTestNow().
    |
    */

    'validar_horario' => env('BIBLIOTECA_VALIDAR_HORARIO', true),

];
