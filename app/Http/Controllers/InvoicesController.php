<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Matter;
use App\Services\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InvoicesController extends Controller
{
    public function __construct(private readonly InvoiceService $invoiceService) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Invoice::class);

        $chamberId = (int) app('current_chamber_id');

        return Inertia::render('Fees/Invoices', [
            'invoices' => Invoice::forChamber($chamberId)
                ->latest()
                ->limit(100)
                ->get(['id', 'invoice_number', 'status', 'total_amount', 'invoice_date', 'created_at']),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Invoice::class);
        $chamberId = (int) app('current_chamber_id');

        return Inertia::render('Fees/InvoiceCreate', [
            'matters' => Matter::forChamber($chamberId)->orderBy('title')->limit(200)->get(['id', 'title', 'matter_number']),
            'clients' => Client::forChamber($chamberId)->orderBy('name')->limit(200)->get(['id', 'name', 'client_number']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Invoice::class);

        $data = $request->validate([
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'matter_id' => ['nullable', 'integer', 'exists:matters,id'],
            'invoice_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:500'],
            'items.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $chamberId = (int) app('current_chamber_id');

        $invoice = Invoice::create([
            'chamber_id' => $chamberId,
            'client_id' => $data['client_id'] ?? null,
            'matter_id' => $data['matter_id'] ?? null,
            'invoice_number' => $this->invoiceService->nextDraftNumber($chamberId),
            'invoice_date' => $data['invoice_date'] ?? now()->toDateString(),
            'due_date' => $data['due_date'] ?? null,
            'notes' => $data['notes'] ?? null,
            'status' => 'draft',
            'discount_amount' => 0,
        ]);

        $this->invoiceService->recalculateDraft($invoice, $data['items']);

        return redirect()->route('fees.invoices')->with('success', 'Invoice created.');
    }

    public function show(Invoice $invoice): Response
    {
        $this->authorize('view', $invoice);
        $invoice->load(['client:id,name', 'matter:id,title,matter_number', 'items']);

        return Inertia::render('Fees/InvoiceShow', [
            'invoice' => [
                'id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'status' => $invoice->status,
                'total_amount' => $invoice->total_amount,
                'outstanding_amount' => $invoice->outstanding_amount,
                'invoice_date' => $invoice->invoice_date?->toDateString(),
                'due_date' => $invoice->due_date?->toDateString(),
                'notes' => $invoice->notes,
                'client' => $invoice->client?->only(['id', 'name']),
                'matter' => $invoice->matter?->only(['id', 'title', 'matter_number']),
                'items' => $invoice->items->map(fn ($item) => [
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'line_total' => $item->line_total ?? null,
                ]),
            ],
        ]);
    }

    }
