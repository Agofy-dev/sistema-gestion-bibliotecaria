<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Usuario;
use App\Services\Lectores\ServicioResumenCuenta;
use Illuminate\View\View;

/**
 * Inicio · panel del usuario autenticado.
 *
 * La tarjeta «Su cuenta» se alimenta de `ServicioResumenCuenta`: estado de
 * sanción, contadores del rol y procesos por módulo, ya resueltos en consultas
 * agregadas.
 */
final class InicioController extends Controller
{
    public function mostrar(ServicioResumenCuenta $servicioResumen): View
    {
        /** @var Usuario $usuario */
        $usuario = auth()->user();

        return view('inicio', [
            'resumen' => $servicioResumen->resumenDe($usuario),
        ]);
    }
}
