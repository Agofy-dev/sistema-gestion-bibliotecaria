<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Donation;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;

class DonationService
{
    /**
     * Registra una donación en estado RECIBIDA.
     *
     * @param array<string, mixed> $validated
     */
    public function register(array $validated, int $registeredByUserId): Donation
    {
        return DB::transaction(function () use ($validated, $registeredByUserId): Donation {
            $isMonetary = $validated['tipo_donacion'] === Donation::TYPE_MONETARIA;

            return Donation::create([
                'donante_id' => $validated['donante_id'],
                'registrado_por_id' => $registeredByUserId,
                'tipo_donacion' => $validated['tipo_donacion'],
                'recibida_en' => $validated['recibida_en'],
                'descripcion' => $validated['descripcion'],
                'observaciones' => $validated['observaciones'] ?? null,
                'monto' => $isMonetary ? $validated['monto'] : null,
                'moneda' => $isMonetary ? $validated['moneda'] : null,
                'estado' => Donation::STATUS_RECIBIDA,
            ]);
        });
    }

    /**
     * Decide una donación RECIBIDA. La decisión es única e irreversible.
     *
     * @param array<string, mixed> $validated
     */
    public function decide(Donation $donation, array $validated, Usuario $decider): Donation
    {
        if (! $decider->tienePermiso('decidir_donaciones')) {
            abort(403, 'No tiene permisos para decidir donaciones.');
        }

        return DB::transaction(function () use ($donation, $validated): Donation {
            /** @var Donation $locked */
            $locked = Donation::query()
                ->whereKey($donation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->canBeDecided()) {
                abort(422, 'La donación ya fue decidida y no admite una nueva decisión.');
            }

            $decision = $validated['decision'];

            if (! in_array($decision, [Donation::STATUS_ACEPTADA, Donation::STATUS_RECHAZADA], true)) {
                abort(422, 'La decisión seleccionada no es válida.');
            }

            $observaciones = $validated['observaciones_decision'] ?? null;

            if ($decision === Donation::STATUS_RECHAZADA && ($observaciones === null || trim($observaciones) === '')) {
                abort(422, 'El rechazo exige una justificación.');
            }

            $locked->update([
                'estado' => $decision,
                'decidido_por_id' => auth()->id() ?? $decider->id,
                'decidida_en' => now(),
                'observaciones_decision' => $observaciones,
            ]);

            return $locked;
        });
    }
}
