<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Services\BranchContext;
use App\Services\ItemStatusService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductionController extends Controller
{
    public function __construct(
        private BranchContext $branchContext,
        private ItemStatusService $statusService,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $activeBranch = $this->branchContext->active($request);

        abort_if($activeBranch === null, 403, 'Cabang aktif tidak ditemukan.');

        $orders = Order::query()
            ->with(['customer', 'items.service.category'])
            ->where('branch_id', $activeBranch->id)
            ->whereNotIn('status', [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED])
            ->when($filters['q'] ?? null, function (Builder $query, string $term): void {
                $query->where(function (Builder $query) use ($term): void {
                    $query->where('order_number', 'like', "%{$term}%")
                        ->orWhereHas('customer', function (Builder $customerQuery) use ($term): void {
                            $customerQuery->where('name', 'like', "%{$term}%")
                                ->orWhere('phone', 'like', "%{$term}%");
                        });
                });
            })
            ->orderBy('estimated_completion_at')
            ->orderBy('received_at')
            ->get();

        $board = array_fill_keys($this->statusService->stageOrder(), []);

        foreach ($orders as $order) {
            foreach ($order->items as $item) {
                $board[$item->status] ??= [];
                $board[$item->status][] = ['order' => $order, 'item' => $item];
            }
        }

        return view('production.index', [
            'board' => $board,
            'stageLabels' => ItemStatusService::LABELS,
            'activeBranch' => $activeBranch,
            'search' => $filters['q'] ?? '',
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        $this->authorizeOrderAccess($request, $order);
        $order->load([
            'branch',
            'customer',
            'items.service.category',
            'items.statusHistories.changedBy',
        ]);

        $itemStages = [];

        foreach ($order->items as $item) {
            $stages = $this->statusService->stagesFor($item);
            $itemStages[$item->id] = [
                'stages' => $stages,
                'next' => $this->statusService->nextStage($item),
                'previous' => $this->statusService->previousStage($item),
                'current_index' => array_search($item->status, $stages, true),
            ];
        }

        return view('production.show', [
            'order' => $order,
            'itemStages' => $itemStages,
            'stageLabels' => ItemStatusService::LABELS,
        ]);
    }

    public function advance(Request $request, Order $order, OrderItem $item): RedirectResponse
    {
        $this->authorizeOrderAccess($request, $order);
        $this->authorizeItemBelongsToOrder($order, $item);
        $validated = $request->validate(['note' => ['nullable', 'string', 'max:1000']]);
        $nextStage = $this->statusService->nextStage($item);

        if ($nextStage === null) {
            throw ValidationException::withMessages(['status' => 'Item sudah berada pada tahap terakhir.']);
        }

        $this->statusService->transition($item, $nextStage, $validated['note'] ?? null, $request->user()->id);

        return to_route('production.show', $order)->with('success', 'Status item berhasil dimajukan.');
    }

    public function regress(Request $request, Order $order, OrderItem $item): RedirectResponse
    {
        $this->authorizeOrderAccess($request, $order);
        $this->authorizeItemBelongsToOrder($order, $item);
        $validated = $request->validate(['note' => ['required', 'string', 'max:1000']]);
        $previousStage = $this->statusService->previousStage($item);

        if ($previousStage === null) {
            throw ValidationException::withMessages(['status' => 'Item sudah berada pada tahap pertama.']);
        }

        $this->statusService->transition($item, $previousStage, $validated['note'], $request->user()->id);

        return to_route('production.show', $order)->with('success', 'Status item berhasil dikembalikan ke tahap sebelumnya.');
    }

    public function handover(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrderAccess($request, $order);

        $handoverResult = DB::transaction(function () use ($order, $request): ?string {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            $itemStatuses = $lockedOrder->items()->lockForUpdate()->pluck('status');

            if (
                $lockedOrder->status !== Order::STATUS_READY
                || $itemStatuses->isEmpty()
                || $itemStatuses->contains(fn (string $status): bool => $status !== OrderItem::STATUS_READY)
            ) {
                return 'not_ready';
            }

            if (! $lockedOrder->isFullyPaid()) {
                return 'unpaid';
            }

            $lockedOrder->update([
                'status' => Order::STATUS_COMPLETED,
                'completed_at' => now(),
                'picked_up_at' => now(),
                'updated_by' => $request->user()->id,
            ]);

            return null;
        });

        if ($handoverResult === 'unpaid') {
            return to_route('production.show', $order)->with('error', 'Order belum lunas. Catat pelunasan terlebih dahulu.');
        }

        if ($handoverResult !== null) {
            return to_route('production.show', $order)->with('error', 'Handover hanya dapat dilakukan setelah semua item siap diambil.');
        }

        return to_route('orders.show', $order)->with('success', 'Order berhasil diserahkan kepada pelanggan.');
    }

    private function authorizeOrderAccess(Request $request, Order $order): void
    {
        abort_unless($this->branchContext->canAccess($request->user(), $order->branch_id), 403);
    }

    private function authorizeItemBelongsToOrder(Order $order, OrderItem $item): void
    {
        abort_unless($item->order_id === $order->id, 404);
    }
}
