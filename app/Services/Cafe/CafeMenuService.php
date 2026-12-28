<?php

namespace App\Services\Cafe;

use App\Models\CafeBranchMenuSetting;
use App\Models\CafeBranchModifierSetting;
use App\Models\CafeBranchVariantSetting;
use App\Models\CafeCategory;
use App\Models\CafeMenuItem;
use App\Models\CafeModifier;
use App\Models\CafeModifierGroup;
use App\Models\CafeMenuVariant;
use App\Services\BranchInventoryService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CafeMenuService
{
    public function __construct(
        private CafeRecipeResolver $recipes,
        private BranchInventoryService $inventory
    ) {
    }

    public function saveCategory(array $data, ?int $id = null): CafeCategory
    {
        return DB::transaction(function () use ($data, $id) {
            $category = $id ? CafeCategory::query()->findOrFail($id) : new CafeCategory();
            $category->fill([
                'display_order' => (int) ($data['display_order'] ?? 0),
                'is_active' => (bool) ($data['is_active'] ?? true),
            ])->save();

            foreach (['en', 'ar'] as $locale) {
                $name = trim((string) ($data['name_' . $locale] ?? ''));
                if ($name === '') {
                    continue;
                }
                $category->translations()->updateOrCreate(
                    ['locale' => $locale],
                    ['name' => $name]
                );
            }

            return $category->load('translations');
        });
    }

    public function saveMenuItem(array $data, ?int $id = null): CafeMenuItem
    {
        return DB::transaction(function () use ($data, $id) {
            $item = $id ? CafeMenuItem::query()->findOrFail($id) : new CafeMenuItem();
            $item->fill([
                'category_id' => (int) $data['category_id'],
                'sku' => $data['sku'] ?? null,
                'base_price' => (float) ($data['base_price'] ?? 0),
                'tax_mode' => $data['tax_mode'] ?? 'inclusive',
                'prep_seconds' => (int) ($data['prep_seconds'] ?? 180),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'is_available' => (bool) ($data['is_available'] ?? true),
                'display_order' => (int) ($data['display_order'] ?? 0),
            ])->save();

            foreach (['en', 'ar'] as $locale) {
                $name = trim((string) ($data['name_' . $locale] ?? ''));
                if ($name === '') {
                    continue;
                }
                $item->translations()->updateOrCreate(
                    ['locale' => $locale],
                    [
                        'name' => $name,
                        'description' => $data['description_' . $locale] ?? null,
                    ]
                );
            }

            $item->modifierGroups()->sync(array_map('intval', $data['modifier_group_ids'] ?? []));
            $item->stations()->sync(array_map('intval', $data['station_ids'] ?? []));

            if (!empty($data['image']) && method_exists($item, 'addMedia')) {
                $item->clearMediaCollection(class_basename($item));
                $item->addMedia($data['image'])->toMediaCollection(class_basename($item));
            }

            return $item->fresh(['translations', 'variants', 'modifierGroups', 'stations']);
        });
    }

    public function saveVariant(int $menuItemId, array $data, ?int $id = null): CafeMenuVariant
    {
        $variant = $id
            ? CafeMenuVariant::query()->where('menu_item_id', $menuItemId)->findOrFail($id)
            : new CafeMenuVariant(['menu_item_id' => $menuItemId]);

        $variant->fill([
            'code' => $data['code'],
            'price' => (float) $data['price'],
            'is_available' => (bool) ($data['is_available'] ?? true),
            'prep_seconds' => $data['prep_seconds'] ?? null,
            'display_order' => (int) ($data['display_order'] ?? 0),
        ])->save();

        return $variant;
    }

    public function saveModifierGroup(array $data, ?int $id = null): CafeModifierGroup
    {
        return DB::transaction(function () use ($data, $id) {
            $group = $id ? CafeModifierGroup::query()->findOrFail($id) : new CafeModifierGroup();
            $group->fill([
                'min_select' => (int) ($data['min_select'] ?? 0),
                'max_select' => (int) ($data['max_select'] ?? 1),
                'is_required' => (bool) ($data['is_required'] ?? false),
                'is_active' => (bool) ($data['is_active'] ?? true),
            ])->save();

            foreach (['en', 'ar'] as $locale) {
                $name = trim((string) ($data['name_' . $locale] ?? ''));
                if ($name === '') {
                    continue;
                }
                $group->translations()->updateOrCreate(['locale' => $locale], ['name' => $name]);
            }

            return $group->load(['translations', 'modifiers.translations']);
        });
    }

    public function saveModifier(int $groupId, array $data, ?int $id = null): CafeModifier
    {
        return DB::transaction(function () use ($groupId, $data, $id) {
            $modifier = $id
                ? CafeModifier::query()->where('group_id', $groupId)->findOrFail($id)
                : new CafeModifier(['group_id' => $groupId]);
            $modifier->fill([
                'price' => (float) ($data['price'] ?? 0),
                'is_available' => (bool) ($data['is_available'] ?? true),
                'display_order' => (int) ($data['display_order'] ?? 0),
            ])->save();

            foreach (['en', 'ar'] as $locale) {
                $name = trim((string) ($data['name_' . $locale] ?? ''));
                if ($name === '') {
                    continue;
                }
                $modifier->translations()->updateOrCreate(['locale' => $locale], ['name' => $name]);
            }

            return $modifier->load('translations');
        });
    }

    public function saveBranchMenuSetting(int $branchId, int $menuItemId, array $data): CafeBranchMenuSetting
    {
        return CafeBranchMenuSetting::query()->updateOrCreate(
            ['branch_id' => $branchId, 'menu_item_id' => $menuItemId],
            [
                'selling_price' => $data['selling_price'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
                'is_available' => (bool) ($data['is_available'] ?? true),
                'suspended_until' => $data['suspended_until'] ?? null,
            ]
        );
    }

    public function catalogForBranch(int $branchId): array
    {
        $categories = CafeCategory::query()
            ->with(['translations', 'menuItems' => function ($q) {
                $q->where('is_active', true)->with([
                    'translations',
                    'variants',
                    'modifierGroups.translations',
                    'modifierGroups.modifiers.translations',
                    'branchSettings',
                ])->orderBy('display_order');
            }])
            ->where('is_active', true)
            ->orderBy('display_order')
            ->get();

        return $categories->map(function (CafeCategory $category) use ($branchId) {
            $items = $category->menuItems->map(function (CafeMenuItem $item) use ($branchId) {
                $setting = $item->branchSettings->firstWhere('branch_id', $branchId);
                $available = $this->itemSellable($item, $setting, $branchId);

                return [
                    'id' => $item->id,
                    'name' => $item->localizedName(),
                    'description' => $item->localizedDescription(),
                    'price' => $this->itemPrice($item, $setting),
                    'image' => $item->image ?? null,
                    'is_available' => $available,
                    'variants' => $item->variants->map(function (CafeMenuVariant $variant) use ($branchId) {
                        $variantSetting = CafeBranchVariantSetting::query()
                            ->where('branch_id', $branchId)
                            ->where('variant_id', $variant->id)
                            ->first();

                        return [
                            'id' => $variant->id,
                            'code' => $variant->code,
                            'price' => $variantSetting?->selling_price ?? $variant->price,
                            'is_available' => (bool) $variant->is_available && ($variantSetting?->is_available ?? true),
                        ];
                    })->values(),
                    'modifier_groups' => $item->modifierGroups->map(function (CafeModifierGroup $group) use ($branchId) {
                        return [
                            'id' => $group->id,
                            'name' => $group->localizedName(),
                            'min_select' => $group->min_select,
                            'max_select' => $group->max_select,
                            'is_required' => $group->is_required,
                            'modifiers' => $group->modifiers->map(function (CafeModifier $modifier) use ($branchId) {
                                $modSetting = CafeBranchModifierSetting::query()
                                    ->where('branch_id', $branchId)
                                    ->where('modifier_id', $modifier->id)
                                    ->first();

                                return [
                                    'id' => $modifier->id,
                                    'name' => $modifier->localizedName(),
                                    'price' => $modSetting?->selling_price ?? $modifier->price,
                                    'is_available' => (bool) $modifier->is_available && ($modSetting?->is_available ?? true),
                                ];
                            })->values(),
                        ];
                    })->values(),
                ];
            })->values();

            return [
                'id' => $category->id,
                'name' => $category->localizedName(),
                'items' => $items,
            ];
        })->values()->all();
    }

    public function itemPrice(CafeMenuItem $item, ?CafeBranchMenuSetting $setting = null): float
    {
        if ($setting && $setting->selling_price !== null) {
            return (float) $setting->selling_price;
        }

        return (float) $item->base_price;
    }

    public function itemSellable(CafeMenuItem $item, ?CafeBranchMenuSetting $setting, int $branchId): bool
    {
        if (!$item->is_active || !$item->is_available) {
            return false;
        }
        if ($setting) {
            if (!$setting->is_active || !$setting->is_available) {
                return false;
            }
            if ($setting->suspended_until && $setting->suspended_until->isFuture()) {
                return false;
            }
        }

        return $this->recipeAvailable($item, null, $branchId);
    }

    public function recipeAvailable(CafeMenuItem $item, ?int $variantId, int $branchId, array $modifierIds = []): bool
    {
        try {
            $resolved = $this->recipes->resolve($item->id, $variantId, $modifierIds, 1);
        } catch (RuntimeException $e) {
            return false;
        }

        foreach ($resolved['ingredients'] as $ingredient) {
            if ($this->inventory->available((int) $ingredient['product_id'], $branchId) < (float) $ingredient['quantity']) {
                return false;
            }
        }

        return true;
    }
}
