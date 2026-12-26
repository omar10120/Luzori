<?php

namespace App\Business;

final class FeatureRegistry
{
    public const APPOINTMENTS = 'appointments';
    public const SERVICES = 'services';
    public const WORKERS = 'workers';
    public const PRODUCT_CATALOG = 'product_catalog';
    public const INVENTORY = 'inventory';
    public const SALES = 'sales';
    public const CAFE_ORDERS = 'cafe_orders';
    public const RESTAURANT_ORDERS = 'restaurant_orders';
    public const TABLES = 'tables';
    public const KITCHEN = 'kitchen';
    public const RETURNS = 'returns';

    public function sharedFeatures(): array
    {
        return [
            self::PRODUCT_CATALOG,
            self::INVENTORY,
            self::SALES,
        ];
    }
}
