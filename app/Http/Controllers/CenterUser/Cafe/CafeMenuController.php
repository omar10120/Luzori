<?php

namespace App\Http\Controllers\CenterUser\Cafe;

use App\Models\Branch;
use App\Models\CafeCategory;
use App\Models\CafeKitchenStation;
use App\Models\CafeMenuItem;
use App\Models\CafeModifierGroup;
use App\Services\Cafe\CafeBranchScope;
use App\Services\Cafe\CafeMenuService;
use Illuminate\Http\Request;

class CafeMenuController extends CafeController
{
    public function __construct(private CafeMenuService $menu)
    {
    }

    public function index()
    {
        $this->denyUnless('VIEW_CAFE_MENU');
        $categories = CafeCategory::query()->with('translations')->orderBy('display_order')->get();
        $items = CafeMenuItem::query()->with(['translations', 'category.translations', 'variants'])->orderBy('display_order')->get();
        $groups = CafeModifierGroup::query()->with(['translations', 'modifiers.translations'])->get();
        $stations = CafeKitchenStation::query()->orderBy('display_order')->get();
        $branches = $this->branches();
        $title = __('locale.cafe_menu');

        return view('CenterUser.SubViews.Cafe.menu', compact('categories', 'items', 'groups', 'stations', 'branches', 'title'));
    }

    public function saveCategory(Request $request)
    {
        $this->denyUnless($request->filled('id') ? 'UPDATE_CAFE_MENU' : 'CREATE_CAFE_MENU');
        $data = $request->validate([
            'id' => 'nullable|integer',
            'name_en' => 'required|string|max:255',
            'name_ar' => 'nullable|string|max:255',
            'display_order' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
        ]);
        $this->menu->saveCategory($data, $data['id'] ?? null);

        return back()->with('success', __('general.success'));
    }

    public function saveItem(Request $request)
    {
        $this->denyUnless($request->filled('id') ? 'UPDATE_CAFE_MENU' : 'CREATE_CAFE_MENU');
        $data = $request->validate([
            'id' => 'nullable|integer',
            'category_id' => 'required|integer',
            'name_en' => 'required|string|max:255',
            'name_ar' => 'nullable|string|max:255',
            'description_en' => 'nullable|string',
            'description_ar' => 'nullable|string',
            'sku' => 'nullable|string|max:80',
            'base_price' => 'required|numeric|min:0',
            'prep_seconds' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
            'is_available' => 'nullable|boolean',
            'display_order' => 'nullable|integer',
            'modifier_group_ids' => 'nullable|array',
            'station_ids' => 'nullable|array',
            'image' => 'nullable|image',
        ]);
        $data['image'] = $request->file('image');
        $this->menu->saveMenuItem($data, $data['id'] ?? null);

        return back()->with('success', __('general.success'));
    }

    public function saveVariant(Request $request)
    {
        $this->denyUnless('UPDATE_CAFE_MENU');
        $data = $request->validate([
            'id' => 'nullable|integer',
            'menu_item_id' => 'required|integer',
            'code' => 'required|in:small,medium,large',
            'price' => 'required|numeric|min:0',
            'is_available' => 'nullable|boolean',
            'prep_seconds' => 'nullable|integer',
            'display_order' => 'nullable|integer',
        ]);
        $this->menu->saveVariant((int) $data['menu_item_id'], $data, $data['id'] ?? null);

        return back()->with('success', __('general.success'));
    }

    public function saveModifierGroup(Request $request)
    {
        $this->denyUnless('UPDATE_CAFE_MENU');
        $data = $request->validate([
            'id' => 'nullable|integer',
            'name_en' => 'required|string|max:255',
            'name_ar' => 'nullable|string|max:255',
            'min_select' => 'nullable|integer|min:0',
            'max_select' => 'nullable|integer|min:1',
            'is_required' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);
        $this->menu->saveModifierGroup($data, $data['id'] ?? null);

        return back()->with('success', __('general.success'));
    }

    public function saveModifier(Request $request)
    {
        $this->denyUnless('UPDATE_CAFE_MENU');
        $data = $request->validate([
            'id' => 'nullable|integer',
            'group_id' => 'required|integer',
            'name_en' => 'required|string|max:255',
            'name_ar' => 'nullable|string|max:255',
            'price' => 'required|numeric|min:0',
            'is_available' => 'nullable|boolean',
            'display_order' => 'nullable|integer',
        ]);
        $this->menu->saveModifier((int) $data['group_id'], $data, $data['id'] ?? null);

        return back()->with('success', __('general.success'));
    }

    public function saveBranchSetting(Request $request)
    {
        $this->denyUnless('UPDATE_CAFE_MENU');
        $data = $request->validate([
            'branch_id' => 'required|integer',
            'menu_item_id' => 'required|integer',
            'selling_price' => 'nullable|numeric|min:0',
            'is_active' => 'nullable|boolean',
            'is_available' => 'nullable|boolean',
            'suspended_until' => 'nullable|date',
        ]);
        app(CafeBranchScope::class)->assertBranch((int) $data['branch_id']);
        $this->menu->saveBranchMenuSetting((int) $data['branch_id'], (int) $data['menu_item_id'], $data);

        return back()->with('success', __('general.success'));
    }

    public function destroyItem(int $id)
    {
        $this->denyUnless('DELETE_CAFE_MENU');
        CafeMenuItem::query()->findOrFail($id)->delete();

        return back()->with('success', __('general.success'));
    }

    private function branches()
    {
        $query = Branch::query()->with('translation')->orderBy('id');
        $locked = app(CafeBranchScope::class)->lockedBranchId();
        if ($locked) {
            $query->where('id', $locked);
        }

        return $query->get();
    }
}
