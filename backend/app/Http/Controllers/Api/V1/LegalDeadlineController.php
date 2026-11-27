<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Deadline\Enums\DeadlineVerificationStatus;
use App\Domain\Deadline\Enums\LegalDeadlineStatus;
use App\Domain\Deadline\Services\LegalDeadlineTransitionService;
use App\Domain\Shared\DTO\TransitionContext;
use App\Http\Controllers\Controller;
use App\Http\Resources\LegalDeadlineResource;
use App\Models\LegalDeadline;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class LegalDeadlineController extends Controller
{
    public function __construct(private readonly LegalDeadlineTransitionService $deadlineTransitions) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = LegalDeadline::query()
            ->with(['matter:id,title,matter_number'])
            ->when($request->filled('matter_id'), fn ($q) => $q->where('matter_id', $request->integer('matter_id')))
            ->when($request->filled('verification_status'), fn ($q) => $q->where('verification_status', $request->string('verification_status')))
            ->orderBy('due_date');

        return LegalDeadlineResource::collection($query->paginate(30)->appends($request->query()));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        $data['verification_status'] = $data['verification_status'] ?? 'unverified';

        $deadline = LegalDeadline::create($data);

        return response()->json(['data' => LegalDeadlineResource::make($deadline)], 201);
    }

    public function show(LegalDeadline $legalDeadline): JsonResponse
    {
        return response()->json(['data' => LegalDeadlineResource::make($legalDeadline->load('matter'))]);
    }

    public function update(Request $request, LegalDeadline $legalDeadline): JsonResponse
    {
        $data = $this->validated($request, partial: true);
        $context = TransitionContext::fromRequest($request->user()->id);

        if (isset($data['status'])) {
            $legalDeadline = $this->deadlineTransitions->transitionStatus(
                $legalDeadline,
                LegalDeadlineStatus::from($data['status']),
                $context
            );
            unset($data['status']);
        }

        if (isset($data['verification_status'])) {
            $legalDeadline = $this->deadlineTransitions->transitionVerification(
                $legalDeadline,
                DeadlineVerificationStatus::from($data['verification_status']),
                $context
            );
            unset($data['verification_status']);
        }

        if ($data !== []) {
            $legalDeadline->update($data);
        }

        return response()->json(['data' => LegalDeadlineResource::make($legalDeadline->fresh('matter'))]);
    }

    public function destroy(LegalDeadline $legalDeadline): JsonResponse
    {
        $legalDeadline->delete();

        return response()->json(['meta' => ['deleted' => true]]);
    }

    protected function validated(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'matter_id' => ['nullable', 'exists:matters,id'],
            'title' => [$required, 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'due_date' => [$required, 'date'],
            'deadline_type' => ['nullable', 'string', 'max:100'],
            'basis' => ['nullable', 'string', 'max:255'],
            'source' => ['nullable', 'string', 'max:255'],
            'verification_status' => ['nullable', Rule::in(['unverified', 'verified', 'disputed'])],
            'status' => ['nullable', Rule::in(['pending', 'met', 'missed', 'cancelled'])],
            'assigned_to' => ['nullable', 'exists:users,id'],
        ]);
    }
}