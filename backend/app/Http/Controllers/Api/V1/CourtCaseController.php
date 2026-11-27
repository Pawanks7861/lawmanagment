<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreCourtCaseRequest;
use App\Http\Requests\Api\V1\UpdateCourtCaseRequest;
use App\Http\Resources\CourtCaseResource;
use App\Models\CourtCase;
use App\Models\Matter;
use App\Services\CourtCaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CourtCaseController extends Controller
{
    public function __construct(private readonly CourtCaseService $courtCaseService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Matter::class);

        $query = CourtCase::query()
            ->with([
                'court:id,name,court_type,city,state',
                'matter:id,title,matter_number,client_id,assigned_advocate_id',
                'matter.client:id,name',
                'matter.assignedAdvocate:id,name',
            ])
            ->with(['hearings' => function ($q) {
                $q->where('status', 'scheduled')
                    ->where('scheduled_at', '>=', now())
                    ->orderBy('scheduled_at')
                    ->limit(1);
            }])
            ->when($request->filled('matter_id'), fn ($q) => $q->where('matter_id', $request->integer('matter_id')))
            ->when($request->filled('court_id'), fn ($q) => $q->where('court_id', $request->integer('court_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('case_type'), fn ($q) => $q->where('case_type', $request->string('case_type')))
            ->when($request->filled('client_id'), function ($q) use ($request) {
                $q->whereHas('matter', fn ($m) => $m->where('client_id', $request->integer('client_id')));
            })
            ->when($request->filled('assigned_advocate_id'), function ($q) use ($request) {
                $q->whereHas('matter', fn ($m) => $m->where('assigned_advocate_id', $request->integer('assigned_advocate_id')));
            })
            ->when($request->filled('state'), function ($q) use ($request) {
                $q->whereHas('court', fn ($c) => $c->where('state', $request->string('state')));
            })
            ->when($request->filled('city'), function ($q) use ($request) {
                $q->whereHas('court', fn ($c) => $c->where('city', 'like', '%'.$request->string('city').'%'));
            })
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search')->toString().'%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('case_number', 'like', $term)
                        ->orWhere('cnr_number', 'like', $term)
                        ->orWhere('title', 'like', $term)
                        ->orWhere('case_type', 'like', $term)
                        ->orWhereHas('court', fn ($c) => $c->where('name', 'like', $term))
                        ->orWhereHas('matter', function ($m) use ($term) {
                            $m->where('title', 'like', $term)
                                ->orWhere('matter_number', 'like', $term)
                                ->orWhereHas('client', fn ($c) => $c->where('name', 'like', $term));
                        });
                });
            })
            ->when($request->filled('next_hearing_from') || $request->filled('next_hearing_to'), function ($q) use ($request) {
                $q->whereHas('hearings', function ($h) use ($request) {
                    $h->where('status', 'scheduled');
                    if ($request->filled('next_hearing_from')) {
                        $h->whereDate('scheduled_at', '>=', $request->date('next_hearing_from'));
                    }
                    if ($request->filled('next_hearing_to')) {
                        $h->whereDate('scheduled_at', '<=', $request->date('next_hearing_to'));
                    }
                });
            })
            ->orderByDesc('id');

        $paginator = $query->paginate(
            min(max($request->integer('per_page', 30), 1), 100)
        )->appends($request->query());

        return CourtCaseResource::collection($paginator);
    }

    public function store(StoreCourtCaseRequest $request): JsonResponse
    {
        $this->authorize('create', Matter::class);

        $chamberId = app('current_chamber_id');
        $validated = $request->validated();

        if (! empty($validated['matter_id'])) {
            $matter = Matter::query()->findOrFail($validated['matter_id']);
            $this->authorize('update', $matter);
        }

        $warnings = $this->courtCaseService->compositeUniquenessWarnings(
            $chamberId,
            isset($validated['court_id']) ? (int) $validated['court_id'] : null,
            (string) $validated['case_number']
        );

        $courtCase = CourtCase::create(array_merge($validated, [
            'chamber_id' => $chamberId,
        ]));

        return response()->json([
            'data' => CourtCaseResource::make($courtCase->load([
                'court',
                'matter.client',
                'matter.assignedAdvocate',
            ])),
            'meta' => ['warnings' => $warnings],
        ], 201);
    }

    public function show(CourtCase $courtCase): JsonResponse
    {
        if ($courtCase->matter) {
            $this->authorize('view', $courtCase->matter);
        } else {
            $this->authorize('viewAny', Matter::class);
        }

        return response()->json([
            'data' => CourtCaseResource::make($courtCase->load([
                'court',
                'matter.client',
                'matter.assignedAdvocate',
                'hearings' => fn ($q) => $q->where('status', 'scheduled')
                    ->where('scheduled_at', '>=', now())
                    ->orderBy('scheduled_at')
                    ->limit(1),
                'parties.party',
            ])),
        ]);
    }

    public function update(UpdateCourtCaseRequest $request, CourtCase $courtCase): JsonResponse
    {
        if ($courtCase->matter) {
            $this->authorize('update', $courtCase->matter);
        } else {
            $this->authorize('create', Matter::class);
        }

        $validated = $request->validated();

        $warnings = $this->courtCaseService->compositeUniquenessWarnings(
            $courtCase->chamber_id,
            isset($validated['court_id']) ? (int) $validated['court_id'] : $courtCase->court_id,
            (string) ($validated['case_number'] ?? $courtCase->case_number),
            $courtCase->id
        );

        $courtCase->update($validated);

        return response()->json([
            'data' => CourtCaseResource::make($courtCase->fresh([
                'court',
                'matter.client',
                'matter.assignedAdvocate',
            ])),
            'meta' => ['warnings' => $warnings],
        ]);
    }

    public function destroy(CourtCase $courtCase): JsonResponse
    {
        if ($courtCase->matter) {
            $this->authorize('update', $courtCase->matter);
        } else {
            $this->authorize('create', Matter::class);
        }

        $courtCase->delete();

        return response()->json(['meta' => ['deleted' => true]]);
    }
}
