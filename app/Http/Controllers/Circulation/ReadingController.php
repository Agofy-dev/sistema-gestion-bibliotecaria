<?php

declare(strict_types=1);

namespace App\Http\Controllers\Circulation;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Circulation\FinalizeReadingRequest;
use App\Http\Requests\Circulation\IndexReadingRequest;
use App\Http\Requests\Circulation\StoreReadingRequest;
use App\Models\BookCopy;
use App\Models\Reading;
use App\Models\User;
use App\Services\ReadingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReadingController extends Controller
{
    public function __construct(private ReadingService $readings)
    {
    }

    public function index(IndexReadingRequest $request): View
    {
        $filters = $request->validated();

        $readings = Reading::query()
            ->with(['reader', 'bookCopy.book', 'registeredBy'])
            ->when(($filters['state'] ?? null) === 'activa', fn (Builder $query) => $query->active())
            ->when(($filters['state'] ?? null) === 'finalizada', fn (Builder $query) => $query->finalized())
            ->when(
                filled($filters['search'] ?? null),
                function (Builder $query) use ($filters): void {
                    $pattern = $this->pattern((string) $filters['search']);

                    $query->where(function (Builder $inner) use ($pattern): void {
                        $this->applyReaderSearch($inner, $pattern);

                        $inner->orWhereHas('bookCopy.book', function (Builder $book) use ($pattern): void {
                            $book->whereRaw("LOWER(title) LIKE ? ESCAPE '\\'", [$pattern]);
                        })->orWhereHas('bookCopy', function (Builder $copy) use ($pattern): void {
                            $copy->whereRaw("LOWER(barcode) LIKE ? ESCAPE '\\'", [$pattern]);
                        });
                    });
                }
            )
            ->when(
                filled($filters['reader'] ?? null),
                fn (Builder $query) => $query->whereHas(
                    'reader',
                    fn (Builder $reader) => $this->applyReaderSearch($reader, $this->pattern((string) $filters['reader']))
                )
            )
            ->when(
                filled($filters['book'] ?? null),
                fn (Builder $query) => $query->whereHas(
                    'bookCopy.book',
                    fn (Builder $book) => $book->whereRaw(
                        "LOWER(title) LIKE ? ESCAPE '\\'",
                        [$this->pattern((string) $filters['book'])]
                    )
                )
            )
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('readings.index', compact('readings', 'filters'));
    }

    public function create(Request $request): View
    {
        $readerSearch = trim((string) $request->query('reader_search', ''));
        $copySearch = trim((string) $request->query('copy_search', ''));

        $readers = User::query()
            ->where('status', User::STATUS_ACTIVA)
            ->when($readerSearch !== '', function (Builder $query) use ($readerSearch): void {
                $this->applyReaderSearch($query, $this->pattern($readerSearch));
            })
            ->orderBy('first_surname')
            ->orderBy('first_name')
            ->limit(50)
            ->get();

        $copies = BookCopy::query()
            ->available()
            ->with('book')
            ->when($copySearch !== '', function (Builder $query) use ($copySearch): void {
                $pattern = $this->pattern($copySearch);

                $query->where(function (Builder $inner) use ($pattern): void {
                    $inner->whereHas('book', function (Builder $book) use ($pattern): void {
                        $book->whereRaw("LOWER(title) LIKE ? ESCAPE '\\'", [$pattern])
                            ->orWhereRaw("LOWER(isbn) LIKE ? ESCAPE '\\'", [$pattern]);
                    })->orWhereRaw("LOWER(barcode) LIKE ? ESCAPE '\\'", [$pattern]);
                });
            })
            ->orderBy('id')
            ->limit(50)
            ->get();

        $restrictedReaderIds = \App\Models\Permission::query()
            ->join('sanction_permissions', 'sanction_permissions.permission_id', '=', 'permissions.id')
            ->join('sanctions', 'sanctions.id', '=', 'sanction_permissions.sanction_id')
            ->join('incidents', 'incidents.id', '=', 'sanctions.incident_id')
            ->whereIn('incidents.reader_user_id', $readers->pluck('id'))
            ->where('permissions.name', 'read_in_room')
            ->where('sanctions.status', \App\Models\Sanction::STATUS_VIGENTE)
            ->distinct()
            ->pluck('incidents.reader_user_id')
            ->all();

        return view('readings.create', compact('readers', 'copies', 'readerSearch', 'copySearch', 'restrictedReaderIds'));
    }

    public function store(StoreReadingRequest $request): RedirectResponse
    {
        $data = $request->validated();

        /** @var User $reader */
        $reader = User::findOrFail($data['reader_user_id']);
        /** @var BookCopy $copy */
        $copy = BookCopy::findOrFail($data['book_copy_id']);
        /** @var User $actor */
        $actor = $request->user();

        try {
            $reading = $this->readings->register($reader, $copy, $actor);
        } catch (BusinessRuleException $exception) {
            throw ValidationException::withMessages([
                $exception->field => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('readings.show', $reading)
            ->with('success', 'Lectura en sala registrada exitosamente.');
    }

    public function show(Reading $reading): View
    {
        $reading->load([
            'reader',
            'registeredBy',
            'bookCopy.book',
            'inspections' => fn ($query) => $query->with('inspectedBy')->orderByDesc('inspected_at')->orderByDesc('id'),
        ]);

        $validInspection = $reading->validInspection();

        return view('readings.show', compact('reading', 'validInspection'));
    }

    public function finalize(FinalizeReadingRequest $request, Reading $reading): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->readings->finalize($reading, $actor, $request->validated());
        } catch (BusinessRuleException $exception) {
            throw ValidationException::withMessages([
                $exception->field => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('readings.show', $reading)
            ->with('success', 'Lectura finalizada con su inspección física.');
    }

    private function pattern(string $term): string
    {
        return '%'.mb_strtolower(addcslashes(trim($term), '%_\\'), 'UTF-8').'%';
    }

    /**
     * Búsqueda por nombre completo o cédula.
     *
     * @param Builder<User> $query
     */
    private function applyReaderSearch(Builder $query, string $pattern): void
    {
        $query->where(function (Builder $inner) use ($pattern): void {
            foreach (['first_name', 'middle_name', 'first_surname', 'second_surname', 'identification_number'] as $column) {
                $inner->orWhereRaw("LOWER({$column}) LIKE ? ESCAPE '\\'", [$pattern]);
            }
        });
    }
}
