<?php

declare(strict_types=1);

namespace App\Http\Controllers\Donations;

use App\Http\Controllers\Controller;
use App\Http\Requests\Donations\DecideDonationRequest;
use App\Http\Requests\Donations\IndexDonationRequest;
use App\Http\Requests\Donations\StoreDonationRequest;
use App\Models\Donation;
use App\Models\Donor;
use App\Services\DonationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DonationController extends Controller
{
    public function __construct(private DonationService $donations)
    {
    }

    public function index(IndexDonationRequest $request): View
    {
        $search = trim((string) ($request->validated('search') ?? ''));
        $status = (string) ($request->validated('status') ?? '');
        $donationType = (string) ($request->validated('donation_type') ?? '');

        $donations = Donation::query()
            ->with(['donor', 'registeredBy', 'decidedBy'])
            ->search($search)
            ->byStatus($status)
            ->byType($donationType)
            ->orderByDesc('received_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('donations.index', [
            'donations' => $donations,
            'search' => $search,
            'status' => $status,
            'donationType' => $donationType,
            'statuses' => Donation::statuses(),
            'donationTypes' => Donation::types(),
        ]);
    }

    public function create(): View
    {
        return view('donations.create', [
            'donors' => Donor::query()->orderBy('name')->get(),
            'donationTypes' => Donation::types(),
            'currencies' => Donation::currencies(),
        ]);
    }

    public function store(StoreDonationRequest $request): RedirectResponse
    {
        $donation = $this->donations->register(
            $request->validated(),
            (int) $request->user()->id
        );

        return redirect()
            ->route('donations.show', $donation)
            ->with('success', 'Donación registrada exitosamente.');
    }

    public function show(Donation $donation): View
    {
        // Puente F3-T5 → F3-T6: la columna book_copies.donation_id aún no
        // existe cuando se crean estas vistas. Al aplicarse T6, la relación
        // se carga sin cambiar la vista.
        $hasCopyLink = Schema::hasColumn('book_copies', 'donation_id');
        $relations = ['donor', 'registeredBy', 'decidedBy'];

        if ($hasCopyLink) {
            $relations[] = 'bookCopies.book';
        }

        $donation->load($relations);

        return view('donations.show', [
            'donation' => $donation,
            'bookCopies' => $hasCopyLink ? $donation->bookCopies : collect(),
            'statuses' => Donation::statuses(),
            'donationTypes' => Donation::types(),
            'currencies' => Donation::currencies(),
        ]);
    }

    public function decide(DecideDonationRequest $request, Donation $donation): RedirectResponse
    {
        $this->donations->decide($donation, $request->validated(), $request->user());

        return redirect()
            ->route('donations.show', $donation)
            ->with('success', 'Decisión registrada correctamente.');
    }
}
