<?php

namespace App\Business\Profiles;

use App\Business\BusinessProfile;
use App\Business\FeatureRegistry;

final class CafeProfile implements BusinessProfile
{
    public function key(): string
    {
        return 'cafe';
    }

    public function label(): string
    {
        return 'Coffee Shop';
    }

    public function features(): array
    {
        return [
            FeatureRegistry::PRODUCT_CATALOG,
            FeatureRegistry::INVENTORY,
            FeatureRegistry::SALES,
            FeatureRegistry::CAFE_ORDERS,
            FeatureRegistry::KITCHEN,
        ];
    }

    public function hasFeature(string $feature): bool
    {
        return in_array($feature, $this->features(), true);
    }
}
