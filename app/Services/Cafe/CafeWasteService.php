<?php

namespace App\Services\Cafe;

use App\Models\StockIssue;
use App\Services\StockIssueService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CafeWasteService
{
    public function __construct(
        private StockIssueService $issues,
        private CafeBranchScope $scope
    ) {
    }

    public function create(array $data, int $createdBy): StockIssue
    {
        $branchId = $this->scope->resolveBranchId(isset($data['branch_id']) ? (int) $data['branch_id'] : null);
        $reason = (string) ($data['cafe_waste_reason'] ?? '');
        if ($reason === '') {
            throw new RuntimeException(__('field.cafe_waste_reason_required'));
        }

        $issue = $this->issues->createDraft([
            'issue_type' => StockIssue::TYPE_DAMAGED,
            'source_type' => StockIssue::SOURCE_BRANCH,
            'branch_id' => $branchId,
            'issue_date' => $data['issue_date'] ?? now()->toDateString(),
            'notes' => $data['notes'] ?? ('Cafe waste: ' . $reason),
            'items' => $data['items'] ?? [],
        ], $createdBy);

        $issue->update([
            'cafe_order_id' => $data['cafe_order_id'] ?? null,
            'cafe_waste_reason' => $reason,
            'approval_status' => 'pending',
        ]);

        return $issue->fresh(['items.product.translation', 'branch']);
    }

    public function approve(StockIssue $issue, int $approvedBy): StockIssue
    {
        return DB::transaction(function () use ($issue, $approvedBy) {
            $issue = StockIssue::query()->lockForUpdate()->findOrFail($issue->id);
            $this->scope->assertBranch((int) $issue->branch_id);
            if ($issue->approval_status !== 'pending') {
                throw new RuntimeException(__('field.cafe_waste_not_pending'));
            }

            $posted = $this->issues->post($issue, $approvedBy);
            $posted->update(['approval_status' => 'approved']);

            return $posted->fresh(['items.product.translation']);
        });
    }
}
