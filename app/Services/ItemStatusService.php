<?php

namespace App\Services;

use App\Models\ItemStatusHistory;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ItemStatusService
{
    /** @var array<string, string> */
    public const LABELS = [
        OrderItem::STATUS_RECEIVED => 'Diterima',
        OrderItem::STATUS_ITEM_CHECK => 'Cek item',
        OrderItem::STATUS_WASHING => 'Dicuci',
        OrderItem::STATUS_DRYING => 'Dikeringkan',
        OrderItem::STATUS_IRONING => 'Disetrika',
        OrderItem::STATUS_FINISHING => 'Finishing',
        OrderItem::STATUS_PACKING => 'Packing',
        OrderItem::STATUS_QUALITY_CHECK => 'QC',
        OrderItem::STATUS_READY => 'Siap diambil',
    ];

    /** @return array<int, string> */
    public function stagesFor(OrderItem $item): array
    {
        $item->loadMissing('service.category');
        $stages = $item->service?->category?->production_stages;

        if (is_array($stages) && $stages !== []) {
            return array_values($stages);
        }

        return [OrderItem::STATUS_RECEIVED, OrderItem::STATUS_QUALITY_CHECK, OrderItem::STATUS_READY];
    }

    public function stageLabel(string $code): string
    {
        return self::LABELS[$code] ?? $code;
    }

    /** @param array<int, string> $codes
     * @return array<int, string>
     */
    public function stageLabels(array $codes): array
    {
        return array_map(fn (string $code): string => $this->stageLabel($code), $codes);
    }

    public function nextStage(OrderItem $item): ?string
    {
        $stages = $this->stagesFor($item);
        $index = array_search($item->status, $stages, true);

        return $index !== false ? ($stages[$index + 1] ?? null) : null;
    }

    public function previousStage(OrderItem $item): ?string
    {
        $stages = $this->stagesFor($item);
        $index = array_search($item->status, $stages, true);

        return $index !== false && $index > 0 ? $stages[$index - 1] : null;
    }

    public function canTransition(OrderItem $item, string $to): bool
    {
        $stages = $this->stagesFor($item);
        $fromIndex = array_search($item->status, $stages, true);
        $toIndex = array_search($to, $stages, true);

        if ($toIndex === false) {
            return false;
        }

        if ($fromIndex === false) {
            return $toIndex === 0;
        }

        return abs($toIndex - $fromIndex) === 1;
    }

    public function transition(OrderItem $item, string $to, ?string $note = null, ?int $userId = null): void
    {
        DB::transaction(function () use ($item, $to, $note, $userId): void {
            $order = Order::query()->lockForUpdate()->findOrFail($item->order_id);
            $lockedItem = OrderItem::query()
                ->with('service.category')
                ->lockForUpdate()
                ->findOrFail($item->id);

            if (in_array($order->status, [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED], true)) {
                throw ValidationException::withMessages(['status' => 'Order yang sudah selesai tidak dapat diubah.']);
            }

            if (! $this->canTransition($lockedItem, $to)) {
                throw ValidationException::withMessages([
                    'status' => sprintf(
                        'Transisi status tidak valid: %s → %s.',
                        $this->stageLabel($lockedItem->status),
                        $this->stageLabel($to),
                    ),
                ]);
            }

            $from = $lockedItem->status;
            $lockedItem->update(['status' => $to]);

            ItemStatusHistory::query()->create([
                'order_item_id' => $lockedItem->id,
                'from_status' => $from,
                'to_status' => $to,
                'note' => $note,
                'changed_by' => $userId ?? auth()->id(),
            ]);

            $this->refreshOrderStatus($order);
        });
    }

    public function refreshOrderStatus(Order $order): void
    {
        if (in_array($order->status, [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED], true)) {
            return;
        }

        $statuses = $order->items()->pluck('status');

        if ($statuses->isEmpty()) {
            return;
        }

        $order->update([
            'status' => $statuses->every(fn (string $status): bool => $status === OrderItem::STATUS_READY)
                ? Order::STATUS_READY
                : Order::STATUS_IN_PROCESS,
        ]);
    }

    /** @return array<int, string> */
    public function stageOrder(): array
    {
        return array_keys(self::LABELS);
    }
}
