<?php

namespace App\Business;

use App\Business\Profiles\CafeProfile;
use App\Business\Profiles\RestaurantProfile;
use App\Business\Profiles\RetailProfile;
use App\Business\Profiles\SalonProfile;
use App\Enums\BusinessTypeEnum;
use App\Models\Center;
use App\Services\CenterLookup;
use Illuminate\Support\Facades\Config;

final class BusinessProfileResolver
{
    public function resolve(string|BusinessTypeEnum|null $businessType): BusinessProfile
    {
        $key = $businessType instanceof BusinessTypeEnum
            ? $businessType->value
            : (string) ($businessType ?: BusinessTypeEnum::SALON->value);

        return match ($key) {
            BusinessTypeEnum::CAFE->value => new CafeProfile(),
            BusinessTypeEnum::RESTAURANT->value => new RestaurantProfile(),
            BusinessTypeEnum::RETAIL->value => new RetailProfile(),
            default => new SalonProfile(),
        };
    }

    public function resolveCenter(?Center $center): BusinessProfile
    {
        return $this->resolve($center?->business_type);
    }

    public function resolveCurrentCenter(): BusinessProfile
    {
        $center = null;

        $database = Config::get('database.connections.mysql.database');
        if ($database) {
            $center = CenterLookup::byDatabase($database);
        }

        if (!$center && session()->has('active_center_domain')) {
            $center = CenterLookup::byDomain(session('active_center_domain'));
        }

        return $this->resolveCenter($center);
    }
}
