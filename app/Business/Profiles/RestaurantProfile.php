<?php

namespace App\Business\Profiles;

use App\Business\BusinessProfile;
use App\Business\FeatureRegistry;

final class RestaurantProfile implements BusinessProfile
{
    public function key(): string
    {
        return 'restaurant';
    }

    public function label(): string
    {
        return 'Restaurant';
    }

    public function features(): array
    {
        return [
            FeatureRegistry::PRODUCT_CATALOG,
            FeatureRegistry::INVENTORY,
            FeatureRegistry::SALES,
            FeatureRegistry::RESTAURANT_ORDERS,
            FeatureRegistry::TABLES,
            FeatureRegistry::KITCHEN,
        ];
    }

    public function hasFeature(string $feature): bool
    {
        return in_array($feature, $this->features(), true);
    }
}
