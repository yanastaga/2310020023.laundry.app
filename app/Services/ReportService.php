<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class ReportService
{
    public function salesByPeriod(int $branchId, CarbonInterface $from, CarbonInterface $to): Collection
    {
        return Order::query()
            ->where('branch_id', $branchId)
            ->whereBetween('received_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->selectRaw('DATE(received_at) as date')
            ->selectRaw('COUNT(*) as order_count')
            ->selectRaw('COALESCE(SUM(total_amount), 0) as revenue')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN payment_status = ? THEN total_amount ELSE 0 END), 0) as paid_revenue',
                [Order::PAYMENT_PAID],
            )
            ->groupBy('date')
            ->orderByDesc('date')
            ->get();
    }

    public function byService(int $branchId, CarbonInterface $from, CarbonInterface $to): Collection
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('services', 'services.id', '=', 'order_items.service_id')
            ->join('service_categories', 'service_categories.id', '=', 'services.category_id')
            ->where('orders.branch_id', $branchId)
            ->whereBetween('orders.received_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->where('orders.status', '!=', Order::STATUS_CANCELLED)
            ->groupBy('service_categories.name', 'services.id', 'services.name', 'services.unit')
            ->selectRaw('service_categories.name as category')
            ->selectRaw('services.id as service_id')
            ->selectRaw('services.name as service_name')
            ->selectRaw('services.unit as unit')
            ->selectRaw('COALESCE(SUM(order_items.quantity), 0) as total_qty')
            ->selectRaw('COALESCE(SUM(order_items.subtotal), 0) as total_revenue')
            ->selectRaw('COUNT(DISTINCT orders.id) as order_count')
            ->orderByDesc('total_revenue')
            ->get();
    }

    public function byPaymentMethod(int $branchId, CarbonInterface $from, CarbonInterface $to): Collection
    {
        return Payment::query()
            ->join('payment_methods', 'payment_methods.id', '=', 'payments.payment_method_id')
            ->where('payments.branch_id', $branchId)
            ->where('payments.status', Payment::STATUS_SUCCESS)
            ->whereBetween('payments.paid_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->groupBy('payment_methods.name', 'payment_methods.type')
            ->selectRaw('payment_methods.name as method_name')
            ->selectRaw('payment_methods.type as method_type')
            ->selectRaw('COUNT(*) as payment_count')
            ->selectRaw('COALESCE(SUM(payments.amount), 0) as total')
            ->orderByDesc('total')
            ->get();
    }

    public function byBranch(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return Order::query()
            ->join('branches', 'branches.id', '=', 'orders.branch_id')
            ->whereBetween('orders.received_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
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
    }

    public function receivables(int $branchId): Collection
    {
        return Order::query()
            ->with('customer:id,name,phone')
            ->withSum(
                ['payments as paid_total' => fn ($query) => $query->where('status', Payment::STATUS_SUCCESS)],
                'amount',
            )
            ->where('branch_id', $branchId)
            ->whereNotIn('status', [Order::STATUS_CANCELLED, Order::STATUS_COMPLETED])
            ->orderBy('received_at')
            ->get()
            ->map(function (Order $order): Order {
                $order->setAttribute('remaining', max(0, (int) $order->total_amount - (int) ($order->paid_total ?? 0)));

                return $order;
            })
            ->filter(fn (Order $order): bool => $order->remaining > 0)
            ->sortByDesc('remaining')
            ->values();
    }
}
