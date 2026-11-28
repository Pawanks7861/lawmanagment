<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Finance\Enums\FeeAgreementStatus;
use App\Domain\Finance\Services\FeeAgreementTransitionService;
use App\Domain\Shared\DTO\TransitionContext;
use App\Http\Controllers\Controller;
use App\Http\Resources\FeeAgreementResource;
use App\Models\FeeAgreement;
use App\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class FeeAgreementController extends Controller
{
    public function __construct(private readonly FeeAgreementTransitionService $transitions) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Invoice::class);

        $query = FeeAgreement::query()
            ->with('matter:id,title,matter_number')
            ->when($request->filled('matter_id'), fn ($q) => $q->where('matter_id', $request->integer('matter_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderByDesc('created_at');

        return FeeAgreementResource::collection($query->paginate(30));
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Invoice::class);

        $data = $request->validate([
            'matter_id' => ['required', 'integer', 'exists:matters,id'],
            'title' => ['nullable', 'string', 'max:255'],
            'agreement_type' => ['required', Rule::in(FeeAgreement::TYPES)],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'terms' => ['nullable', 'string'],
            'effective_from' => ['nullable', 'date'],
            'status' => ['nullable', Rule::in(['draft', 'active'])],
        ]);

        $initial = FeeAgreementStatus::from($data['status'] ?? FeeAgreementStatus::Active->value);

        $agreement = FeeAgreement::create([
            ...$data,
            'currency' => $data['currency'] ?? 'INR',
            'status' => $initial->value,
        ]);

        return response()->json(['data' => FeeAgreementResource::make($agreement->load('matter'))], 201);
    }

    public function show(FeeAgreement $feeAgreement): JsonResponse
    {
        $this->authorize('viewAny', Invoice::class);

        return response()->json(['data' => FeeAgreementResource::make($feeAgreement->load('matter'))]);
    }

    public function update(Request $request, FeeAgreement $feeAgreement): JsonResponse
    {
        $this->authorize('create', Invoice::class);

        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'agreement_type' => ['sometimes', Rule::in(FeeAgreement::TYPES)],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'terms' => ['nullable', 'string'],
            'effective_from' => ['nullable', 'date'],
            'status' => ['sometimes', Rule::in(['draft', 'active', 'completed', 'terminated'])],
        ]);

        if (isset($data['status'])) {
            $feeAgreement = $this->transitions->transition(
                $feeAgreement,
                FeeAgreementStatus::from($data['status']),
                TransitionContext::fromRequest($request->user()->id)
            );
            unset($data['status']);
        }

        if ($data !== []) {
            $feeAgreement->update($data);
        }

        return response()->json(['data' => FeeAgreementResource::make($feeAgreement->fresh('matter'))]);
    }

    public function destroy(FeeAgreement $feeAgreement): JsonResponse
    {
        $this->authorize('create', Invoice::class);
        $feeAgreement->delete();

        return response()->json(['message' => 'Fee agreement archived.']);
    }
}