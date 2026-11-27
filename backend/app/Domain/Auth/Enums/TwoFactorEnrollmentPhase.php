<?php

namespace App\Domain\Auth\Enums;

enum TwoFactorEnrollmentPhase: string
{
    case Disabled = 'disabled';
    case PendingSetup = 'pending_setup';
    case Enabled = 'enabled';
}