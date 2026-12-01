<?php

declare(strict_types=1);

namespace App\Http\Controllers\Lectores;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use App\Services\Lectores\ServicioEstadoLector;
use Illuminate\View\View;

/**
 * CU-07 · Estado de un lector visto por el personal (Bibliotecario/Director).
 *
 * No sustituye a `/mi-estado`: el Lector nunca llega aquí porque la ruta exige
 * `gestionar_lecturas`.
 */
final class EstadoLectorController extends Controller
{
    public function mostrar(Usuario $usuario, ServicioEstadoLector $servicioEstado): View
    {
        return view('lectores.estado', [
            'estado' => $servicioEstado->estadoDe($usuario),
        ]);
    }
}
