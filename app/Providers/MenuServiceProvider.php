<?php

namespace App\Providers;

use App\Business\BusinessProfileResolver;
use Illuminate\Support\ServiceProvider;

class MenuServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        if (str_contains(url()->current(), 'admin')) {
            $verticalMenuJson = file_get_contents(base_path('resources/menu/adminMenu.json'));
        } else {
            $verticalMenuJson = file_get_contents(base_path('resources/menu/centerUserMenu.json'));
        }
        
        $verticalMenuData = json_decode($verticalMenuJson);

        if (!app()->runningInConsole()
            && !str_contains(url()->current(), 'admin')
            && isset($verticalMenuData->menu)) {
            try {
                $profile = app(BusinessProfileResolver::class)->resolveCurrentCenter();
                $verticalMenuData->menu = $this->filterMenuByFeatures($verticalMenuData->menu, $profile);
            } catch (\Throwable) {
                // Menu rendering must remain available while the central DB is unavailable.
            }
        }

        view()->share('menuData', [$verticalMenuData]);
    }

    private function filterMenuByFeatures(array $items, $profile): array
    {
        $filtered = [];

        foreach ($items as $item) {
            $requiredFeatures = $item->features ?? null;
            if (is_array($requiredFeatures) && count($requiredFeatures) > 0) {
                $allowed = false;
                foreach ($requiredFeatures as $feature) {
                    if ($profile->hasFeature((string) $feature)) {
                        $allowed = true;
                        break;
                    }
                }
                if (!$allowed) {
                    continue;
                }
            }

            if (isset($item->submenu) && is_array($item->submenu)) {
                $item->submenu = $this->filterMenuByFeatures($item->submenu, $profile);
            }

            $filtered[] = $item;
        }

        return $filtered;
    }
}
