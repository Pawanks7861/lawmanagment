<?php

namespace App\Support;

final class Money
{
    public const SCALE = 2;

    public static function normalize(?string $amount): string
    {
        if ($amount === null || $amount === '') {
            return self::zero();
        }

        $normalized = trim($amount);
        if (! is_numeric($normalized)) {
            throw new \InvalidArgumentException('Invalid monetary amount.');
        }

        return bcadd($normalized, '0', self::SCALE);
    }

    public static function zero(): string
    {
        return bcmul('0', '1', self::SCALE);
    }

    public static function add(string ...$amounts): string
    {
        $total = self::zero();
        foreach ($amounts as $amount) {
            $total = bcadd($total, self::normalize($amount), self::SCALE);
        }

        return $total;
    }

    public static function subtract(string $left, string $right): string
    {
        return bcsub(self::normalize($left), self::normalize($right), self::SCALE);
    }

    public static function multiply(string $left, string $right): string
    {
        return bcmul(self::normalize($left), self::normalize($right), self::SCALE);
    }

    public static function compare(string $left, string $right): int
    {
        return bccomp(self::normalize($left), self::normalize($right), self::SCALE);
    }

    public static function isPositive(string $amount): bool
    {
        return self::compare($amount, self::zero()) > 0;
    }

    public static function min(string $left, string $right): string
    {
        return self::compare($left, $right) <= 0 ? self::normalize($left) : self::normalize($right);
    }

    public static function percentOf(string $amount, string $ratePercent): string
    {
        $factor = bcdiv(self::normalize($ratePercent), '100', self::SCALE + 2);

        return bcmul(self::normalize($amount), $factor, self::SCALE);
    }
}