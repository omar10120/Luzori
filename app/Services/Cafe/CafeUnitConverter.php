<?php

namespace App\Services\Cafe;

use App\Support\CafeQuantity;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CafeUnitConverter
{
    public function factor(string $fromUnit, string $toUnit): float
    {
        $from = strtolower(trim($fromUnit));
        $to = strtolower(trim($toUnit));

        if ($from === '' || $to === '') {
            throw new RuntimeException(__('field.cafe_unit_required'));
        }

        if ($from === $to) {
            return 1.0;
        }

        $row = DB::table('cafe_unit_conversions')
            ->where('from_unit', $from)
            ->where('to_unit', $to)
            ->first();

        if (!$row) {
            throw new RuntimeException(__('field.cafe_unit_conversion_missing', [
                'from' => $from,
                'to' => $to,
            ]));
        }

        return (float) $row->factor;
    }

    public function convert(float $quantity, string $fromUnit, string $toUnit): array
    {
        $factor = $this->factor($fromUnit, $toUnit);

        return [
            'factor' => $factor,
            'quantity' => CafeQuantity::convert($quantity, $factor),
        ];
    }
}
