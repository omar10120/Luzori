<?php

namespace App\Services\Cafe;

use App\Models\CafeMenuItem;
use App\Models\CafeModifier;
use App\Models\CafeModifierRecipeItem;
use App\Models\CafeRecipe;
use App\Models\Product;
use App\Support\CafeQuantity;
use RuntimeException;

class CafeRecipeResolver
{
    public function __construct(private CafeUnitConverter $converter)
    {
    }

    public function resolve(int $menuItemId, ?int $variantId, array $modifierIds, int $lineQty): array
    {
        $item = CafeMenuItem::query()->findOrFail($menuItemId);
        $recipe = null;

        if ($variantId) {
            $recipe = CafeRecipe::query()
                ->where('menu_item_id', $menuItemId)
                ->where('variant_id', $variantId)
                ->where('is_active', true)
                ->with(['activeVersion.items.product'])
                ->first();
        }

        if (!$recipe) {
            $recipe = CafeRecipe::query()
                ->where('menu_item_id', $menuItemId)
                ->whereNull('variant_id')
                ->where('is_active', true)
                ->with(['activeVersion.items.product'])
                ->first();
        }

        $ingredients = [];
        $versionId = null;

        if ($recipe && $recipe->activeVersion) {
            $versionId = $recipe->activeVersion->id;
            foreach ($recipe->activeVersion->items as $recipeItem) {
                $this->mergeIngredient(
                    $ingredients,
                    $recipeItem->product,
                    (float) $recipeItem->quantity * $lineQty,
                    (string) $recipeItem->unit,
                    'recipe'
                );
            }
        }

        $modifiers = CafeModifier::query()
            ->with(['recipeItems.product'])
            ->whereIn('id', $modifierIds)
            ->orderBy('display_order')
            ->get();

        foreach ($modifiers as $modifier) {
            foreach ($modifier->recipeItems as $effect) {
                $this->applyModifierEffect($ingredients, $effect, $lineQty);
            }
        }

        return [
            'recipe_version_id' => $versionId,
            'ingredients' => array_values($ingredients),
            'item' => $item,
        ];
    }

    private function applyModifierEffect(array &$ingredients, CafeModifierRecipeItem $effect, int $lineQty): void
    {
        $product = $effect->product;
        if (!$product) {
            return;
        }

        $qty = (float) $effect->quantity * $lineQty;
        $key = (int) $product->id;

        if ($effect->effect === CafeModifierRecipeItem::EFFECT_REMOVE) {
            if (isset($ingredients[$key])) {
                $converted = $this->toStock($product, $qty, (string) $effect->unit);
                $ingredients[$key]['quantity'] = CafeQuantity::of(max(0, $ingredients[$key]['quantity'] - $converted['quantity']));
                if ($ingredients[$key]['quantity'] <= 0) {
                    unset($ingredients[$key]);
                }
            }
            return;
        }

        if ($effect->effect === CafeModifierRecipeItem::EFFECT_REPLACE) {
            unset($ingredients[$key]);
        }

        $this->mergeIngredient($ingredients, $product, $qty, (string) $effect->unit, 'modifier');
    }

    private function mergeIngredient(array &$ingredients, ?Product $product, float $qty, string $unit, string $source): void
    {
        if (!$product) {
            throw new RuntimeException(__('field.cafe_recipe_product_missing'));
        }

        $converted = $this->toStock($product, $qty, $unit);
        $key = (int) $product->id;
        if (!isset($ingredients[$key])) {
            $ingredients[$key] = [
                'product_id' => $key,
                'stock_unit' => $product->measure_unit,
                'quantity' => 0,
                'conversion_factor' => $converted['factor'],
                'source' => $source,
                'unit_cost' => (float) ($product->supply_price ?? 0),
            ];
        }

        $ingredients[$key]['quantity'] = CafeQuantity::of($ingredients[$key]['quantity'] + $converted['quantity']);
    }

    private function toStock(Product $product, float $qty, string $unit): array
    {
        $stockUnit = (string) ($product->measure_unit ?: $unit);

        return $this->converter->convert($qty, $unit, $stockUnit);
    }
}
