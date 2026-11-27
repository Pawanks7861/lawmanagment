<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Services\InvoiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class InvoiceController extends Controller
{
    public function __construct(private readonly InvoiceService $invoiceService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Invoice::class);

        $query = Invoice::query()
            ->with(['client:id,name,client_number', 'matter:id,title,matter_number'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search')->toString().'%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('invoice_number', 'like', $term)
                        ->orWhere('notes', 'like', $term)
                        ->orWhereHas('client', fn ($c) => $c->where('name', 'like', $term));
                });
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('client_id'), fn ($q) => $q->where('client_id', $request->integer('client_id')))
            ->when($request->filled('matter_id'), fn ($q) => $q->where('matter_id', $request->integer('matter_id')))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('invoice_date', '>=', $request->date('date_from')))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('invoice_date', '<=', $request->date('date_to')))
            ->orderByDesc('created_at');

        return InvoiceResource::collection($query->paginate(30)->appends($request->query()));
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Invoice::class);

        $data = $request->validate([
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'matter_id' => ['nullable', 'integer', 'exists:matters,id'],
            'invoice_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:500'],
            'items.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.line_type' => ['nullable', Rule::in(InvoiceItem::LINE_TYPES)],
        ]);

        $chamberId = app('current_chamber_id');

        $invoice = Invoice::create([
            'chamber_id' => $chamberId,
            'client_id' => $data['client_id'] ?? null,
            'matter_id' => $data['matter_id'] ?? null,
            'invoice_number' => $this->invoiceService->nextDraftNumber($chamberId),
            'invoice_date' => $data['invoice_date'] ?? null,
            'due_date' => $data['due_date'] ?? null,
            'notes' => $data['notes'] ?? null,
            'status' => 'draft',
            'discount_amount' => $data['discount_amount'] ?? 0,
        ]);

        $invoice = $this->invoiceService->recalculateDraft(
            $invoice,
            $data['items'],
            isset($data['discount_amount']) ? (string) $data['discount_amount'] : null,
            isset($data['tax_amount']) ? (string) $data['tax_amount'] : null,
        );

        return response()->json(['data' => InvoiceResource::make($invoice)], 201);
    }

    public function show(Invoice $invoice): JsonResponse
    {
        $this->authorize('view', $invoice);

        return response()->json([
            'data' => InvoiceResource::make(
                $invoice->load(['client', 'matter', 'items', 'paymentAllocations.payment'])
            ),
        ]);
    }

    public function update(Request $request, Invoice $invoice): JsonResponse
    {
        $this->authorize('update', $invoice);

        $data = $request->validate([
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'matter_id' => ['nullable', 'integer', 'exists:matters,id'],
            'invoice_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.description' => ['required_with:items', 'string', 'max:500'],
            'items.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'items.*.unit_price' => ['required_with:items', 'numeric', 'min:0'],
            'items.*.line_type' => ['nullable', Rule::in(InvoiceItem::LINE_TYPES)],
        ]);

        $invoice->update(collect($data)->only(['client_id', 'matter_id', 'invoice_date', 'due_date', 'notes'])->filter()->all());

        if (isset($data['items'])) {
            $invoice = $this->invoiceService->recalculateDraft(
                $invoice,
                $data['items'],
                isset($data['discount_amount']) ? (string) $data['discount_amount'] : (string) $invoice->discount_amount,
                isset($data['tax_amount']) ? (string) $data['tax_amount'] : null
            );
        } elseif (array_key_exists('discount_amount', $data) || array_key_exists('tax_amount', $data)) {
            $items = $invoice->items->map(fn (InvoiceItem $item) => [
                'description' => $item->description,
                'quantity' => (string) $item->quantity,
                'unit_price' => (string) $item->unit_price,
                'line_type' => $item->line_type,
                'sort_order' => $item->sort_order,
            ])->all();
            $invoice = $this->invoiceService->recalculateDraft(
                $invoice,
                $items,
                isset($data['discount_amount']) ? (string) $data['discount_amount'] : (string) $invoice->discount_amount,
                isset($data['tax_amount']) ? (string) $data['tax_amount'] : null
            );
        }

        return response()->json(['data' => InvoiceResource::make($invoice->load(['client', 'matter', 'items']))]);
    }

    public function finalize(Request $request, Invoice $invoice): JsonResponse
    {
        $this->authorize('finalize', $invoice);

        $data = $request->validate([
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $invoice = $this->invoiceService->finalize(
            $invoice,
            isset($data['tax_amount']) ? (string) $data['tax_amount'] : null,
            $request->user()->id,
        );

        return response()->json(['data' => InvoiceResource::make($invoice)]);
    }

    public function void(Request $request, Invoice $invoice): JsonResponse
    {
        $this->authorize('void', $invoice);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $invoice = $this->invoiceService->void($invoice, $data['reason'], $request->user()->id);

        return response()->json(['data' => InvoiceResource::make($invoice)]);
    }
}