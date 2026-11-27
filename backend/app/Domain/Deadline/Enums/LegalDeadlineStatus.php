<?php

namespace App\Domain\Deadline\Enums;

enum LegalDeadlineStatus: string
{
    case Pending = 'pending';
    case Met = 'met';
    case Missed = 'missed';
    case Cancelled = 'cancelled';
}