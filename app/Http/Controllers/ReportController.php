<?php

namespace App\Http\Controllers;

use App\Services\BranchContext;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private BranchContext $branchContext,
        private ReportService $reportService,
    ) {}

    public function index(): View
    {
        return view('reports.index');
    }

    public function sales(Request $request): View
    {
        [$from, $to] = $this->parseRange($request);
        $branchId = $this->resolveBranchId($request);
        $rows = $this->reportService->salesByPeriod($branchId, $from, $to);

        return view('reports.sales', $this->baseViewData($request, $from, $to, $branchId) + [
            'rows' => $rows,
            'summary' => [
                'orders' => (int) $rows->sum('order_count'),
                'revenue' => (int) $rows->sum('revenue'),
                'paid' => (int) $rows->sum('paid_revenue'),
            ],
        ]);
    }

    public function exportSales(Request $request): StreamedResponse
    {
        [$from, $to] = $this->parseRange($request);
        $branchId = $this->resolveBranchId($request);
        $rows = $this->reportService->salesByPeriod($branchId, $from, $to);
        $filename = 'penjualan-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['Tanggal', 'Jumlah order', 'Omzet akrual', 'Order lunas', 'Piutang'], ',', '"', '');

            foreach ($rows as $row) {
                fputcsv($stream, [
                    $row->date,
                    (int) $row->order_count,
                    (int) $row->revenue,
                    (int) $row->paid_revenue,
                    (int) $row->revenue - (int) $row->paid_revenue,
                ], ',', '"', '');
            }

            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function byService(Request $request): View
    {
        [$from, $to] = $this->parseRange($request);
        $branchId = $this->resolveBranchId($request);
        $rows = $this->reportService->byService($branchId, $from, $to);

        return view('reports.by-service', $this->baseViewData($request, $from, $to, $branchId) + [
            'rows' => $rows,
            'summary' => [
                'qty_per_unit' => $rows->groupBy('unit')->map(fn (Collection $group): float => (float) $group->sum('total_qty')),
                'revenue' => (int) $rows->sum('total_revenue'),
                'order_count' => (int) $rows->sum('order_count'),
            ],
        ]);
    }

    public function byPaymentMethod(Request $request): View
    {
        [$from, $to] = $this->parseRange($request);
        $branchId = $this->resolveBranchId($request);
        $rows = $this->reportService->byPaymentMethod($branchId, $from, $to);

        return view('reports.by-payment-method', $this->baseViewData($request, $from, $to, $branchId) + [
            'rows' => $rows,
            'total' => (int) $rows->sum('total'),
        ]);
    }

    public function byBranch(Request $request): View
    {
        abort_unless($request->user()->isOwner(), 403, 'Hanya owner yang dapat membuka laporan ini.');

        [$from, $to] = $this->parseRange($request);
        $rows = $this->reportService->byBranch($from, $to);

        return view('reports.by-branch', [
            'rows' => $rows,
            'from' => $from,
            'to' => $to,
            'totalRevenue' => (int) $rows->sum('revenue'),
            'totalOrders' => (int) $rows->sum('order_count'),
        ]);
    }

    public function receivables(Request $request): View
    {
        $branchId = $this->resolveBranchId($request);
        $rows = $this->reportService->receivables($branchId);
        $from = now()->startOfMonth();
        $to = now()->endOfDay();

        return view('reports.receivables', $this->baseViewData($request, $from, $to, $branchId) + [
            'rows' => $rows,
            'totalRemaining' => (int) $rows->sum('remaining'),
        ]);
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function parseRange(Request $request): array
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'branch_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $from = isset($filters['from']) ? Carbon::parse($filters['from'])->startOfDay() : now()->startOfMonth();
        $to = isset($filters['to']) ? Carbon::parse($filters['to'])->endOfDay() : now()->endOfDay();

        if ($from->greaterThan($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        return [$from, $to];
    }

    private function resolveBranchId(Request $request): int
    {
        $user = $request->user();
        $activeBranchId = $this->branchContext->active($request)?->id;

        if ($user->isOwner() && $request->filled('branch_id')) {
            $branchId = (int) $request->input('branch_id');
            abort_unless($this->branchContext->canAccess($user, $branchId), 422, 'Cabang tidak valid.');

            return $branchId;
        }

        abort_unless($activeBranchId, 400, 'Cabang aktif tidak ditemukan.');

        return (int) $activeBranchId;
    }

    /** @return array<string, mixed> */
    private function baseViewData(Request $request, Carbon $from, Carbon $to, int $branchId): array
    {
        $user = $request->user();

        return [
            'from' => $from,
            'to' => $to,
            'branchId' => $branchId,
            'branches' => $this->branchContext->branches($user)->orderBy('branches.name')->get(),
            'isOwner' => $user->isOwner(),
        ];
    }
}
