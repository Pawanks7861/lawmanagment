<?php

namespace App\Support\StateMachine;

use App\Domain\Document\Enums\DocumentScanStatus;
use App\Domain\Finance\Enums\InvoiceStatus;
use App\Domain\Hearing\Enums\HearingStatus;
use App\Domain\Document\Enums\GeneratedDocumentStatus;
use App\Models\Document;
use App\Models\GeneratedDocument;
use App\Models\Hearing;
use App\Models\Invoice;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

final class ResourceAvailableActions
{
    /** @return list<string> */
    public static function forInvoice(Invoice $invoice, ?User $user): array
    {
        if ($user === null) {
            return [];
        }

        $status = $invoice->status instanceof InvoiceStatus
            ? $invoice->status
            : InvoiceStatus::from((string) $invoice->status);

        $actions = [];
        if ($status === InvoiceStatus::Draft && Gate::forUser($user)->allows('finalize', $invoice)) {
            $actions[] = 'finalize';
        }
        if ($status !== InvoiceStatus::Void
            && $status !== InvoiceStatus::Paid
            && Gate::forUser($user)->allows('void', $invoice)) {
            $actions[] = 'void';
        }

        return $actions;
    }

    /** @return list<string> */
    public static function forHearing(Hearing $hearing, ?User $user): array
    {
        if ($user === null) {
            return [];
        }

        $status = $hearing->status instanceof HearingStatus
            ? $hearing->status
            : HearingStatus::from((string) $hearing->status);

        $actions = [];
        if ($status === HearingStatus::Scheduled) {
            if (Gate::forUser($user)->allows('complete', $hearing)) {
                $actions[] = 'complete';
            }
            if (Gate::forUser($user)->allows('update', $hearing)) {
                $actions[] = 'adjourn';
                $actions[] = 'cancel';
            }
        }

        return $actions;
    }

    /** @return list<string> */
    public static function forTask(Task $task, ?User $user): array
    {
        if ($user === null || ! Gate::forUser($user)->allows('update', $task)) {
            return [];
        }

        $current = (string) ($task->status instanceof \BackedEnum ? $task->status->value : $task->status);

        $map = [
            'pending' => ['in_progress', 'blocked', 'completed', 'cancelled'],
            'in_progress' => ['blocked', 'completed', 'cancelled', 'pending'],
            'blocked' => ['in_progress', 'cancelled'],
            'completed' => [],
            'cancelled' => [],
        ];

        return $map[$current] ?? [];
    }

    /** @return list<string> */
    public static function forDocument(Document $document, ?User $user): array
    {
        if ($user === null) {
            return [];
        }

        $status = $document->scan_status instanceof DocumentScanStatus
            ? $document->scan_status
            : DocumentScanStatus::from((string) $document->scan_status);

        $actions = [];
        if (Gate::forUser($user)->allows('manageQuarantine', $document)
            && in_array($status, [
                DocumentScanStatus::Infected,
                DocumentScanStatus::ScanFailed,
                DocumentScanStatus::Clean,
            ], true)) {
            $actions[] = 'rescan';
        }

        return $actions;
    }

    /** @return list<string> */
    public static function forGeneratedDocument(GeneratedDocument $document, ?User $user): array
    {
        if ($user === null) {
            return [];
        }

        $status = $document->status instanceof GeneratedDocumentStatus
            ? $document->status
            : GeneratedDocumentStatus::from((string) $document->status);

        $map = [
            GeneratedDocumentStatus::Draft->value => ['pending_review', 'archived'],
            GeneratedDocumentStatus::PendingReview->value => ['approved', 'draft', 'archived'],
            GeneratedDocumentStatus::Approved->value => ['published', 'archived'],
            GeneratedDocumentStatus::Published->value => ['archived'],
            GeneratedDocumentStatus::Archived->value => [],
        ];

        return $map[$status->value] ?? [];
    }
}