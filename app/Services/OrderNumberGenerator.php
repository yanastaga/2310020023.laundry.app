<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\OrderSequence;
use Illuminate\Support\Facades\DB;
use LogicException;

class OrderNumberGenerator
{
    public function generate(int $branchId): string
    {
        if (DB::connection()->transactionLevel() < 1) {
            throw new LogicException('Order numbers must be generated inside a database transaction.');
        }

        $branch = Branch::query()->findOrFail($branchId);
        $period = now($branch->timezone)->format('Ymd');
        $timestamp = now();

        DB::table('order_sequences')->insertOrIgnore([
            'branch_id' => $branch->id,
            'period' => $period,
            'last_number' => 0,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);

        $sequence = OrderSequence::query()
            ->where('branch_id', $branch->id)
            ->where('period', $period)
            ->lockForUpdate()
            ->firstOrFail();

        $nextNumber = (int) $sequence->last_number + 1;
        $sequence->last_number = $nextNumber;
        $sequence->save();

        return sprintf('LDR-%s-%s-%06d', $branch->code, $period, $nextNumber);
    }
}
