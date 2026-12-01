<?php

declare(strict_types=1);

namespace App\Http\Controllers\Circulation;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Http\Controllers\Controller;
use App\Http\Requests\Circulation\CorrectInspectionRequest;
use App\Models\Inspeccion;
use App\Models\Usuario;
use App\Services\InspectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class InspectionController extends Controller
{
    public function __construct(private InspectionService $inspections)
    {
    }

    public function correct(CorrectInspectionRequest $request, Inspeccion $inspection): RedirectResponse
    {
        /** @var Usuario $actor */
        $actor = $request->user();
        $data = $request->validated();

        try {
            $this->inspections->correct(
                $inspection,
                $actor,
                $data['resultado'],
                $data['observaciones'] ?? null
            );
        } catch (ExcepcionReglaNegocio $exception) {
            throw ValidationException::withMessages([
                $exception->campo => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('readings.show', $inspection->lectura_id)
            ->with('success', 'Corrección de inspección registrada.');
    }
}
