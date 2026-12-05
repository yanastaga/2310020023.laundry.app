<?php

namespace App\Http\Middleware;

use App\Services\BranchContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SetActiveBranch
{
    public function __construct(private BranchContext $branchContext) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('login')->withErrors(['email' => 'Akun Anda dinonaktifkan.']);
        }

        $branches = $this->branchContext->branches($user);
        $activeBranchId = $request->session()->get('active_branch_id');
        $activeBranch = $activeBranchId === null ? null : (clone $branches)->find($activeBranchId);

        if ($activeBranch === null && ! $user->isOwner()) {
            $activeBranch = $user->branches()
                ->where('branches.is_active', true)
                ->wherePivot('is_default', true)
                ->orderBy('branches.id')
                ->first();
        }

        $activeBranch ??= $branches->orderBy('branches.id')->first();

        if ($activeBranch === null) {
            $request->session()->forget('active_branch_id');
            abort_unless($user->isOwner(), 403, 'Anda belum ditugaskan ke cabang aktif.');
        } else {
            $this->branchContext->setActive($request, $activeBranch);
        }

        return $next($request);
    }
}
