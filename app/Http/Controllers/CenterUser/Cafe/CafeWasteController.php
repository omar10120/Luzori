<?php

namespace App\Http\Controllers\CenterUser\Cafe;

use App\Models\Product;
use App\Models\StockIssue;
use App\Services\Cafe\CafeBranchScope;
use App\Services\Cafe\CafeWasteService;
use Illuminate\Http\Request;

class CafeWasteController extends CafeController
{
    public function __construct(private CafeWasteService $waste)
    {
    }

    public function index()
    {
        $this->denyUnless('CREATE_CAFE_WASTE');
        $query = StockIssue::query()->with(['items.product.translation', 'branch.translation'])
            ->whereNotNull('cafe_waste_reason')
            ->latest('id');
        $locked = app(CafeBranchScope::class)->lockedBranchId();
        if ($locked) {
            $query->where('branch_id', $locked);
        }
        $issues = $query->paginate(30);
        $products = Product::query()->with('translation')->orderBy('id')->get();
        $title = __('locale.cafe_waste');

        return view('CenterUser.SubViews.Cafe.waste', compact('issues', 'products', 'title'));
    }

    public function store(Request $request)
    {
        $this->denyUnless('CREATE_CAFE_WASTE');
        $data = $request->validate([
            'branch_id' => 'nullable|integer',
            'cafe_order_id' => 'nullable|integer',
            'cafe_waste_reason' => 'required|string|max:40',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'required|numeric|min:0.001',
            'items.*.reason' => 'nullable|string',
        ]);

        try {
            $this->waste->create($data, (int) auth('center_user')->id());
            return back()->with('success', __('general.success'));
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function approve(int $id)
    {
        $this->denyUnless('APPROVE_CAFE_WASTE');
        try {
            $this->waste->approve(StockIssue::query()->findOrFail($id), (int) auth('center_user')->id());
            return back()->with('success', __('general.success'));
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
