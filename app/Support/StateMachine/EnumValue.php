<?php

namespace App\Support\StateMachine;

use BackedEnum;

final class EnumValue
{
    public static function stringify(mixed $value): mixed
    {
        return $value instanceof BackedEnum ? $value->value : $value;
    }
}