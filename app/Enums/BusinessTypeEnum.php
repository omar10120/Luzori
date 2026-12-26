<?php

namespace App\Enums;

enum BusinessTypeEnum: string
{
    case SALON = 'salon';
    case CAFE = 'cafe';
    case RESTAURANT = 'restaurant';
    case RETAIL = 'retail';

    public function label(): string
    {
        return match ($this) {
            self::SALON => 'Salon',
            self::CAFE => 'Coffee Shop',
            self::RESTAURANT => 'Restaurant',
            self::RETAIL => 'Retail Store',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
