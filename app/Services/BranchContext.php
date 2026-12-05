<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class BranchContext
{
    /** @return Builder<Branch> */
    public function branches(User $user): Builder
    {
        $branches = Branch::query()->where('branches.is_active', true);

        if ($user->isOwner()) {
            return $branches;
        }

        return $branches->whereIn('branches.id', $user->branches()->select('branches.id'));
    }

    public function canAccess(User $user, int $branchId): bool
    {
        return $this->branches($user)->whereKey($branchId)->exists();
    }

    public function active(Request $request): ?Branch
    {
        return $request->attributes->get('activeBranch');
    }

    public function setActive(Request $request, Branch $branch): void
    {
        $request->session()->put('active_branch_id', $branch->id);
        $request->attributes->set('activeBranch', $branch);
    }
}
