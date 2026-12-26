<?php

namespace App\Business;

interface BusinessProfile
{
    public function key(): string;

    public function label(): string;

    public function features(): array;

    public function hasFeature(string $feature): bool;
}
