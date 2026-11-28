<?php

namespace App\Domain\Matter\Enums;

enum MatterStatus: string
{
    case Open = 'open';
    case OnHold = 'on_hold';
    case Closed = 'closed';
}