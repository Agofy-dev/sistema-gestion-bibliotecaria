<?php

declare(strict_types=1);

namespace App\Http\Controllers\Circulation;

use App\Http\Controllers\Controller;
use App\Http\Requests\Circulation\IndexFineRequest;
use App\Http\Requests\Fines\StoreFineRequest;
use App\Http\Requests\Fines\UpdateFineRequest;
use App\Models\Fine;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Database\Eloquent\Builder;

class FineController extends Controller
{
    public function index(IndexFineRequest $request): View
    {
        $filters = $request->validated();

        $fines = Fine::with(['user', 'transaction', 'bookCopy', 'creator'])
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
        return view('fines.create');
    }

    public function store(StoreFineRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['created_by'] = auth()->id();

        if ($validated['tipo'] === Fine::TYPE_TEMPORARY_SUSPENSION && empty($validated['suspension_hasta']) && ! empty($validated['dias_suspension'])) {
            $validated['suspension_hasta'] = now()->addDays((int) $validated['dias_suspension']);
        }

        $fine = DB::transaction(function () use ($validated): mixed {
            $fine = Fine::create($validated);

            $this->syncSuspension($fine->user, $fine);

            return $fine;
        });

        return redirect()->route('fines.show', $fine)->with('success', 'Sanción registrada exitosamente.');
    }

    public function show(Fine $fine): View
    {
        $fine->load(['user', 'transaction', 'transactionDetail', 'bookCopy', 'creator', 'loan']);

        return view('fines.show', compact('fine'));
    }

    public function edit(Fine $fine): View
    {
        return view('fines.edit', compact('fine'));
    }

    public function update(UpdateFineRequest $request, Fine $fine): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($fine, $validated): void {
            $oldUserId = $fine->user_id;

            $fine->update($validated);

            if (isset($validated['suspension_hasta']) || isset($validated['dias_suspension']) || isset($validated['tipo']) || isset($validated['status'])) {
                $user = $fine->user;
                if ($user !== null) {
                    $this->recalculateSuspension($user);
                }

                if ($oldUserId !== $fine->user_id) {
                    $oldUser = User::find($oldUserId);
                    if ($oldUser !== null) {
                        $this->recalculateSuspension($oldUser);
                    }
                }
            }
        });

        return redirect()->route('fines.show', $fine)->with('success', 'Sanción actualizada correctamente.');
    }

    public function destroy(Fine $fine): RedirectResponse
    {
        $user = $fine->user;

        DB::transaction(function () use ($fine, $user): void {
            $fine->delete();

            if ($user !== null) {
                $this->recalculateSuspension($user);
            }
        });

        return redirect()->route('fines.index')->with('success', 'Sanción eliminada correctamente.');
    }

    public function pay(Fine $fine): RedirectResponse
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
                $this->recalculateSuspension($user);
            }
        });

        return redirect()->route('fines.show', $fine)->with('success', 'Sanción marcada como pagada.');
    }

    public function waive(Fine $fine): RedirectResponse
    {
        if (in_array($fine->status, [Fine::STATUS_PAID, Fine::STATUS_WAIVED, Fine::STATUS_FULFILLED], true)) {
            abort(422, 'La sanción ya fue procesada.');
        }

        DB::transaction(function () use ($fine): void {
            $fine->update(['status' => Fine::STATUS_WAIVED]);

            $user = $fine->user;
            if ($user !== null) {
                $this->recalculateSuspension($user);
            }
        });

        return redirect()->route('fines.show', $fine)->with('success', 'Sanción condonada exitosamente.');
    }

    protected function syncSuspension(User $user, Fine $fine): void
    {
        if ($fine->tipo === Fine::TYPE_TEMPORARY_SUSPENSION && $fine->status === Fine::STATUS_ACTIVE) {
            $newUntil = $fine->suspension_hasta;

            if ($newUntil === null && $fine->dias_suspension !== null) {
                $newUntil = now()->addDays((int) $fine->dias_suspension);
                $fine->update(['suspension_hasta' => $newUntil]);
            }

            if ($newUntil !== null) {
                $current = $user->suspended_until;
                if ($current === null || $newUntil->greaterThan($current)) {
                    $user->forceFill(['suspended_until' => $newUntil])->save();
                }
            }
        }

        if ($fine->tipo === Fine::TYPE_PERMANENT_SUSPENSION && $fine->status === Fine::STATUS_ACTIVE) {
            $farFuture = \Illuminate\Support\Carbon::create(2099, 12, 31, 23, 59, 59);
            $user->forceFill(['suspended_until' => $farFuture])->save();
        }
    }

    protected function recalculateSuspension(User $user): void
    {
        $maxSuspension = Fine::where('user_id', $user->id)
            ->where('status', Fine::STATUS_ACTIVE)
            ->where(function (Builder $query): void {
                $query->where('tipo', Fine::TYPE_TEMPORARY_SUSPENSION)
                    ->orWhere('tipo', Fine::TYPE_PERMANENT_SUSPENSION);
            })
            ->whereNull('deleted_at')
            ->get()
            ->max(function (Fine $fine): mixed {
                if ($fine->tipo === Fine::TYPE_PERMANENT_SUSPENSION) {
                    return \Illuminate\Support\Carbon::create(2099, 12, 31, 23, 59, 59);
                }

                return $fine->suspension_hasta ? \Illuminate\Support\Carbon::parse($fine->suspension_hasta) : null;
            });

        $user->forceFill(['suspended_until' => $maxSuspension])->save();
    }
}
