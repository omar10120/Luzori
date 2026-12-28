<?php

namespace App\Services\Cafe;

use App\Models\CenterUser;
use RuntimeException;

class CafeBranchScope
{
    public function lockedBranchId(?CenterUser $user = null): ?int
    {
        $user ??= auth('center_user')->user();
        if (!$user) {
            return null;
        }

        if ((int) get_user_role() === 1) {
            return null;
        }

        return $user->branch_id ? (int) $user->branch_id : null;
    }

    public function resolveBranchId(?int $requestedBranchId = null, ?CenterUser $user = null): int
    {
        $user ??= auth('center_user')->user();
        $locked = $this->lockedBranchId($user);

        if ($locked) {
            if ($requestedBranchId && (int) $requestedBranchId !== $locked) {
                throw new RuntimeException(__('field.cafe_branch_forbidden'));
            }

            return $locked;
        }

        $branchId = $requestedBranchId ?: (int) ($user?->branch_id ?? 0);
        if ($branchId <= 0) {
            throw new RuntimeException(__('field.cafe_branch_required'));
        }

        return $branchId;
    }

    public function assertBranch(int $branchId, ?CenterUser $user = null): void
    {
        $locked = $this->lockedBranchId($user);
        if ($locked && $locked !== $branchId) {
            throw new RuntimeException(__('field.cafe_branch_forbidden'));
        }
    }
}
