<?php

namespace App\Jobs;

use App\Domain\Document\Enums\DocumentScanStatus as ScanStatus;
use App\Domain\Document\Services\DocumentScanTransitionService;
use App\Domain\Shared\DTO\TransitionContext;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Services\Malware\MalwareScannerInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class ScanDocumentJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly int $documentId,
        public readonly ?int $versionId = null,
    ) {}

    public function handle(
        MalwareScannerInterface $scanner,
        DocumentScanTransitionService $transitions,
    ): void {
        $document = Document::withoutGlobalScopes()->find($this->documentId);
        if (! $document) {
            return;
        }

        app()->instance('current_chamber_id', $document->chamber_id);

        $version = null;
        if ($this->versionId !== null) {
            $version = DocumentVersion::withoutGlobalScopes()
                ->where('document_id', $document->id)
                ->where('id', $this->versionId)
                ->first();
        }

        $stale = false;
        DB::transaction(function () use ($document, $version, $transitions, &$stale) {
            $locked = Document::withoutGlobalScopes()->lockForUpdate()->find($document->id);
            if (! $locked) {
                $stale = true;

                return;
            }

            if ($this->versionId !== null) {
                $latestId = (int) $locked->versions()->max('id');
                if ($latestId !== $this->versionId) {
                    $stale = true;

                    return;
                }
            }

            $transitions->markScanning(
                $locked,
                $version,
                new TransitionContext(source: 'scan_document_job')
            );
        });

        if ($stale) {
            return;
        }

        $path = $version?->file_path ?? $document->file_path;
        $result = $scanner->scanFile($path, (int) $document->chamber_id);

        $target = ScanStatus::from($result->status);

        $transitions->applyScanResult(
            $document,
            $version,
            $target,
            new TransitionContext(source: 'scan_document_job'),
            $this->versionId,
        );
    }
}