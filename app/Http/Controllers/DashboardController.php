<?php

namespace App\Http\Controllers;

use App\Services\BranchContext;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, BranchContext $branchContext, DashboardService $dashboardService): View
    {
        $user = $request->user();

        if ($user->isOwner()) {
            $filters = $request->validate([
                'from' => ['nullable', 'date'],
                'to' => ['nullable', 'date'],
            ]);

            $from = isset($filters['from']) ? Carbon::parse($filters['from'])->startOfDay() : now()->startOfMonth();
            $to = isset($filters['to']) ? Carbon::parse($filters['to'])->endOfDay() : now()->endOfDay();

            if ($from->greaterThan($to)) {
                [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
            }

            $today = now()->toDateString();
            $quickRanges = [
                'Hari ini' => ['from' => $today, 'to' => $today],
                '7 hari' => ['from' => now()->subDays(6)->toDateString(), 'to' => $today],
                'Bulan ini' => ['from' => now()->startOfMonth()->toDateString(), 'to' => $today],
            ];

            return view('dashboard.owner', $dashboardService->ownerSummary($from, $to) + compact('from', 'to', 'quickRanges'));
        }

        $activeBranch = $branchContext->active($request);
        abort_if($activeBranch === null, 400, 'Cabang aktif tidak ditemukan.');

        return view('dashboard.branch', $dashboardService->branchSummary($activeBranch->id, $user->id) + compact('activeBranch'));
    }
}
