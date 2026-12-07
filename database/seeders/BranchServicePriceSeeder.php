<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\BranchServicePrice;
use App\Models\Service;
use Illuminate\Database\Seeder;

class BranchServicePriceSeeder extends Seeder
{
    public function run(): void
    {
        $samarinda = Branch::where('code', 'SMD')->first();

        if ($samarinda === null) {
            return;
        }

        $effectiveFrom = now()->startOfYear();
        $prices = [
            'KIL-CS' => 8800,
            'SPT-DC' => 40000,
        ];

        foreach ($prices as $serviceCode => $price) {
            $service = Service::where('code', $serviceCode)->first();

            if ($service !== null) {
                BranchServicePrice::updateOrCreate(
                    [
                        'branch_id' => $samarinda->id,
                        'service_id' => $service->id,
                        'effective_from' => $effectiveFrom,
                    ],
                    [
                        'price' => $price,
                        'effective_until' => null,
                    ],
                );
            }
        }
    }
}
