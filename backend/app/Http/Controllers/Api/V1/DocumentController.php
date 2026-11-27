<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Document\Services\DocumentScanTransitionService;
use App\Domain\Shared\DTO\TransitionContext;
use App\Http\Controllers\Controller;
use App\Http\Resources\DocumentResource;
use App\Http\Resources\DocumentVersionResource;
use App\Jobs\ScanDocumentJob;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Matter;
use App\Services\DocumentMalwareService;
use App\Services\DocumentStorageService;
use App\Support\DocumentCategories;
use App\Support\DocumentScanStatus;
use App\Support\DocumentUploadRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class DocumentController extends Controller
{
    public function __construct(
        private readonly DocumentStorageService $storage,
        private readonly DocumentMalwareService $malware,
        private readonly DocumentScanTransitionService $scanTransitions,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Document::class);

        $query = Document::query()
            ->with('uploader:id,name')
            ->withCount('versions')
            ->when($request->filled('matter_id'), fn ($q) => $q->where('matter_id', $request->integer('matter_id')))
            ->when($request->filled('client_id'), function ($q) use ($request) {
                $q->whereHas('matter', fn ($m) => $m->where('client_id', $request->integer('client_id')));
            })
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')))
            ->when($request->filled('scan_status'), function ($q) use ($request) {
                $status = $request->string('scan_status')->toString();
                if (in_array($status, DocumentScanStatus::ALL, true)) {
                    $q->where('scan_status', $status);
                }
            })
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search')->toString().'%';
                $q->where(function ($inner) use ($term) {
                    $inner->where('title', 'like', $term)
                        ->orWhere('original_filename', 'like', $term);
                });
            })
            ->orderByDesc('created_at');

        return DocumentResource::collection($query->paginate(30)->appends($request->query()));
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Document::class);

        $validated = $request->validate([
            'matter_id' => ['nullable', 'integer', 'exists:matters,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'category' => ['required', Rule::in(DocumentCategories::ALL)],
            'file' => ['required', 'file', 'max:'.(DocumentUploadRules::MAX_BYTES / 1024)],
        ]);

        $file = $request->file('file');
        $this->assertUploadFile($file);

        if (! empty($validated['matter_id'])) {
            Matter::query()->findOrFail($validated['matter_id']);
        }

        $chamberId = (int) app('current_chamber_id');
        $stored = $this->storage->storeForChamber($chamberId, $file);
        $scanStatus = $this->malware->initialUploadStatus($chamberId);

        $document = Document::create([
            'chamber_id' => $chamberId,
            'matter_id' => $validated['matter_id'] ?? null,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'category' => $validated['category'],
            'document_type' => $validated['category'],
            'file_path' => $stored['path'],
            'original_filename' => $stored['original_filename'],
            'mime_type' => $stored['mime_type'],
            'file_size' => $stored['file_size'],
            'scan_status' => $scanStatus,
            'uploaded_by' => $request->user()->id,
        ]);

        $version = DocumentVersion::create([
            'chamber_id' => $chamberId,
            'document_id' => $document->id,
            'version_number' => 1,
            'file_path' => $stored['path'],
            'mime_type' => $stored['mime_type'],
            'file_size' => $stored['file_size'],
            'original_filename' => $stored['original_filename'],
            'scan_status' => $scanStatus,
            'created_by' => $request->user()->id,
        ]);

        ScanDocumentJob::dispatch($document->id, $version->id);
        $document->refresh();

        return response()->json(['data' => DocumentResource::make($document->load('uploader'))], 201);
    }

    public function show(Document $document): JsonResponse
    {
        $this->authorize('view', $document);

        $document->load(['uploader:id,name', 'versions']);

        return response()->json([
            'data' => DocumentResource::make($document),
            'versions' => DocumentVersionResource::collection($document->versions),
        ]);
    }

    public function update(Request $request, Document $document): JsonResponse
    {
        $this->authorize('update', $document);

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'category' => ['sometimes', Rule::in(DocumentCategories::ALL)],
        ]);

        $document->update($validated);

        return response()->json(['data' => DocumentResource::make($document->fresh())]);
    }

    public function archive(Document $document): JsonResponse
    {
        $this->authorize('delete', $document);

        $document->delete();

        return response()->json(['message' => 'Document archived.']);
    }

    public function storeVersion(Request $request, Document $document): JsonResponse
    {
        $this->authorize('update', $document);

        $validated = $request->validate([
            'file' => ['required', 'file', 'max:'.(DocumentUploadRules::MAX_BYTES / 1024)],
        ]);

        $file = $request->file('file');
        $this->assertUploadFile($file);

        $chamberId = (int) app('current_chamber_id');
        $stored = $this->storage->storeForChamber($chamberId, $file);
        $scanStatus = $this->malware->initialUploadStatus($chamberId);

        $nextVersion = (int) $document->versions()->max('version_number') + 1;

        $version = DocumentVersion::create([
            'chamber_id' => $chamberId,
            'document_id' => $document->id,
            'version_number' => $nextVersion,
            'file_path' => $stored['path'],
            'mime_type' => $stored['mime_type'],
            'file_size' => $stored['file_size'],
            'original_filename' => $stored['original_filename'],
            'scan_status' => $scanStatus,
            'created_by' => $request->user()->id,
        ]);

        $document->update([
            'file_path' => $stored['path'],
            'original_filename' => $stored['original_filename'],
            'mime_type' => $stored['mime_type'],
            'file_size' => $stored['file_size'],
            'scan_status' => $scanStatus,
        ]);

        ScanDocumentJob::dispatch($document->id, $version->id);
        $version->refresh();
        $document->refresh();

        return response()->json(['data' => DocumentVersionResource::make($version)], 201);
    }

    public function rescan(Request $request, Document $document): JsonResponse
    {
        $this->authorize('manageQuarantine', $document);

        $latestVersion = $document->versions()->orderByDesc('version_number')->first();
        $context = TransitionContext::fromRequest($request->user()->id, 'document.rescan');

        $this->scanTransitions->requestRescan($document, $latestVersion, $context);

        if ($latestVersion) {
            ScanDocumentJob::dispatch($document->id, $latestVersion->id);
        } else {
            ScanDocumentJob::dispatch($document->id);
        }

        $document->refresh();

        return response()->json([
            'data' => DocumentResource::make($document->fresh()),
            'message' => 'Rescan queued.',
        ]);
    }

    public function download(Document $document)
    {
        $this->authorize('download', $document);

        return $this->storage->streamDownload($document->file_path, $document->original_filename);
    }

    public function downloadVersion(DocumentVersion $version)
    {
        $version->load('document');
        $this->authorize('download', $version->document);

        if ($this->malware->requiresCleanScan((int) $version->document->chamber_id)
            && (string) ($version->scan_status instanceof \BackedEnum ? $version->scan_status->value : $version->scan_status) !== DocumentScanStatus::CLEAN
            && ! $this->malware->canManageQuarantine(request()->user())) {
            abort(403, 'File is not available until malware scan completes.');
        }

        $versionScan = (string) ($version->scan_status instanceof \BackedEnum ? $version->scan_status->value : $version->scan_status);
        if ($versionScan === DocumentScanStatus::INFECTED) {
            abort(403, 'Infected files cannot be downloaded.');
        }

        return $this->storage->streamDownload($version->file_path, $version->original_filename);
    }

    public function preview(Document $document): JsonResponse
    {
        $this->authorize('view', $document);

        $fileMeta = null;
        if ($this->malware->canDownloadBytes(request()->user(), $document)) {
            $fileMeta = $this->storage->previewMeta($document->file_path);
        }

        return response()->json([
            'data' => [
                'document' => DocumentResource::make($document),
                'file' => $fileMeta,
            ],
        ]);
    }

    protected function assertUploadFile($file): void
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: '');

        if (! in_array($extension, DocumentUploadRules::ALLOWED_EXTENSIONS, true)) {
            abort(422, 'File type not allowed.');
        }

        $mime = $file->getMimeType();
        if ($mime && ! in_array($mime, DocumentUploadRules::ALLOWED_MIMES, true)) {
            abort(422, 'MIME type not allowed.');
        }
    }
}