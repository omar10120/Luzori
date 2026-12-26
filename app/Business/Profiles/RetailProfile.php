<?php

namespace App\Business\Profiles;

use App\Business\BusinessProfile;
use App\Business\FeatureRegistry;

final class RetailProfile implements BusinessProfile
{
    public function key(): string
    {
        return 'retail';
    }

    public function label(): string
    {
        return 'Retail Store';
    }

    public function features(): array
    {
        return [
            FeatureRegistry::PRODUCT_CATALOG,
            FeatureRegistry::INVENTORY,
            FeatureRegistry::SALES,
            FeatureRegistry::RETURNS,
        ];
    }

    public function hasFeature(string $feature): bool
    {
        return in_array($feature, $this->features(), true);
    }
}
