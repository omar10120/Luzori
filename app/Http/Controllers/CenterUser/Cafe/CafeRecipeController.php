<?php

namespace App\Http\Controllers\CenterUser\Cafe;

use App\Models\CafeMenuItem;
use App\Models\CafeModifier;
use App\Models\CafeRecipe;
use App\Models\CafeUnit;
use App\Models\Product;
use App\Services\Cafe\CafeRecipeService;
use Illuminate\Http\Request;

class CafeRecipeController extends CafeController
{
    public function __construct(private CafeRecipeService $recipes)
    {
    }

    public function index()
    {
        $this->denyUnless('VIEW_CAFE_RECIPES');
        $recipes = CafeRecipe::query()->with(['menuItem.translations', 'variant', 'activeVersion.items.product.translation'])->get();
        $items = CafeMenuItem::query()->with(['translations', 'variants'])->orderBy('id')->get();
        $products = Product::query()->with('translation')->orderBy('id')->get();
        $units = CafeUnit::query()->orderBy('code')->get();
        $modifiers = CafeModifier::query()->with(['translations', 'recipeItems'])->get();
        $title = __('locale.cafe_recipes');

        return view('CenterUser.SubViews.Cafe.recipes', compact('recipes', 'items', 'products', 'units', 'modifiers', 'title'));
    }

    public function save(Request $request)
    {
        $this->denyUnless('MANAGE_CAFE_RECIPES');
        $data = $request->validate([
            'menu_item_id' => 'required|integer',
            'variant_id' => 'nullable|integer',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|integer',
            'items.*.quantity' => 'nullable|numeric|min:0.001',
            'items.*.unit' => 'nullable|string|max:20',
            'items.*.is_optional' => 'nullable|boolean',
        ]);
        $items = array_values(array_filter($data['items'], fn ($row) => !empty($row['product_id']) && !empty($row['quantity'])));
        if (count($items) < 1) {
            return back()->with('error', __('field.cafe_recipe_items_required'));
        }
        $this->recipes->saveRecipe((int) $data['menu_item_id'], $data['variant_id'] ?? null, $items);

        return back()->with('success', __('general.success'));
    }

    public function saveModifierEffects(Request $request)
    {
        $this->denyUnless('MANAGE_CAFE_RECIPES');
        $data = $request->validate([
            'modifier_id' => 'required|integer',
            'items' => 'nullable|array',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'required|numeric|min:0.001',
            'items.*.unit' => 'required|string|max:20',
            'items.*.effect' => 'required|in:add,remove,replace',
        ]);
        $this->recipes->saveModifierEffects((int) $data['modifier_id'], $data['items'] ?? []);

        return back()->with('success', __('general.success'));
    }
}
