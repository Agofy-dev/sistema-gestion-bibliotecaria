<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BookCopy;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class LoanService
{
    public function __construct(private UserService $users)
    {
    }

    public function generateCode(): string
    {
        $prefix = 'TRX-'.now()->format('Ymd').'-';

        $sequence = Transaction::where('code', 'like', $prefix.'%')->count() + 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function filteredQuery(array $filters): Builder
    {
        return Transaction::query()
            ->with(['user'])
            ->search($filters['search'] ?? null)
            ->byType($filters['type'] ?? null)
            ->byStatus($filters['status'] ?? null)
            ->dateRange($filters['date_from'] ?? null, $filters['date_to'] ?? null);
    }

    /**
     * @return array<string, int>
     */
    public function dashboardMetrics(): array
    {
        $row = Transaction::selectRaw("
            SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS active_count,
            SUM(CASE WHEN status = ? AND due_date IS NOT NULL AND due_date < ? THEN 1 ELSE 0 END) AS overdue_count,
            SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS completed_count
        ", [
            Transaction::STATUS_ACTIVA,
            Transaction::STATUS_ACTIVA,
            now()->toDateTimeString(),
            Transaction::STATUS_COMPLETADA,
        ])->first();

        return [
            'active_count' => (int) ($row->active_count ?? 0),
            'overdue_count' => (int) ($row->overdue_count ?? 0),
            'completed_count' => (int) ($row->completed_count ?? 0),
            'pending_copies_count' => TransactionDetail::where('status', TransactionDetail::STATUS_PRESTADO)->count(),
        ];
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, BookCopy>
     */
    public function availableCopies(): \Illuminate\Database\Eloquent\Collection
    {
        return BookCopy::where('operational_status', BookCopy::STATUS_ACTIVO)
            ->whereNull('deleted_at')
            ->whereDoesntHave('transactionDetails', function (Builder $detail): void {
                $detail->where('status', TransactionDetail::STATUS_PRESTADO)
                    ->whereHas('transaction', function (Builder $transaction): void {
                        $transaction->whereIn('status', [Transaction::STATUS_ACTIVA, Transaction::STATUS_VENCIDA]);
                    });
            })
            ->with(['book'])
            ->orderBy('id')
            ->limit(200)
            ->get();
    }

    /**
     * @param array<string, mixed> $validated
     */
    public function registerTransaction(array $validated): Transaction
    {
        return DB::transaction(function () use ($validated): mixed {
            $code = $this->generateCode();

            $transaction = Transaction::create([
                'user_id' => $validated['user_id'],
                'donor_id' => $validated['donor_id'] ?? null,
                'type' => $validated['type'],
                'code' => $code,
                'status' => Transaction::STATUS_ACTIVA,
                'reading_desk' => $validated['reading_desk'] ?? null,
                'transaction_date' => $validated['transaction_date'],
                'due_date' => $validated['due_date'] ?? null,
            ]);

            foreach ($validated['details'] as $detail) {
                TransactionDetail::create([
                    'transaction_id' => $transaction->id,
                    'book_copy_id' => $detail['book_copy_id'],
                    'status' => TransactionDetail::STATUS_PRESTADO,
                ]);
            }

            return $transaction;
        });
    }

    /**
     * @param array<string, mixed> $validated
     */
    public function processReturn(Transaction $transaction, array $validated): void
    {
        if (in_array($transaction->status, [Transaction::STATUS_COMPLETADA, Transaction::STATUS_CANCELADA], true)) {
            abort(422, 'La transacción ya está completada o cancelada y no admite devoluciones.');
        }

        if (! in_array($transaction->status, [Transaction::STATUS_ACTIVA, Transaction::STATUS_VENCIDA], true)) {
            abort(422, 'Solo transacciones activas o vencidas pueden procesar devoluciones.');
        }

        DB::transaction(function () use ($transaction, $validated): void {
            foreach ($validated['items'] as $item) {
                $detail = TransactionDetail::where('id', $item['detail_id'])
                    ->where('transaction_id', $transaction->id)
                    ->firstOrFail();

                if ($detail->status !== TransactionDetail::STATUS_PRESTADO) {
                    abort(422, "El ejemplar #{$detail->id} ya fue procesado.");
                }

                $detail->update(['status' => $item['status']]);

                $copy = $detail->bookCopy;

                if ($copy === null) {
                    $copy = BookCopy::findOrFail($detail->book_copy_id);
                }

                if ($item['status'] === TransactionDetail::STATUS_DEVUELTO) {
                    // La copia permanece ACTIVA: la condición física se deriva
                    // de la inspección en F4. No se escribe disponibilidad.
                } elseif ($item['status'] === TransactionDetail::STATUS_PERDIDO) {
                    $copy->update(['operational_status' => BookCopy::STATUS_PERDIDO]);
                } elseif ($item['status'] === TransactionDetail::STATUS_DANADO) {
                    $copy->update(['operational_status' => BookCopy::STATUS_DE_BAJA]);
                }
            }

            $transaction->update(['return_date' => now()]);

            $hasPending = $transaction->details()->where('status', TransactionDetail::STATUS_PRESTADO)->exists();

            if (! $hasPending) {
                $transaction->update(['status' => Transaction::STATUS_COMPLETADA]);
            }
        });
    }

    public function cancelTransaction(Transaction $transaction): void
    {
        if (in_array($transaction->status, [Transaction::STATUS_COMPLETADA, Transaction::STATUS_CANCELADA], true)) {
            abort(422, 'La transacción ya está completada o cancelada y no puede cancelarse.');
        }

        if ($transaction->status !== Transaction::STATUS_ACTIVA) {
            abort(422, 'Solo transacciones activas pueden cancelarse.');
        }

        DB::transaction(function () use ($transaction): void {
            $transaction->update(['status' => Transaction::STATUS_CANCELADA]);

            // El ejemplar no cambia su estado operativo: la liberación queda
            // reflejada por el estado de los detalles de la transacción.
        });
    }

    /**
     * @param array<string, mixed> $validated
     */
    public function createFine(array $validated): \App\Models\Fine
    {
        if (($validated['tipo'] ?? null) === \App\Models\Fine::TYPE_TEMPORARY_SUSPENSION && empty($validated['suspension_hasta']) && ! empty($validated['dias_suspension'])) {
            $validated['suspension_hasta'] = now()->addDays((int) $validated['dias_suspension']);
        }

        return DB::transaction(function () use ($validated): mixed {
            $fine = \App\Models\Fine::create($validated);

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
    public function updateFine(\App\Models\Fine $fine, array $validated): void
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
                    $oldUser = \App\Models\User::find($oldUserId);
                    if ($oldUser !== null) {
                        $this->users->recalculateSuspension($oldUser);
                    }
                }
            }
        });
    }

    public function deleteFine(\App\Models\Fine $fine): void
    {
        $user = $fine->user;

        DB::transaction(function () use ($fine, $user): void {
            $fine->delete();

            if ($user !== null) {
                $this->users->recalculateSuspension($user);
            }
        });
    }

    public function payFine(\App\Models\Fine $fine): void
    {
        if (in_array($fine->status, [\App\Models\Fine::STATUS_PAID, \App\Models\Fine::STATUS_WAIVED, \App\Models\Fine::STATUS_FULFILLED], true)) {
            abort(422, 'La sanción ya fue procesada.');
        }

        DB::transaction(function () use ($fine): void {
            $fine->update([
                'status' => \App\Models\Fine::STATUS_PAID,
                'fecha_pago' => now(),
                'pagada' => true,
            ]);

            $user = $fine->user;
            if ($user !== null) {
                $this->users->recalculateSuspension($user);
            }
        });
    }

    public function waiveFine(\App\Models\Fine $fine): void
    {
        if (in_array($fine->status, [\App\Models\Fine::STATUS_PAID, \App\Models\Fine::STATUS_WAIVED, \App\Models\Fine::STATUS_FULFILLED], true)) {
            abort(422, 'La sanción ya fue procesada.');
        }

        DB::transaction(function () use ($fine): void {
            $fine->update(['status' => \App\Models\Fine::STATUS_WAIVED]);

            $user = $fine->user;
            if ($user !== null) {
                $this->users->recalculateSuspension($user);
            }
        });
    }
}
