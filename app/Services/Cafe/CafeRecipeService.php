<?php

namespace App\Services\Cafe;

use App\Models\CafeModifierRecipeItem;
use App\Models\CafeRecipe;
use App\Models\CafeRecipeItem;
use App\Models\CafeRecipeVersion;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CafeRecipeService
{
    public function saveRecipe(int $menuItemId, ?int $variantId, array $items): CafeRecipe
    {
        return DB::transaction(function () use ($menuItemId, $variantId, $items) {
            $recipe = CafeRecipe::query()->firstOrCreate(
                ['recipe_key' => CafeRecipe::keyFor($menuItemId, $variantId)],
                [
                    'menu_item_id' => $menuItemId,
                    'variant_id' => $variantId,
                    'is_active' => true,
                ]
            );

            $nextNo = ((int) $recipe->versions()->max('version_no')) + 1;
            $recipe->versions()->where('status', CafeRecipeVersion::STATUS_ACTIVE)->update([
                'status' => CafeRecipeVersion::STATUS_RETIRED,
                'effective_to' => now(),
            ]);

            $version = $recipe->versions()->create([
                'version_no' => $nextNo,
                'status' => CafeRecipeVersion::STATUS_ACTIVE,
                'effective_from' => now(),
            ]);

            foreach ($items as $item) {
                $qty = (float) ($item['quantity'] ?? 0);
                if ($qty <= 0) {
                    throw new RuntimeException(__('field.cafe_invalid_quantity'));
                }
                CafeRecipeItem::query()->create([
                    'recipe_version_id' => $version->id,
                    'product_id' => (int) $item['product_id'],
                    'quantity' => $qty,
                    'unit' => $item['unit'],
                    'is_optional' => (bool) ($item['is_optional'] ?? false),
                ]);
            }

            return $recipe->fresh(['versions.items.product', 'menuItem.translations', 'variant']);
        });
    }

    public function saveModifierEffects(int $modifierId, array $items): void
    {
        DB::transaction(function () use ($modifierId, $items) {
            CafeModifierRecipeItem::query()->where('modifier_id', $modifierId)->delete();
            foreach ($items as $item) {
                CafeModifierRecipeItem::query()->create([
                    'modifier_id' => $modifierId,
                    'product_id' => (int) $item['product_id'],
                    'quantity' => (float) $item['quantity'],
                    'unit' => $item['unit'],
                    'effect' => $item['effect'] ?? CafeModifierRecipeItem::EFFECT_ADD,
                ]);
            }
        });
    }
}
