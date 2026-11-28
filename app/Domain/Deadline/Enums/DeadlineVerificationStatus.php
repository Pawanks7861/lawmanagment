<?php

namespace App\Domain\Deadline\Enums;

enum DeadlineVerificationStatus: string
{
    case Unverified = 'unverified';
    case Verified = 'verified';
    case Disputed = 'disputed';
}