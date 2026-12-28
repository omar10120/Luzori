<?php

namespace App\Providers;

use App\Services\Business\ModuleRegistry;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class MenuServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (str_contains(url()->current(), 'admin')) {
            $verticalMenuJson = file_get_contents(base_path('resources/menu/adminMenu.json'));
            $verticalMenuData = json_decode($verticalMenuJson);
            view()->share('menuData', [$verticalMenuData]);

            return;
        }

        $verticalMenuJson = file_get_contents(base_path('resources/menu/centerUserMenu.json'));
        $verticalMenuData = json_decode($verticalMenuJson);
        view()->share('menuData', [$verticalMenuData]);

        View::composer([
            'layouts.sections.menu.verticalMenu',
            'layouts.sections.menu.horizontalMenu',
            'layouts.sections.menu.submenu',
        ], function ($view) {
            $menuData = $view->offsetExists('menuData') ? $view->getData()['menuData'] : view()->shared('menuData');
            if (empty($menuData[0]->menu) || str_contains(url()->current(), 'admin')) {
                return;
            }

            $filtered = $this->filterMenuItems($menuData[0]->menu);
            $menuData[0]->menu = $filtered;
            $view->with('menuData', $menuData);
            view()->share('menuData', $menuData);
        });
    }

    private function filterMenuItems(array $items): array
    {
        $registry = app(ModuleRegistry::class);
        $user = auth('center_user')->user();
        $filtered = [];

        foreach ($items as $item) {
            if (isset($item->menuHeader)) {
                $filtered[] = $item;
                continue;
            }

            if (!empty($item->modules)) {
                $allowed = true;
                foreach ((array) $item->modules as $module) {
                    if (!$registry->enabled($module)) {
                        $allowed = false;
                        break;
                    }
                }
                if (!$allowed) {
                    continue;
                }
            }

            if ($user && !empty($item->permissions)) {
                $hasPermission = false;
                foreach ((array) $item->permissions as $permission) {
                    if ($user->can($permission, 'center_api')) {
                        $hasPermission = true;
                        break;
                    }
                }
                if (!$hasPermission) {
                    continue;
                }
            }

            if (!empty($item->submenu) && is_array($item->submenu)) {
                $item->submenu = $this->filterMenuItems($item->submenu);
                if (count($item->submenu) === 0) {
                    continue;
                }
            }

            $filtered[] = $item;
        }

        return $filtered;
    }
}
