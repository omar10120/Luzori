<?php

namespace App\Http\Controllers\CenterUser;

use App\Datatables\CenterUser\StockIssueDataTable;
use App\Helpers\MyHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\CenterUser\StockIssueRequest;
use App\Models\Branch;
use App\Models\Product;
use App\Models\StockIssue;
use App\Models\Worker;
use App\Services\StockIssueService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
class StockIssueController extends Controller
{
    private string $model = 'StockIssue';
    private string $plural = 'stockissues';
    private string $indexRoute;
    private StockIssueService $stockIssueService;

    public function __construct(StockIssueService $stockIssueService)
    {
        $this->stockIssueService = $stockIssueService;
        $this->indexRoute = 'center_user.' . $this->plural . '.index';
    }

    public function index(StockIssueDataTable $dataTable)
    {
        if (!$this->can('VIEW_STOCKISSUES')) {
            return abort(403);
        }

        $title = __('locale.' . $this->plural);
        return $dataTable->render('CenterUser.SubViews.StockIssue.list', compact('title'));
    }

    public function create()
    {
        if (!$this->can('CREATE_STOCKISSUES')) {
            return abort(403);
        }

        $menu = __('locale.' . $this->plural);
        $menu_link = route($this->indexRoute);
        $title = __('general.add') . ' ' . __('locale.stockissue');
        $requestUrl = route('center_user.stockissues.updateOrCreate');
        $canMainStock = $this->can('CREATE_STOCKISSUES_MAIN_STOCK') || (int) get_user_role() === 1;
        $canPost = $this->can('POST_STOCKISSUES');
        $branches = $this->availableBranches();
        $workers = $this->availableWorkers();
        $issue = null;

        return view('CenterUser.SubViews.StockIssue.create', compact(
            'title',
            'menu',
            'menu_link',
            'requestUrl',
            'branches',
            'workers',
            'canMainStock',
            'canPost',
            'issue'
        ));
    }

    public function edit($id)
    {
        if (!$this->can('UPDATE_STOCKISSUES')) {
            return abort(403);
        }

        $issue = $this->issuesQuery()->with(['items.product.translation', 'worker'])->findOrFail($id);
        if (!$issue->isDraft()) {
            return redirect()->route('center_user.stockissues.show', ['id' => $issue->id])
                ->with('error', __('field.stock_issue_not_editable'));
        }

        $menu = __('locale.' . $this->plural);
        $menu_link = route($this->indexRoute);
        $title = __('general.edit') . ' ' . $issue->issue_number;
        $requestUrl = route('center_user.stockissues.updateOrCreate');
        $canMainStock = $this->can('CREATE_STOCKISSUES_MAIN_STOCK') || (int) get_user_role() === 1;
        $canPost = $this->can('POST_STOCKISSUES');
        $branches = $this->availableBranches();
        $workers = $this->availableWorkers($issue->branch_id);

        return view('CenterUser.SubViews.StockIssue.create', compact(
            'title',
            'menu',
            'menu_link',
            'requestUrl',
            'branches',
            'workers',
            'canMainStock',
            'canPost',
            'issue'
        ));
    }

    public function updateOrCreate(StockIssueRequest $request)
    {
        $payload = $request->validated();
        $postNow = $request->boolean('post_now');
        $isUpdate = !empty($payload['id']);

        if ($isUpdate) {
            if (!$this->can('UPDATE_STOCKISSUES')) {
                return abort(403);
            }
        } elseif (!$this->can('CREATE_STOCKISSUES')) {
            return abort(403);
        }

        if (($payload['source_type'] ?? null) === StockIssue::SOURCE_MAIN_STOCK
            && !$this->can('CREATE_STOCKISSUES_MAIN_STOCK')
            && (int) get_user_role() !== 1) {
            return abort(403);
        }

        $lockedBranchId = $this->lockedBranchId();
        if ($lockedBranchId) {
            $payload['source_type'] = StockIssue::SOURCE_BRANCH;
            $payload['branch_id'] = $lockedBranchId;
        }

        if ($postNow && !$this->can('POST_STOCKISSUES')) {
            return abort(403);
        }

        try {
            if ($isUpdate) {
                $issue = $this->issuesQuery()->findOrFail((int) $payload['id']);
                $issue = $this->stockIssueService->updateDraft($issue, $payload);
            } else {
                $issue = $this->stockIssueService->createDraft($payload, (int) auth('center_user')->id());
            }

            if ($postNow) {
                $issue = $this->stockIssueService->post($issue, (int) auth('center_user')->id());
            }

            return MyHelper::responseJSON(
                __('admin.operation_done_successfully'),
                $isUpdate ? Response::HTTP_OK : Response::HTTP_CREATED,
                [
                    'id' => $issue->id,
                    'redirect_url' => route('center_user.stockissues.show', ['id' => $issue->id]),
                ]
            );
        } catch (\RuntimeException $e) {
            return MyHelper::responseJSON($e->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Exception $e) {
            return MyHelper::responseJSON($e->getMessage() ?: __('admin.an_error_occurred'), Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function products(Request $request)
    {
        if (!$this->can('CREATE_STOCKISSUES') && !$this->can('UPDATE_STOCKISSUES')) {
            return abort(403);
        }

        $sourceType = (string) $request->get('source_type', StockIssue::SOURCE_BRANCH);
        $branchId = $request->get('branch_id') !== null && $request->get('branch_id') !== ''
            ? (int) $request->get('branch_id')
            : null;
        $search = trim((string) $request->get('q', ''));
        $lockedBranchId = $this->lockedBranchId();

        if ($lockedBranchId) {
            $sourceType = StockIssue::SOURCE_BRANCH;
            $branchId = $lockedBranchId;
        }

        if ($sourceType === StockIssue::SOURCE_MAIN_STOCK
            && !$this->can('CREATE_STOCKISSUES_MAIN_STOCK')
            && (int) get_user_role() !== 1) {
            return abort(403);
        }

        if (!in_array($sourceType, [StockIssue::SOURCE_MAIN_STOCK, StockIssue::SOURCE_BRANCH], true)) {
            return response()->json(['message' => __('field.invalid_stock_issue_source')], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($sourceType === StockIssue::SOURCE_BRANCH && !$branchId) {
            return response()->json(['data' => []]);
        }

        $query = Product::with(['translation', 'category', 'primarySku', 'productBranches', 'mainStocks']);

        if ($sourceType === StockIssue::SOURCE_BRANCH) {
            $query->whereHas('productBranches', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId)->where('stock_quantity', '>', 0);
            });
        } else {
            $query->whereHas('mainStocks', function ($q) {
                $q->whereColumn('quantity', '>', 'reserved_quantity');
            });
        }

        if ($search !== '') {
            $like = '%' . mb_strtolower($search) . '%';
            $query->where(function ($q) use ($like, $search) {
                $q->where('barcode', 'like', '%' . $search . '%')
                    ->orWhereHas('translation', function ($tq) use ($like) {
                        $tq->whereRaw('LOWER(name) LIKE ?', [$like]);
                    })
                    ->orWhereHas('skus', function ($sq) use ($search) {
                        $sq->where('sku', 'like', '%' . $search . '%');
                    });
            });
        }

        $products = $query->orderBy('id')->limit(100)->get();
        $data = $products->map(function (Product $product) use ($sourceType, $branchId) {
            $available = $this->stockIssueService->availableQty($sourceType, $branchId, (int) $product->id);

            return [
                'id' => $product->id,
                'name' => $product->name,
                'barcode' => $product->barcode,
                'sku' => $product->primarySku->sku ?? null,
                'category' => $product->category->name ?? '-',
                'measure_unit' => $product->measure_unit,
                'available_quantity' => $available,
                'supply_price' => (float) ($product->supply_price ?? 0),
            ];
        })->filter(fn ($row) => (int) $row['available_quantity'] > 0)->values();

        return response()->json(['data' => $data]);
    }

    public function post($id)
    {
        if (!$this->can('POST_STOCKISSUES')) {
            return abort(403);
        }

        $issue = $this->issuesQuery()->findOrFail($id);

        try {
            $issue = $this->stockIssueService->post($issue, (int) auth('center_user')->id());

            if (request()->ajax() || request()->expectsJson()) {
                return MyHelper::responseJSON(
                    __('admin.operation_done_successfully'),
                    Response::HTTP_OK,
                    ['id' => $issue->id, 'redirect_url' => route('center_user.stockissues.show', ['id' => $issue->id])]
                );
            }

            return redirect()->route('center_user.stockissues.show', ['id' => $issue->id])
                ->with('success', __('admin.operation_done_successfully'));
        } catch (\Exception $e) {
            if (request()->ajax() || request()->expectsJson()) {
                return MyHelper::responseJSON($e->getMessage() ?: __('admin.an_error_occurred'), Response::HTTP_BAD_REQUEST);
            }

            return redirect()->back()->with('error', $e->getMessage() ?: __('admin.an_error_occurred'));
        }
    }

    public function reverse($id)
    {
        if (!$this->can('REVERSE_STOCKISSUES')) {
            return abort(403);
        }

        $issue = $this->issuesQuery()->findOrFail($id);

        try {
            $issue = $this->stockIssueService->reverse($issue, (int) auth('center_user')->id());

            if (request()->ajax() || request()->expectsJson()) {
                return MyHelper::responseJSON(
                    __('admin.operation_done_successfully'),
                    Response::HTTP_OK,
                    ['id' => $issue->id, 'redirect_url' => route('center_user.stockissues.show', ['id' => $issue->id])]
                );
            }

            return redirect()->route('center_user.stockissues.show', ['id' => $issue->id])
                ->with('success', __('admin.operation_done_successfully'));
        } catch (\Exception $e) {
            if (request()->ajax() || request()->expectsJson()) {
                return MyHelper::responseJSON($e->getMessage() ?: __('admin.an_error_occurred'), Response::HTTP_BAD_REQUEST);
            }

            return redirect()->back()->with('error', $e->getMessage() ?: __('admin.an_error_occurred'));
        }
    }

    public function destroy($id)
    {
        if (!$this->can('DELETE_STOCKISSUES')) {
            return abort(403);
        }

        $issue = $this->issuesQuery()->findOrFail($id);

        try {
            $this->stockIssueService->deleteDraft($issue);

            if (request()->ajax() || request()->expectsJson()) {
                return MyHelper::responseJSON(__('admin.operation_done_successfully'), Response::HTTP_OK);
            }

            return redirect()->route($this->indexRoute)->with('success', __('admin.operation_done_successfully'));
        } catch (\Exception $e) {
            if (request()->ajax() || request()->expectsJson()) {
                return MyHelper::responseJSON($e->getMessage() ?: __('admin.an_error_occurred'), Response::HTTP_BAD_REQUEST);
            }

            return redirect()->back()->with('error', $e->getMessage() ?: __('admin.an_error_occurred'));
        }
    }

    public function show($id)
    {
        if (!$this->can('VIEW_STOCKISSUES')) {
            return abort(403);
        }

        $issue = $this->issuesQuery()
            ->withTrashed()
            ->with([
                'items.product.translation',
                'items.product.primarySku',
                'branch.translation',
                'worker',
                'createdBy',
                'postedBy',
                'reversedBy',
            ])
            ->findOrFail($id);

        $movements = $issue->movements()
            ->with(['product.translation', 'branch.translation'])
            ->orderByDesc('id')
            ->get();

        $menu = __('locale.' . $this->plural);
        $menu_link = route($this->indexRoute);
        $title = __('locale.stockissue') . ' ' . $issue->issue_number;
        $canPost = $this->can('POST_STOCKISSUES');
        $canReverse = $this->can('REVERSE_STOCKISSUES');
        $canUpdate = $this->can('UPDATE_STOCKISSUES');

        return view('CenterUser.SubViews.StockIssue.show', compact(
            'issue',
            'movements',
            'title',
            'menu',
            'menu_link',
            'canPost',
            'canReverse',
            'canUpdate'
        ));
    }

    private function can(string $permission): bool
    {
        return (bool) auth('center_user')->user()?->can($permission, 'center_api');
    }

    private function issuesQuery()
    {
        $query = StockIssue::query();
        $branchId = $this->lockedBranchId();
        if ($branchId) {
            $query->where(function ($q) use ($branchId) {
                $q->where('source_type', StockIssue::SOURCE_BRANCH)
                    ->where('branch_id', $branchId);
            });
        }

        return $query;
    }

    private function lockedBranchId(): ?int
    {
        if ((int) get_user_role() === 1) {
            return null;
        }

        $branchId = auth('center_user')->user()?->branch_id;
        return $branchId ? (int) $branchId : null;
    }

    private function availableBranches()
    {
        $query = Branch::query()->with('translation')->orderBy('id');
        $locked = $this->lockedBranchId();
        if ($locked) {
            $query->where('id', $locked);
        }

        return $query->get();
    }

    private function availableWorkers(?int $branchId = null)
    {
        $query = Worker::query()->orderBy('id');
        $locked = $this->lockedBranchId();
        $filterBranch = $locked ?: $branchId;
        if ($filterBranch) {
            $query->where('branch_id', $filterBranch);
        }

        return $query->get(['id', 'name', 'branch_id']);
    }
}
