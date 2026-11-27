<?php

namespace App\Domain\Portal\Enums;

enum ClientUpdateStatus: string
{
    case Draft = 'draft';
    case PendingReview = 'pending_review';
    case Approved = 'approved';
    case Published = 'published';
    case Withdrawn = 'withdrawn';
}