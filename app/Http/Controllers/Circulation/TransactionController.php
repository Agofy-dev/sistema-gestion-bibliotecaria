<?php

namespace App\Http\Controllers\Circulation;

use App\Http\Controllers\Controller;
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

class TransactionController extends Controller implements HasMiddleware
{
    /**
     * Middleware de protección usando el estándar moderno de Laravel (HasMiddleware).
     * Restringe el acceso completo al módulo si el usuario tiene rol de 'lector'.
     */
    public static function middleware(): array
    {
        return [
            function ($request, $next) {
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

    // Read: getAll() -> Lista paginada de transacciones (solo lectura, Micro-paso 1)
    public function index(Request $request): View
    {
        $transactions = Transaction::query()
            ->with(['user', 'details.bookCopy'])
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('transactions.index', compact('transactions'));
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

        $transaction = DB::transaction(function () use ($validated) {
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
}
