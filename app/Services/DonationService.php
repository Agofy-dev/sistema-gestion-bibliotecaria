<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Donation;
use App\Models\User;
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
            $isMonetary = $validated['donation_type'] === Donation::TYPE_MONETARIA;

            return Donation::create([
                'donor_id' => $validated['donor_id'],
                'registered_by_user_id' => $registeredByUserId,
                'donation_type' => $validated['donation_type'],
                'received_at' => $validated['received_at'],
                'description' => $validated['description'],
                'observations' => $validated['observations'] ?? null,
                'amount' => $isMonetary ? $validated['amount'] : null,
                'currency' => $isMonetary ? $validated['currency'] : null,
                'status' => Donation::STATUS_RECIBIDA,
            ]);
        });
    }

    /**
     * Decide una donación RECIBIDA. La decisión es única e irreversible.
     *
     * @param array<string, mixed> $validated
     */
    public function decide(Donation $donation, array $validated, User $decider): Donation
    {
        if (! $decider->hasPermission('decide_donations')) {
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

            $observations = $validated['decision_observations'] ?? null;

            if ($decision === Donation::STATUS_RECHAZADA && ($observations === null || trim($observations) === '')) {
                abort(422, 'El rechazo exige una justificación.');
            }

            $locked->update([
                'status' => $decision,
                'decided_by_user_id' => auth()->id() ?? $decider->id,
                'decided_at' => now(),
                'decision_observations' => $observations,
            ]);

            return $locked;
        });
    }
}
