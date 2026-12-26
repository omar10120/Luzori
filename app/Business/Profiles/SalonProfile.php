<?php

namespace App\Business\Profiles;

use App\Business\BusinessProfile;
use App\Business\FeatureRegistry;

final class SalonProfile implements BusinessProfile
{
    public function key(): string
    {
        return 'salon';
    }

    public function label(): string
    {
        return 'Salon';
    }

    public function features(): array
    {
        return [
            FeatureRegistry::APPOINTMENTS,
            FeatureRegistry::SERVICES,
            FeatureRegistry::WORKERS,
            FeatureRegistry::PRODUCT_CATALOG,
            FeatureRegistry::INVENTORY,
            FeatureRegistry::SALES,
        ];
    }

    public function hasFeature(string $feature): bool
    {
        return in_array($feature, $this->features(), true);
    }
}
