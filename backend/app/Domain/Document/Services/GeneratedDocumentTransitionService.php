<?php

namespace App\Domain\Document\Services;

use App\Domain\Document\Enums\GeneratedDocumentStatus;
use App\Domain\Shared\Concerns\RecordsStateTransition;
use App\Domain\Shared\DTO\TransitionContext;
use App\Domain\Shared\Support\AssertTransition;
use App\Models\GeneratedDocument;

class GeneratedDocumentTransitionService
{
    use RecordsStateTransition;

    /** @var array<string, list<string>> */
    private const MAP = [
        'draft' => ['pending_review', 'archived'],
        'pending_review' => ['approved', 'draft', 'archived'],
        'approved' => ['published', 'archived'],
        'published' => ['archived'],
        'archived' => [],
    ];

    public function transition(GeneratedDocument $document, GeneratedDocumentStatus $to, TransitionContext $context): GeneratedDocument
    {
        $from = $this->current($document);

        if ($from === $to) {
            return $document;
        }

        AssertTransition::assert('generated_document', $from->value, $to->value, self::MAP);

        $document->update(['status' => $to->value]);
        $this->recordStateTransition($document, 'status', $from->value, $to->value, $context);

        return $document->fresh();
    }

    public function current(GeneratedDocument $document): GeneratedDocumentStatus
    {
        $raw = $document->status;

        return $raw instanceof GeneratedDocumentStatus
            ? $raw
            : GeneratedDocumentStatus::from((string) $raw);
    }
}