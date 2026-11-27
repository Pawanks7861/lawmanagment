<?php

namespace App\Domain\Document\Services;

use App\Domain\Document\Enums\DocumentScanStatus as ScanStatus;
use App\Domain\Shared\Concerns\RecordsStateTransition;
use App\Domain\Shared\DTO\TransitionContext;
use App\Domain\Shared\Support\AssertTransition;
use App\Models\Document;
use App\Models\DocumentVersion;
use Illuminate\Support\Facades\DB;

class DocumentScanTransitionService
{
    use RecordsStateTransition;

  /** @var array<string, list<string>> */
    private const MAP = [
        'pending' => ['scanning'],
        'scanning' => ['clean', 'infected', 'scan_failed', 'skipped', 'pending'],
        'scan_failed' => ['pending'],
        'infected' => ['pending'],
        'clean' => ['pending'],
        'skipped' => [],
    ];

    public function setInitialStatus(Document $document, ?DocumentVersion $version, ScanStatus $status, TransitionContext $context): void
    {
        $this->apply($document, $version, null, $status, $context);
    }

    public function markScanning(Document $document, ?DocumentVersion $version, TransitionContext $context): void
    {
        DB::transaction(function () use ($document, $version, $context) {
            $locked = Document::withoutGlobalScopes()->lockForUpdate()->find($document->id);
            if (! $locked) {
                return;
            }

            $current = $this->currentStatus($locked);
            AssertTransition::assert('document_scan', $current->value, ScanStatus::Scanning->value, self::MAP);

            $this->persist($locked, $version, $current, ScanStatus::Scanning, $context);
        });
    }

    public function applyScanResult(
        Document $document,
        ?DocumentVersion $version,
        ScanStatus $result,
        TransitionContext $context,
        ?int $expectedVersionId = null,
    ): void {
        DB::transaction(function () use ($document, $version, $result, $context, $expectedVersionId) {
            $locked = Document::withoutGlobalScopes()->lockForUpdate()->find($document->id);
            if (! $locked) {
                return;
            }

            if ($expectedVersionId !== null) {
                $latestId = (int) $locked->versions()->max('id');
                if ($latestId !== $expectedVersionId) {
                    return;
                }
            }

            $current = $this->currentStatus($locked);
            if ($current !== ScanStatus::Scanning) {
                return;
            }

            AssertTransition::assert('document_scan', $current->value, $result->value, self::MAP);

            $this->persist($locked, $version, $current, $result, $context);
        });
    }

    public function requestRescan(Document $document, ?DocumentVersion $version, TransitionContext $context): Document
    {
        return DB::transaction(function () use ($document, $version, $context) {
            $locked = Document::withoutGlobalScopes()->lockForUpdate()->findOrFail($document->id);
            $current = $this->currentStatus($locked);

            AssertTransition::assert('document_scan', $current->value, ScanStatus::Pending->value, self::MAP);

            $this->persist($locked, $version, $current, ScanStatus::Pending, $context);

            return $locked->fresh();
        });
    }

    private function apply(
        Document $document,
        ?DocumentVersion $version,
        ?ScanStatus $from,
        ScanStatus $to,
        TransitionContext $context,
    ): void {
        if ($from !== null) {
            AssertTransition::assert('document_scan', $from->value, $to->value, self::MAP);
        }

        $this->persist($document, $version, $from, $to, $context);
    }

    private function persist(
        Document $document,
        ?DocumentVersion $version,
        ?ScanStatus $from,
        ScanStatus $to,
        TransitionContext $context,
    ): void {
        $document->update(['scan_status' => $to->value]);

        if ($version) {
            $version->update(['scan_status' => $to->value]);
        }

        if ($from !== null && $from !== $to) {
            $this->recordStateTransition($document, 'scan_status', $from->value, $to->value, $context);
        }
    }

    private function currentStatus(Document $document): ScanStatus
    {
        $raw = $document->scan_status;

        return $raw instanceof ScanStatus
            ? $raw
            : ScanStatus::from((string) $raw);
    }
}