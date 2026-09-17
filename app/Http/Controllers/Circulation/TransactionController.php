<?php

declare(strict_types=1);

namespace App\Http\Controllers\Circulation;

use App\Http\Controllers\Controller;
use App\Http\Requests\Circulation\IndexTransactionRequest;
use App\Http\Requests\Circulation\ReturnTransactionRequest;
use App\Http\Requests\Circulation\StoreTransactionRequest;
use App\Models\Donor;
use App\Models\Transaction;
use App\Models\User;
use App\Services\LoanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\View\View;
use Closure;

class TransactionController extends Controller implements HasMiddleware
{
    public function __construct(private LoanService $loans)
    {
    }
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

        $transactions = $this->loans->filteredQuery($filters)
            ->orderBy('id', 'desc')->paginate(15)->withQueryString();

        $metrics = $this->loans->dashboardMetrics();

        return view('transactions.index', compact('transactions', 'metrics', 'filters'));
    }

    // Formulario de creación de transacción
    public function create(): View
    {
        $users = User::orderBy('name')->get();
        $donors = Donor::orderBy('name')->get();
        $copies = $this->loans->availableCopies();

        return view('transactions.create', compact('users', 'donors', 'copies'));
    }

    // Create: create($datos) -> Registro atómico de transacción con detalles
    public function store(StoreTransactionRequest $request): RedirectResponse
    {
        $transaction = $this->loans->registerTransaction($request->validated());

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
        $this->loans->processReturn($transaction, $request->validated());

        return redirect()->route('transactions.show', $transaction)->with('success', 'Devolución procesada exitosamente.');
    }

    // Cancelación atómica de transacción (Micro-paso 4)
    public function cancel(Transaction $transaction): RedirectResponse
    {
        $this->loans->cancelTransaction($transaction);

        return redirect()->route('transactions.show', $transaction)->with('success', 'Transacción cancelada exitosamente.');
    }

    // Borrado lógico de transacción (soft delete)
    public function destroy(Transaction $transaction): RedirectResponse
    {
        $transaction->delete();

        return redirect()->route('transactions.index')->with('success', 'Transacción eliminada correctamente.');
    }
}
