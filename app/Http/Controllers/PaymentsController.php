<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Payment;
use App\Services\PaymentAllocationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PaymentsController extends Controller
{
    public function __construct(private readonly PaymentAllocationService $allocationService) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Payment::class);

        $chamberId = (int) app('current_chamber_id');

        return Inertia::render('Fees/Payments', [
            'payments' => Payment::forChamber($chamberId)
                ->with(['client:id,name'])
                ->latest('payment_date')
                ->limit(100)
                ->get(['id', 'client_id', 'payment_number', 'amount', 'payment_date', 'payment_method', 'reference']),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Payment::class);

        return Inertia::render('Fees/PaymentCreate', [
            'clients' => Client::forChamber((int) app('current_chamber_id'))
                ->orderBy('name')
                ->get(['id', 'name', 'client_number']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Payment::class);

        $data = $request->validate([
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_date' => ['nullable', 'date'],
            'payment_method' => ['nullable', 'string', 'max:64'],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $chamberId = (int) app('current_chamber_id');

        Payment::create([
            'chamber_id' => $chamberId,
            'client_id' => $data['client_id'] ?? null,
            'payment_number' => $this->allocationService->nextPaymentNumber($chamberId),
            'amount' => $data['amount'],
            'unallocated_amount' => $data['amount'],
            'payment_date' => $data['payment_date'] ?? now()->toDateString(),
            'payment_method' => $data['payment_method'] ?? null,
            'reference' => $data['reference'] ?? null,
            'notes' => $data['notes'] ?? null,
            'recorded_by' => $request->user()->id,
        ]);

        return redirect()->route('fees.payments')->with('success', 'Payment recorded.');
    }

    }
