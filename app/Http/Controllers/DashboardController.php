<?php

namespace App\Http\Controllers;

use App\Services\BranchContext;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, BranchContext $branchContext): View
    {
        $user = $request->user();

        return view('dashboard', [
            'user' => $user,
            'activeBranch' => $branchContext->active($request),
            'branches' => $branchContext->branches($user)->orderBy('branches.name')->get(),
        ]);
    }
}
