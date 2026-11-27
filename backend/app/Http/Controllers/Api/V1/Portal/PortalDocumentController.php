<?php

namespace App\Http\Controllers\Api\V1\Portal;

use App\Http\Controllers\Controller;
use App\Http\Resources\DocumentResource;
use App\Jobs\ScanDocumentJob;
use App\Models\Document;
use App\Services\ClientPortalService;
use App\Services\DocumentMalwareService;
use App\Services\DocumentStorageService;
use App\Support\DocumentScanStatus;
use App\Support\DocumentUploadRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PortalDocumentController extends Controller
{
    public function __construct(
        private readonly ClientPortalService $portal,
        private readonly DocumentStorageService $storage,
        private readonly DocumentMalwareService $malware,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        if ($request->filled('matter_id') && ! $this->portal->hasMatterAccess($request->user(), $request->integer('matter_id'))) {
            abort(404);
        }

        $query = Document::query()
            ->whereHas('shares', function ($q) use ($request) {
                $q->where('shared_with_user_id', $request->user()->id)
                    ->where(function ($inner) {
                        $inner->whereNull('expires_at')->orWhere('expires_at', '>', now());
                    });
            })
            ->when($request->filled('matter_id'), fn ($q) => $q->where('matter_id', $request->integer('matter_id')))
            ->orderByDesc('created_at');

        return DocumentResource::collection($query->paginate(30));
    }

    public function download(Request $request, Document $document)
    {
        if (! $this->portal->canAccessDocument($request->user(), $document)) {
            abort(403);
        }

        $scan = (string) ($document->scan_status instanceof \BackedEnum
            ? $document->scan_status->value
            : $document->scan_status);

        if ($scan !== DocumentScanStatus::CLEAN) {
            abort(403, 'File is not available until malware scan completes.');
        }

        return $this->storage->streamDownload($document->file_path, $document->original_filename);
    }

    public function uploadRequested(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'matter_id' => ['required', 'integer', 'exists:matters,id'],
            'title' => ['required', 'string', 'max:255'],
            'file' => ['required', 'file', 'max:'.(DocumentUploadRules::MAX_BYTES / 1024)],
        ]);

        if (! $this->portal->hasMatterAccess($request->user(), $validated['matter_id'])) {
            abort(404);
        }

        $file = $request->file('file');
        $chamberId = (int) $request->user()->current_chamber_id;
        $stored = $this->storage->storeForChamber($chamberId, $file, 'client-uploads');
        $scanStatus = $this->malware->initialUploadStatus($chamberId);

        $document = Document::create([
            'chamber_id' => $chamberId,
            'matter_id' => $validated['matter_id'],
            'title' => $validated['title'],
            'category' => 'client_documents',
            'document_type' => 'client_documents',
            'file_path' => $stored['path'],
            'original_filename' => $stored['original_filename'],
            'mime_type' => $stored['mime_type'],
            'file_size' => $stored['file_size'],
            'scan_status' => $scanStatus,
            'uploaded_by' => $request->user()->id,
        ]);

        ScanDocumentJob::dispatch($document->id);
        $document->refresh();

        return response()->json([
            'data' => DocumentResource::make($document),
            'message' => 'Upload received. Chamber team will review before sharing further.',
        ], 201);
    }
}