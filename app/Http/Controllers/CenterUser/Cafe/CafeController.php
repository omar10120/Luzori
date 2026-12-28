<?php

namespace App\Http\Controllers\CenterUser\Cafe;

use App\Http\Controllers\Controller;
use App\Services\Cafe\CafeBranchScope;
use Illuminate\Http\Request;

abstract class CafeController extends Controller
{
    protected function can(string $permission): bool
    {
        return (bool) auth('center_user')->user()?->can($permission, 'center_api');
    }

    protected function denyUnless(string $permission): void
    {
        if (!$this->can($permission)) {
            abort(403);
        }
    }

    protected function branchId(Request $request): int
    {
        return app(CafeBranchScope::class)->resolveBranchId(
            $request->filled('branch_id') ? (int) $request->input('branch_id') : null
        );
    }
}
