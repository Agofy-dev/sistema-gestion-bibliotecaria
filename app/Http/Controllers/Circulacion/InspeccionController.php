<?php

declare(strict_types=1);

namespace App\Http\Controllers\Circulacion;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Http\Controllers\Controller;
use App\Http\Requests\Circulacion\CorregirInspeccionRequest;
use App\Models\Inspeccion;
use App\Models\Usuario;
use App\Services\ServicioInspecciones;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class InspeccionController extends Controller
{
    public function __construct(private ServicioInspecciones $inspecciones)
    {
    }

    public function corregir(CorregirInspeccionRequest $request, Inspeccion $inspeccion): RedirectResponse
    {
        /** @var Usuario $actor */
        $actor = $request->user();
        $datos = $request->validated();

        try {
            $this->inspecciones->corregir(
                $inspeccion,
                $actor,
                $datos['resultado'],
                $datos['observaciones'] ?? null
            );
        } catch (ExcepcionReglaNegocio $exception) {
            throw ValidationException::withMessages([
                $exception->campo => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('lecturas.mostrar', $inspeccion->lectura_id)
            ->with('success', 'Corrección de inspección registrada.');
    }
}
