<?php

namespace App\Domain\Document\Enums;

enum GeneratedDocumentStatus: string
{
    case Draft = 'draft';
    case PendingReview = 'pending_review';
    case Approved = 'approved';
    case Published = 'published';
    case Archived = 'archived';
}