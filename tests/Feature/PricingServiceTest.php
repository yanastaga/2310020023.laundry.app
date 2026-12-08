<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchServicePrice;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Services\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PricingServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_uses_service_base_price_when_branch_has_no_price(): void
    {
        $this->travelTo(Carbon::parse('2026-06-01 12:00:00', 'Asia/Makassar'));
        [$branch, $service] = $this->branchAndService();

        $price = app(PricingService::class)->priceFor($branch->id, $service->id, now());

        $this->assertSame(8000, $price);
    }

    public function test_uses_branch_price_when_requested_time_is_within_its_period(): void
    {
        $this->travelTo(Carbon::parse('2026-06-01 12:00:00', 'Asia/Makassar'));
        [$branch, $service] = $this->branchAndService();
        BranchServicePrice::create([
            'branch_id' => $branch->id,
            'service_id' => $service->id,
            'price' => 8800,
            'effective_from' => '2026-01-01 00:00:00',
            'effective_until' => '2026-12-31 23:59:59',
        ]);

        $price = app(PricingService::class)->priceFor($branch->id, $service->id, now());

        $this->assertSame(8800, $price);
    }

    public function test_falls_back_to_base_price_before_branch_price_starts(): void
    {
        $this->travelTo(Carbon::parse('2026-05-01 12:00:00', 'Asia/Makassar'));
        [$branch, $service] = $this->branchAndService();
        BranchServicePrice::create([
            'branch_id' => $branch->id,
            'service_id' => $service->id,
            'price' => 8800,
            'effective_from' => '2026-06-01 00:00:00',
        ]);

        $price = app(PricingService::class)->priceFor($branch->id, $service->id, now());

        $this->assertSame(8000, $price);
    }

    public function test_falls_back_to_base_price_after_branch_price_expires(): void
    {
        $this->travelTo(Carbon::parse('2026-06-01 12:00:00', 'Asia/Makassar'));
        [$branch, $service] = $this->branchAndService();
        BranchServicePrice::create([
            'branch_id' => $branch->id,
            'service_id' => $service->id,
            'price' => 8800,
            'effective_from' => '2026-01-01 00:00:00',
            'effective_until' => '2026-05-31 23:59:59',
        ]);

        $price = app(PricingService::class)->priceFor($branch->id, $service->id, now());

        $this->assertSame(8000, $price);
    }

    private function serviceWithBasePrice(int $basePrice): Service
    {
        $category = ServiceCategory::create(['name' => 'Laundry', 'is_active' => true]);

        return Service::create([
            'category_id' => $category->id,
            'code' => 'KIL-CS',
            'name' => 'Cuci Setrika',
            'unit' => 'kg',
            'base_price' => $basePrice,
            'minimum_quantity' => 2,
            'quantity_step' => 0.1,
            'estimated_hours' => 48,
            'is_active' => true,
        ]);
    }

    /** @return array{Branch, Service} */
    private function branchAndService(): array
    {
        $branch = Branch::create(['code' => 'SMD', 'name' => 'Samarinda']);

        return [$branch, $this->serviceWithBasePrice(8000)];
    }
}
