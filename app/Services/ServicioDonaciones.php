<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Donacion;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;

class ServicioDonaciones
{
    /**
     * Registra una donación en estado RECIBIDA.
     *
     * @param array<string, mixed> $validated
     */
    public function registrar(array $validated, int $registradoPorId): Donacion
    {
        return DB::transaction(function () use ($validated, $registradoPorId): Donacion {
            $esMonetaria = $validated['tipo_donacion'] === Donacion::TIPO_MONETARIA;

            return Donacion::create([
                'donante_id' => $validated['donante_id'],
                'registrado_por_id' => $registradoPorId,
                'tipo_donacion' => $validated['tipo_donacion'],
                'recibida_en' => $validated['recibida_en'],
                'descripcion' => $validated['descripcion'],
                'observaciones' => $validated['observaciones'] ?? null,
                'monto' => $esMonetaria ? $validated['monto'] : null,
                'moneda' => $esMonetaria ? $validated['moneda'] : null,
                'estado' => Donacion::ESTADO_RECIBIDA,
            ]);
        });
    }

    /**
     * Decide una donación RECIBIDA. La decisión es única e irreversible.
     *
     * @param array<string, mixed> $validated
     */
    public function decidir(Donacion $donacion, array $validated, Usuario $decide): Donacion
    {
        if (! $decide->tienePermiso('decidir_donaciones')) {
            abort(403, 'No tiene permisos para decidir donaciones.');
        }

        return DB::transaction(function () use ($donacion, $validated): Donacion {
            /** @var Donacion $bloqueada */
            $bloqueada = Donacion::query()
                ->whereKey($donacion->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $bloqueada->puedeSerDecidida()) {
                abort(422, 'La donación ya fue decidida y no admite una nueva decisión.');
            }

            $decision = $validated['decision'];

            if (! in_array($decision, [Donacion::ESTADO_ACEPTADA, Donacion::ESTADO_RECHAZADA], true)) {
                abort(422, 'La decisión seleccionada no es válida.');
            }

            $observaciones = $validated['observaciones_decision'] ?? null;

            if ($decision === Donacion::ESTADO_RECHAZADA && ($observaciones === null || trim($observaciones) === '')) {
                abort(422, 'El rechazo exige una justificación.');
            }

            $bloqueada->update([
                'estado' => $decision,
                'decidido_por_id' => auth()->id() ?? $decide->id,
                'decidida_en' => now(),
                'observaciones_decision' => $observaciones,
            ]);

            return $bloqueada;
        });
    }
}
