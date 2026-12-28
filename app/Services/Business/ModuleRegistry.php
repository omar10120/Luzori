<?php

namespace App\Services\Business;

class ModuleRegistry
{
    public function __construct(private BusinessProfileResolver $resolver)
    {
    }

    public function enabled(string $module, $request = null): bool
    {
        $profile = $this->resolver->profile($request);
        $modules = $profile['modules'] ?? [];

        return in_array($module, $modules, true);
    }

    public function enabledModules($request = null): array
    {
        return $this->resolver->profile($request)['modules'] ?? [];
    }

    public function isAvailableType(string $type): bool
    {
        return (bool) config('business_profiles.profiles.' . $type . '.available', false);
    }

    public function selectableTypes(): array
    {
        return config('business_profiles.selectable', ['salon']);
    }
}
