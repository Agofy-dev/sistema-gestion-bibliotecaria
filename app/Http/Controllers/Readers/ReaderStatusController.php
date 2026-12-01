<?php

declare(strict_types=1);

namespace App\Http\Controllers\Readers;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use App\Services\Readers\ReaderStatusService;
use Illuminate\View\View;

/**
 * CU-07 · Estado de un lector visto por el personal (Bibliotecario/Director).
 *
 * No sustituye a `/my-status`: el Lector nunca llega aquí porque la ruta exige
 * `gestionar_lecturas`.
 */
final class ReaderStatusController extends Controller
{
    public function show(Usuario $user, ReaderStatusService $statusService): View
    {
        return view('readers.status', [
            'status' => $statusService->for($user),
        ]);
    }
}
