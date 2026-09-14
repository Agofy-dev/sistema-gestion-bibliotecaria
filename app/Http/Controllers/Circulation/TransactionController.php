<?php

namespace App\Http\Controllers\Circulation;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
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
     * Reservado para el Micro-paso 2 (store dentro de DB::transaction).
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

    // Read: getById($id) -> Detalle de la transacción con sus detalles
    public function show(Transaction $transaction): View
    {
        $transaction->load(['user', 'donor', 'details.bookCopy.book', 'details.bookCopy.bookCase']);

        return view('transactions.show', compact('transaction'));
    }
}
