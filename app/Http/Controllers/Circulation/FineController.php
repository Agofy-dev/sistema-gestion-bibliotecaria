<?php

declare(strict_types=1);

namespace App\Http\Controllers\Circulation;

use App\Http\Controllers\Controller;
use App\Http\Requests\Circulation\IndexFineRequest;
use App\Http\Requests\Fines\StoreFineRequest;
use App\Http\Requests\Fines\UpdateFineRequest;
use App\Models\Fine;
use App\Models\User;
use App\Services\LoanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FineController extends Controller
{
    public function __construct(private LoanService $loans)
    {
    }
    public function index(IndexFineRequest $request): View
    {
        $filters = $request->validated();

        $fines = Fine::with(['user', 'bookCopy'])
            ->search($filters['search'] ?? null)
            ->byTipo($filters['tipo'] ?? null)
            ->byStatus($filters['status'] ?? null)
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('fines.index', compact('fines', 'filters'));
    }

    public function create(): View
    {
        $users = User::select(['id', 'first_name', 'identification_number'])
            ->orderBy('first_name')
            ->get();

        return view('fines.create', compact('users'));
    }

    public function store(StoreFineRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['created_by'] = auth()->id();

        $fine = $this->loans->createFine($validated);

        return redirect()->route('fines.show', $fine)->with('success', 'Sanción registrada exitosamente.');
    }

    public function show(Fine $fine): View
    {
        $fine->load(['user', 'transaction', 'bookCopy', 'creator']);

        return view('fines.show', compact('fine'));
    }

    public function edit(Fine $fine): View
    {
        $users = User::select(['id', 'first_name', 'identification_number'])
            ->orderBy('first_name')
            ->get();

        return view('fines.edit', compact('fine', 'users'));
    }

    public function update(UpdateFineRequest $request, Fine $fine): RedirectResponse
    {
        $this->loans->updateFine($fine, $request->validated());

        return redirect()->route('fines.show', $fine)->with('success', 'Sanción actualizada correctamente.');
    }

    public function destroy(Fine $fine): RedirectResponse
    {
        $this->loans->deleteFine($fine);

        return redirect()->route('fines.index')->with('success', 'Sanción eliminada correctamente.');
    }

    public function pay(Fine $fine): RedirectResponse
    {
        $this->loans->payFine($fine);

        return redirect()->route('fines.show', $fine)->with('success', 'Sanción marcada como pagada.');
    }

    public function waive(Fine $fine): RedirectResponse
    {
        $this->loans->waiveFine($fine);

        return redirect()->route('fines.show', $fine)->with('success', 'Sanción condonada exitosamente.');
    }
}
