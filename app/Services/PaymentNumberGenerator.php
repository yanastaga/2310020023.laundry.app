<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\PaymentSequence;

class PaymentNumberGenerator
{
    public function generate(int $branchId): string
    {
        $branch = Branch::query()->lockForUpdate()->findOrFail($branchId);
        $period = now($branch->timezone ?: config('app.timezone'))->format('Ymd');

        PaymentSequence::query()->firstOrCreate(
            ['branch_id' => $branch->id, 'period' => $period],
            ['last_number' => 0],
        );

        $sequence = PaymentSequence::query()
            ->where('branch_id', $branch->id)
            ->where('period', $period)
            ->lockForUpdate()
            ->firstOrFail();
        $sequence->increment('last_number');
        $sequence->refresh();

        return sprintf('PAY-%s-%s-%06d', $branch->code, $period, $sequence->last_number);
    }
}
