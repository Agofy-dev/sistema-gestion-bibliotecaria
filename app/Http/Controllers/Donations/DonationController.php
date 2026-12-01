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
use Illuminate\View\View;

class DonationController extends Controller
{
    public function __construct(private DonationService $donations)
    {
    }

    public function index(IndexDonationRequest $request): View
    {
        $search = trim((string) ($request->validated('search') ?? ''));
        $status = (string) ($request->validated('estado') ?? '');
        $donationType = (string) ($request->validated('tipo_donacion') ?? '');

        $donations = Donation::query()
            ->with(['donor', 'registeredBy', 'decidedBy'])
            ->search($search)
            ->byStatus($status)
            ->byType($donationType)
            ->orderByDesc('recibida_en')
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
            'donors' => Donor::query()->orderBy('nombre')->get(),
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
        $donation->load(['donor', 'registeredBy', 'decidedBy', 'bookCopies.libro']);

        return view('donations.show', [
            'donation' => $donation,
            'bookCopies' => $donation->bookCopies,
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
