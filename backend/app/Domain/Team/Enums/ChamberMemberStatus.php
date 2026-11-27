<?php

namespace App\Domain\Team\Enums;

enum ChamberMemberStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Pending = 'pending';
}