<?php

declare(strict_types=1);

namespace App\Http\Controllers\Lectores;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use App\Services\Lectores\ServicioEstadoLector;
use Illuminate\View\View;

/**
 * CU-07 · Mi estado (cada Lector ve únicamente su propia cuenta).
 */
final class MiEstadoController extends Controller
{
    public function mostrar(ServicioEstadoLector $servicioEstado): View
    {
        /** @var Usuario $usuario */
        $usuario = auth()->user();

        return view('mi-estado.index', [
            'estado' => $servicioEstado->estadoDe($usuario),
        ]);
    }
}
