<?php

declare(strict_types=1);

namespace App\Http\Controllers\Circulation;

use App\Http\Controllers\Controller;
use App\Http\Requests\Circulation\IndexTransactionRequest;
use App\Http\Requests\Circulation\ReturnTransactionRequest;
use App\Http\Requests\Circulation\StoreTransactionRequest;
use App\Models\BookCopy;
use App\Models\Donor;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Closure;

class TransactionController extends Controller implements HasMiddleware
{
    /**
     * Middleware de protección usando el estándar moderno de Laravel (HasMiddleware).
     * Restringe el acceso completo al módulo si el usuario tiene rol de 'lector'.
     */
    public static function middleware(): array
    {
        return [
            function (Request $request, Closure $next): mixed {
                $user = auth()->user();

                if (! $user || $user->hasRole('lector')) {
                    abort(403, 'No tiene permisos para acceder al Módulo de Transacciones.');
                }

                return $next($request);
            },
        ];
    }

    /**
     * Genera el código autogenerado de transacción bajo el formato TRX-YYYYMMDD-XXXX.
     */
    public static function generateCode(): string
    {
        $prefix = 'TRX-'.now()->format('Ymd').'-';

        $sequence = Transaction::where('code', 'like', $prefix.'%')->count() + 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    // Read: getAll() -> Lista paginada de transacciones con filtros y métricas (Micro-paso 5)
    public function index(IndexTransactionRequest $request): View
    {
        $filters = $request->validated();

        $query = Transaction::query()
            ->with(['user', 'details.bookCopy.book'])
            ->search($filters['search'] ?? null)
            ->byType($filters['type'] ?? null)
            ->byStatus($filters['status'] ?? null)
            ->dateRange($filters['date_from'] ?? null, $filters['date_to'] ?? null);

        $transactions = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();

        $metrics = [
            'active_count' => Transaction::where('status', Transaction::STATUS_ACTIVA)->count(),
            'overdue_count' => Transaction::where('status', Transaction::STATUS_ACTIVA)->whereNotNull('due_date')->where('due_date', '<', now())->count(),
            'completed_count' => Transaction::where('status', Transaction::STATUS_COMPLETADA)->count(),
            'pending_copies_count' => TransactionDetail::where('status', TransactionDetail::STATUS_PRESTADO)->count(),
        ];

        return view('transactions.index', compact('transactions', 'metrics', 'filters'));
    }

    // Formulario de creación de transacción
    public function create(): View
    {
        $users = User::orderBy('name')->get();
        $donors = Donor::orderBy('name')->get();
        $copies = BookCopy::where('status', true)
            ->where('disable', false)
            ->whereNull('deleted_at')
            ->with(['book', 'bookCase'])
            ->orderBy('id')
            ->get();

        return view('transactions.create', compact('users', 'donors', 'copies'));
    }

    // Create: create($datos) -> Registro atómico de transacción con detalles
    public function store(StoreTransactionRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $transaction = DB::transaction(function () use ($validated): mixed {
            $code = self::generateCode();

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

                BookCopy::where('id', $detail['book_copy_id'])->update(['status' => false]);
            }

            return $transaction;
        });

        return redirect()->route('transactions.show', $transaction)->with('success', 'Transacción registrada exitosamente.');
    }

    // Read: getById($id) -> Detalle de la transacción con sus detalles
    public function show(Transaction $transaction): View
    {
        $transaction->load(['user', 'donor', 'details.bookCopy.book', 'details.bookCopy.bookCase']);

        return view('transactions.show', compact('transaction'));
    }

    // Devolución atómica de ejemplares (Micro-paso 3)
    public function processReturn(ReturnTransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        if (in_array($transaction->status, [Transaction::STATUS_COMPLETADA, Transaction::STATUS_CANCELADA], true)) {
            abort(422, 'La transacción ya está completada o cancelada y no admite devoluciones.');
        }

        if (! in_array($transaction->status, [Transaction::STATUS_ACTIVA, Transaction::STATUS_VENCIDA], true)) {
            abort(422, 'Solo transacciones activas o vencidas pueden procesar devoluciones.');
        }

        $validated = $request->validated();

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
                    $copy->update(['status' => true, 'disable' => false]);
                } elseif (in_array($item['status'], [TransactionDetail::STATUS_DANADO, TransactionDetail::STATUS_PERDIDO], true)) {
                    $copy->update(['status' => false, 'disable' => true]);
                }
            }

            $transaction->update(['return_date' => now()]);

            $hasPending = $transaction->details()->where('status', TransactionDetail::STATUS_PRESTADO)->exists();

            if (! $hasPending) {
                $transaction->update(['status' => Transaction::STATUS_COMPLETADA]);
            }
        });

        return redirect()->route('transactions.show', $transaction)->with('success', 'Devolución procesada exitosamente.');
    }

    // Cancelación atómica de transacción (Micro-paso 4)
    public function cancel(Transaction $transaction): RedirectResponse
    {
        if (in_array($transaction->status, [Transaction::STATUS_COMPLETADA, Transaction::STATUS_CANCELADA], true)) {
            abort(422, 'La transacción ya está completada o cancelada y no puede cancelarse.');
        }

        if ($transaction->status !== Transaction::STATUS_ACTIVA) {
            abort(422, 'Solo transacciones activas pueden cancelarse.');
        }

        DB::transaction(function () use ($transaction): void {
            $transaction->update(['status' => Transaction::STATUS_CANCELADA]);

            $details = $transaction->details()->where('status', TransactionDetail::STATUS_PRESTADO)->get();

            foreach ($details as $detail) {
                $copy = $detail->bookCopy ?? BookCopy::find($detail->book_copy_id);

                if ($copy !== null) {
                    $copy->update(['status' => true, 'disable' => false]);
                }
            }
        });

        return redirect()->route('transactions.show', $transaction)->with('success', 'Transacción cancelada exitosamente.');
    }

    // Borrado lógico de transacción (soft delete)
    public function destroy(Transaction $transaction): RedirectResponse
    {
        $transaction->delete();

        return redirect()->route('transactions.index')->with('success', 'Transacción eliminada correctamente.');
    }
}
