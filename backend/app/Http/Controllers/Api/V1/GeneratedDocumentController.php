<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Document\Enums\GeneratedDocumentStatus;
use App\Domain\Document\Services\GeneratedDocumentTransitionService;
use App\Domain\Shared\DTO\TransitionContext;
use App\Http\Controllers\Controller;
use App\Http\Resources\GeneratedDocumentResource;
use App\Models\DocumentTemplate;
use App\Models\GeneratedDocument;
use App\Services\GenerateDocumentService;
use App\Support\MatterAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GeneratedDocumentController extends Controller
{
    public function __construct(
        private readonly GeneratedDocumentTransitionService $transitions,
        private readonly GenerateDocumentService $generator,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', DocumentTemplate::class);

        $query = GeneratedDocument::query()
            ->with([
                'matter:id,title,matter_number,client_id',
                'matter.client:id,name',
                'template:id,name,template_type',
                'generator:id,name',
            ])
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search')->toString().'%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('title', 'like', $term)
                        ->orWhereHas('matter', fn ($m) => $m->where('matter_number', 'like', $term)->orWhere('title', 'like', $term))
                        ->orWhereHas('template', fn ($t) => $t->where('name', 'like', $term));
                });
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('matter_id'), fn ($q) => $q->where('matter_id', $request->integer('matter_id')))
            ->when($request->filled('document_template_id'), fn ($q) => $q->where('document_template_id', $request->integer('document_template_id')))
            ->orderByDesc('updated_at');

        return GeneratedDocumentResource::collection($query->paginate(30)->appends($request->query()));
    }

    public function show(GeneratedDocument $generatedDocument): JsonResponse
    {
        $this->authorize('viewAny', DocumentTemplate::class);
        $this->assertMatterAccess($generatedDocument);

        $generatedDocument->load([
            'matter:id,title,matter_number,client_id',
            'matter.client:id,name,client_number',
            'template:id,name,template_type',
            'generator:id,name',
        ]);

        return response()->json(['data' => GeneratedDocumentResource::make($generatedDocument)]);
    }

    public function update(Request $request, GeneratedDocument $generatedDocument): JsonResponse
    {
        $this->authorize('viewAny', DocumentTemplate::class);
        $this->assertMatterAccess($generatedDocument);

        $data = $request->validate([
            'status' => ['sometimes', Rule::in([
                'pending_review',
                'approved',
                'published',
                'archived',
                'draft',
            ])],
            'title' => ['sometimes', 'string', 'max:255'],
            'body' => ['sometimes', 'string'],
        ]);

        if (array_key_exists('title', $data) || array_key_exists('body', $data)) {
            $status = $generatedDocument->status instanceof GeneratedDocumentStatus
                ? $generatedDocument->status->value
                : (string) $generatedDocument->status;

            if ($status !== 'draft') {
                throw ValidationException::withMessages([
                    'body' => 'Only draft documents can be edited.',
                ]);
            }

            $generatedDocument = $this->generator->updateDraftContent(
                $generatedDocument,
                $data['title'] ?? $generatedDocument->title,
                $data['body'] ?? (string) $generatedDocument->body,
            );
        }

        if (array_key_exists('status', $data)) {
            $generatedDocument = $this->transitions->transition(
                $generatedDocument,
                GeneratedDocumentStatus::from($data['status']),
                TransitionContext::fromRequest($request->user()->id, 'generated_document.update')
            );
        }

        return response()->json([
            'data' => GeneratedDocumentResource::make(
                $generatedDocument->load([
                    'matter:id,title,matter_number,client_id',
                    'matter.client:id,name',
                    'template:id,name',
                    'generator:id,name',
                ])
            ),
        ]);
    }

    private function assertMatterAccess(GeneratedDocument $generatedDocument): void
    {
        $generatedDocument->loadMissing('matter');
        if ($generatedDocument->matter) {
            abort_unless(
                MatterAccess::canViewMatter(request()->user(), $generatedDocument->matter),
                403
            );
        }
    }
}
