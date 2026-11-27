<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use App\Services\PaymentAllocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentAllocationService $allocationService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Payment::class);

        $query = Payment::query()
            ->with(['client:id,name', 'allocations.invoice:id,invoice_number'])
            ->when($request->filled('client_id'), fn ($q) => $q->where('client_id', $request->integer('client_id')))
            ->when($request->filled('payment_method'), fn ($q) => $q->where('payment_method', $request->string('payment_method')))
            ->when($request->filled('invoice_id'), function ($q) use ($request) {
                $q->whereHas('allocations', fn ($a) => $a->where('invoice_id', $request->integer('invoice_id')));
            })
            ->orderByDesc('payment_date');

        return PaymentResource::collection($query->paginate(30)->appends($request->query()));
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Payment::class);

        $data = $request->validate([
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_date' => ['nullable', 'date'],
            'payment_method' => ['nullable', 'string', 'max:64'],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'allocations' => ['nullable', 'array'],
            'allocations.*.invoice_id' => ['required_with:allocations', 'integer', 'exists:invoices,id'],
            'allocations.*.amount' => ['required_with:allocations', 'numeric', 'min:0.01'],
        ]);

        $chamberId = app('current_chamber_id');

        $payment = Payment::create([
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

        if (! empty($data['allocations'])) {
            try {
                $payment = $this->allocationService->allocate($payment, $data['allocations']);
            } catch (\InvalidArgumentException $e) {
                $payment->delete();

                return response()->json(['message' => $e->getMessage()], 422);
            }
        }

        return response()->json(['data' => PaymentResource::make($payment->load(['client', 'allocations.invoice']))], 201);
    }

    public function show(Payment $payment): JsonResponse
    {
        $this->authorize('view', $payment);

        return response()->json([
            'data' => PaymentResource::make($payment->load(['client', 'allocations.invoice'])),
        ]);
    }

    public function allocate(Request $request, Payment $payment): JsonResponse
    {
        $this->authorize('allocate', $payment);

        $data = $request->validate([
            'allocations' => ['required', 'array', 'min:1'],
            'allocations.*.invoice_id' => ['required', 'integer', 'exists:invoices,id'],
            'allocations.*.amount' => ['required', 'numeric', 'min:0.01'],
        ]);

        try {
            $payment = $this->allocationService->allocate($payment, $data['allocations']);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => PaymentResource::make($payment)]);
    }
}