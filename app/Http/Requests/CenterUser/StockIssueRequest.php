<?php

namespace App\Http\Requests\CenterUser;

use App\Models\StockIssue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockIssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isBranch = $this->input('source_type') === StockIssue::SOURCE_BRANCH;
        $isConsumption = $this->input('issue_type') === StockIssue::TYPE_CONSUMPTION;
        $isDamaged = $this->input('issue_type') === StockIssue::TYPE_DAMAGED;
        $lockedBranchId = (int) get_user_role() !== 1
            ? (int) (auth('center_user')->user()?->branch_id ?? 0)
            : null;

        return [
            'id' => 'nullable|integer|exists:stock_issues,id',
            'issue_type' => ['required', Rule::in([StockIssue::TYPE_DAMAGED, StockIssue::TYPE_CONSUMPTION])],
            'source_type' => ['required', Rule::in([StockIssue::SOURCE_MAIN_STOCK, StockIssue::SOURCE_BRANCH])],
            'branch_id' => array_values(array_filter([
                $isBranch ? 'required' : 'nullable',
                'integer',
                'exists:branches,id',
                $lockedBranchId ? 'in:' . $lockedBranchId : null,
            ])),
            'issue_date' => 'required|date',
            'notes' => 'nullable|string|max:2000',
            'worker_id' => array_values(array_filter([
                $isConsumption ? 'required' : 'nullable',
                'integer',
                'exists:workers,id',
            ])),
            'post_now' => 'nullable|boolean',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.001',
            'items.*.unit_cost' => 'nullable|numeric|min:0',
            'items.*.reason' => $isDamaged ? 'required|string|max:1000' : 'nullable|string|max:1000',
        ];
    }
}
