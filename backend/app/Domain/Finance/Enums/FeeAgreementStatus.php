<?php

namespace App\Domain\Finance\Enums;

enum FeeAgreementStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Completed = 'completed';
    case Terminated = 'terminated';
}