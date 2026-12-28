<?php

namespace App\Support;

class CafeQuantity
{
    public const SCALE = 3;

    public static function normalize(float|int|string|null $qty): string
    {
        return number_format((float) $qty, self::SCALE, '.', '');
    }

    public static function of(float|int|string|null $qty): float
    {
        return round((float) $qty, self::SCALE, PHP_ROUND_HALF_UP);
    }

    public static function convert(float $qty, float $factor): float
    {
        return self::of($qty * $factor);
    }

    public static function compare(float $left, float $right): int
    {
        return self::of($left) <=> self::of($right);
    }

    public static function isPositive(float $qty): bool
    {
        return self::of($qty) > 0;
    }
}
