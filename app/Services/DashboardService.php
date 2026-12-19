<?php

namespace App\Services;

use App\Models\CashSession;
use App\Models\Order;
use App\Models\Payment;
use Carbon\CarbonInterface;

class DashboardService
{
    /** @return array<string, mixed> */
    public function branchSummary(int $branchId, int $userId): array
    {
        $startOfToday = now()->startOfDay();
        $endOfToday = now()->endOfDay();

        $ordersToday = Order::query()
            ->where('branch_id', $branchId)
            ->whereBetween('received_at', [$startOfToday, $endOfToday])
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->count();

        $revenueToday = (int) Order::query()
            ->where('branch_id', $branchId)
            ->whereBetween('received_at', [$startOfToday, $endOfToday])
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->sum('total_amount');

        $inProcess = Order::query()
            ->where('branch_id', $branchId)
            ->whereIn('status', [Order::STATUS_RECEIVED, Order::STATUS_IN_PROCESS])
            ->count();

        $ready = Order::query()
            ->where('branch_id', $branchId)
            ->where('status', Order::STATUS_READY)
            ->count();

        $unpaidCount = Order::query()
            ->where('branch_id', $branchId)
            ->whereNotIn('status', [Order::STATUS_CANCELLED, Order::STATUS_COMPLETED])
            ->where('payment_status', '!=', Order::PAYMENT_PAID)
            ->count();

        $recentOrders = Order::query()
            ->with('customer')
            ->where('branch_id', $branchId)
            ->orderByDesc('received_at')
            ->limit(5)
            ->get();

        $productionQueue = Order::query()
            ->with('customer')
            ->where('branch_id', $branchId)
            ->whereIn('status', [Order::STATUS_RECEIVED, Order::STATUS_IN_PROCESS])
            ->orderBy('estimated_completion_at')
            ->limit(5)
            ->get();

        $cashSession = CashSession::query()
            ->where('branch_id', $branchId)
            ->where('kasir_id', $userId)
            ->where('status', CashSession::STATUS_OPEN)
            ->first();

        return compact(
            'ordersToday',
            'revenueToday',
            'inProcess',
            'ready',
            'unpaidCount',
            'recentOrders',
            'productionQueue',
            'cashSession',
        );
    }

    /** @return array<string, mixed> */
    public function ownerSummary(CarbonInterface $from, CarbonInterface $to): array
    {
        $start = $from->copy()->startOfDay();
        $end = $to->copy()->endOfDay();

        $totals = Order::query()
            ->whereBetween('received_at', [$start, $end])
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->selectRaw('COUNT(*) as order_count')
            ->selectRaw('COALESCE(SUM(total_amount), 0) as revenue')
            ->selectRaw('COALESCE(AVG(total_amount), 0) as avg_order')
            ->first();

        $unpaidCount = Order::query()
            ->whereBetween('received_at', [$start, $end])
            ->whereNotIn('status', [Order::STATUS_CANCELLED, Order::STATUS_COMPLETED])
            ->where('payment_status', '!=', Order::PAYMENT_PAID)
            ->count();

        $byBranch = Order::query()
            ->join('branches', 'branches.id', '=', 'orders.branch_id')
            ->whereBetween('orders.received_at', [$start, $end])
            ->where('orders.status', '!=', Order::STATUS_CANCELLED)
            ->groupBy('branches.id', 'branches.name', 'branches.code')
            ->selectRaw('branches.id as branch_id')
            ->selectRaw('branches.name as branch_name')
            ->selectRaw('branches.code as branch_code')
            ->selectRaw('COUNT(orders.id) as order_count')
            ->selectRaw('COALESCE(SUM(orders.total_amount), 0) as revenue')
            ->selectRaw('COALESCE(AVG(orders.total_amount), 0) as avg_order')
            ->orderByDesc('revenue')
            ->get();

        $dailyTrend = Order::query()
            ->whereBetween('received_at', [$start, $end])
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->selectRaw('DATE(received_at) as date')
            ->selectRaw('COUNT(*) as order_count')
            ->selectRaw('COALESCE(SUM(total_amount), 0) as revenue')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $maxRevenue = (float) $dailyTrend->max('revenue');
        $dailyTrend->each(function (object $row) use ($maxRevenue): void {
            $row->pct = $maxRevenue > 0 ? round(((float) $row->revenue / $maxRevenue) * 100, 1) : 0;
        });

        $byStatus = Order::query()
            ->whereBetween('received_at', [$start, $end])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $byPaymentMethod = Payment::query()
            ->join('payment_methods', 'payment_methods.id', '=', 'payments.payment_method_id')
            ->where('payments.status', Payment::STATUS_SUCCESS)
            ->whereBetween('payments.paid_at', [$start, $end])
            ->groupBy('payment_methods.name', 'payment_methods.type')
            ->selectRaw('payment_methods.name as method_name')
            ->selectRaw('payment_methods.type as method_type')
            ->selectRaw('COUNT(*) as payment_count')
            ->selectRaw('COALESCE(SUM(payments.amount), 0) as total')
            ->orderByDesc('total')
            ->get();

        return compact('totals', 'unpaidCount', 'byBranch', 'dailyTrend', 'byStatus', 'byPaymentMethod');
    }
}
