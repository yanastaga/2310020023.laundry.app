<?php

namespace App\Http\Middleware;

use App\Models\Branch;
use App\Services\BranchContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBranchAccess
{
    public function __construct(private BranchContext $branchContext) {}

    public function handle(Request $request, Closure $next): Response
    {
        $branch = $request->route('branch');

        abort_unless(
            $branch instanceof Branch && $this->branchContext->canAccess($request->user(), $branch->id),
            403,
            'Anda tidak memiliki akses ke cabang tersebut.',
        );

        return $next($request);
    }
}
