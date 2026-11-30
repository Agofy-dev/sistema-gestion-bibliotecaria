<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Fine;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Gestión de sanciones legadas (`fines`).
 *
 * F4-T8 dividió `LoanService` para retirar la circulación de préstamos sin
 * romper las sanciones, que conservan sus FK a `transactions` hasta F5-T9.
 * La lógica se mantiene sin cambios funcionales.
 */
class FineService
{
    public function __construct(private UserService $users)
    {
    }

    /**
     * @param array<string, mixed> $validated
     */
    public function create(array $validated): Fine
    {
        if (($validated['tipo'] ?? null) === Fine::TYPE_TEMPORARY_SUSPENSION && empty($validated['suspension_hasta']) && ! empty($validated['dias_suspension'])) {
            $validated['suspension_hasta'] = now()->addDays((int) $validated['dias_suspension']);
        }

        return DB::transaction(function () use ($validated): Fine {
            $fine = Fine::create($validated);

            $user = $fine->user;

            if ($user !== null) {
                $this->users->syncSuspension($user, $fine);
            }

            return $fine;
        });
    }

    /**
     * @param array<string, mixed> $validated
     */
    public function update(Fine $fine, array $validated): void
    {
        DB::transaction(function () use ($fine, $validated): void {
            $oldUserId = $fine->user_id;

            $fine->update($validated);

            if (isset($validated['suspension_hasta']) || isset($validated['dias_suspension']) || isset($validated['tipo']) || isset($validated['status'])) {
                $user = $fine->user;

                if ($user !== null) {
                    $this->users->recalculateSuspension($user);
                }

                if ($oldUserId !== $fine->user_id) {
                    $oldUser = User::find($oldUserId);

                    if ($oldUser !== null) {
                        $this->users->recalculateSuspension($oldUser);
                    }
                }
            }
        });
    }

    public function delete(Fine $fine): void
    {
        $user = $fine->user;

        DB::transaction(function () use ($fine, $user): void {
            $fine->delete();

            if ($user !== null) {
                $this->users->recalculateSuspension($user);
            }
        });
    }

    public function pay(Fine $fine): void
    {
        if (in_array($fine->status, [Fine::STATUS_PAID, Fine::STATUS_WAIVED, Fine::STATUS_FULFILLED], true)) {
            abort(422, 'La sanción ya fue procesada.');
        }

        DB::transaction(function () use ($fine): void {
            $fine->update([
                'status' => Fine::STATUS_PAID,
                'fecha_pago' => now(),
                'pagada' => true,
            ]);

            $user = $fine->user;

            if ($user !== null) {
                $this->users->recalculateSuspension($user);
            }
        });
    }

    public function waive(Fine $fine): void
    {
        if (in_array($fine->status, [Fine::STATUS_PAID, Fine::STATUS_WAIVED, Fine::STATUS_FULFILLED], true)) {
            abort(422, 'La sanción ya fue procesada.');
        }

        DB::transaction(function () use ($fine): void {
            $fine->update(['status' => Fine::STATUS_WAIVED]);

            $user = $fine->user;

            if ($user !== null) {
                $this->users->recalculateSuspension($user);
            }
        });
    }
}
