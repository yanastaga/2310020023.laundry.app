<?php

namespace App\Services;

use App\Models\BranchServicePrice;
use App\Models\Service;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class PricingService
{
    public function priceFor(int $branchId, int $serviceId, ?CarbonInterface $at = null): int
    {
        $at ??= Carbon::now();

        $branchPrice = BranchServicePrice::query()
            ->where('branch_id', $branchId)
            ->where('service_id', $serviceId)
            ->where('effective_from', '<=', $at)
            ->where(function ($query) use ($at): void {
                $query->whereNull('effective_until')
                    ->orWhere('effective_until', '>=', $at);
            })
            ->orderByDesc('effective_from')
            ->first();

        if ($branchPrice !== null) {
            return (int) $branchPrice->price;
        }

        return (int) (Service::query()->whereKey($serviceId)->value('base_price') ?? 0);
    }

    /** @return array<int, int> */
    public function allForBranch(int $branchId, ?CarbonInterface $at = null): array
    {
        $at ??= Carbon::now();

        return Service::query()
            ->where('is_active', true)
            ->pluck('id')
            ->mapWithKeys(fn (int $serviceId): array => [$serviceId => $this->priceFor($branchId, $serviceId, $at)])
            ->all();
    }
}
