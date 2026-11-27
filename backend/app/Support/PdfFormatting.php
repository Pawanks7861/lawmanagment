<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

final class PdfFormatting
{
    public const TIMEZONE = 'Asia/Kolkata';

    public static function inr(?string $amount): string
    {
        $value = $amount === null || $amount === '' ? 0.0 : (float) $amount;

        return '₹'.number_format($value, 2, '.', ',');
    }

    public static function date(?CarbonInterface $value, string $format = 'd M Y'): string
    {
        if (! $value) {
            return '—';
        }

        return $value->copy()->timezone(self::TIMEZONE)->format($format);
    }

    public static function datetime(?CarbonInterface $value, string $format = 'd M Y, h:i A'): string
    {
        if (! $value) {
            return '—';
        }

        return $value->copy()->timezone(self::TIMEZONE)->format($format);
    }

    public static function nowLabel(): string
    {
        return Carbon::now(self::TIMEZONE)->format('d M Y, h:i A').' IST';
    }
}