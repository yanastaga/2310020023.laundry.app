<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReportScopeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_kasir_report_ignores_requested_other_branch(): void
    {
        $balikpapan = Branch::query()->where('code', 'BJM')->firstOrFail();
        $samarinda = Branch::query()->where('code', 'SMD')->firstOrFail();
        $this->makeOrder($balikpapan, 12000);
        $this->makeOrder($samarinda, 87000);

        $this->loginCashier($balikpapan);
        $this->get(route('reports.sales', ['branch_id' => $samarinda->id]))
            ->assertOk()->assertSee('12.000')->assertDontSee('87.000');
    }

    public function test_owner_can_choose_branch_and_open_consolidated_report(): void
    {
        $balikpapan = Branch::query()->where('code', 'BJM')->firstOrFail();
        $samarinda = Branch::query()->where('code', 'SMD')->firstOrFail();
        $this->makeOrder($balikpapan, 12000);
        $this->makeOrder($samarinda, 87000);

        $this->loginOwner($balikpapan);
        $this->get(route('reports.sales', ['branch_id' => $samarinda->id]))
            ->assertOk()->assertSee('87.000')->assertDontSee('12.000');
        $this->get(route('reports.by-branch'))
            ->assertOk()->assertSee('Cabang Balikpapan')->assertSee('Cabang Samarinda')->assertSee('99.000');
    }

    public function test_owner_dashboard_consolidates_five_balikpapan_and_three_samarinda_orders(): void
    {
        $balikpapan = Branch::query()->where('code', 'BJM')->firstOrFail();
        $samarinda = Branch::query()->where('code', 'SMD')->firstOrFail();
        $cashier = User::query()->where('email', 'kasir.bjm@laundry.test')->firstOrFail();
        $cashMethod = PaymentMethod::query()->where('code', 'CASH')->firstOrFail();
        $qrisMethod = PaymentMethod::query()->where('code', 'QRIS')->firstOrFail();

        foreach ([10000, 20000, 30000, 40000, 50000] as $index => $amount) {
            $order = $this->makeOrder($balikpapan, $amount);

            if ($index === 0) {
                $this->makePayment($order, $cashMethod, $cashier, $amount);
            } elseif ($index === 1) {
                $this->makePayment($order, $cashMethod, $cashier, 5000);
            }
        }

        foreach ([60000, 70000, 80000] as $index => $amount) {
            $order = $this->makeOrder($samarinda, $amount);

            if ($index === 0) {
                $this->makePayment($order, $qrisMethod, $cashier, $amount);
            } elseif ($index === 1) {
                $this->makePayment($order, $cashMethod, $cashier, 35000);
            }
        }

        $this->loginOwner($balikpapan);
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('360.000')
            ->assertSee('150.000')
            ->assertSee('210.000')
            ->assertSee('60.000')
            ->assertSee('50.000');
    }

    public function test_by_branch_report_is_owner_only(): void
    {
        $this->loginCashier(Branch::query()->where('code', 'BJM')->firstOrFail());

        $this->get(route('reports.by-branch'))->assertForbidden();
    }

    public function test_sales_report_totals_exclude_cancelled_orders(): void
    {
        $branch = Branch::query()->where('code', 'BJM')->firstOrFail();
        $order = $this->makeOrder($branch, 24000);
        $this->makeOrder($branch, 81000, ['status' => Order::STATUS_CANCELLED]);

        $this->loginCashier($branch);
        $this->get(route('reports.sales', [
            'from' => $order->received_at->toDateString(),
            'to' => $order->received_at->toDateString(),
        ]))->assertOk()->assertSee('24.000')->assertDontSee('81.000');
    }

    public function test_service_report_groups_quantity_and_revenue(): void
    {
        $branch = Branch::query()->where('code', 'BJM')->firstOrFail();
        $order = $this->makeOrder($branch, 18000);
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();
        OrderItem::query()->create([
            'order_id' => $order->id,
            'service_id' => $service->id,
            'service_name_snapshot' => $service->name,
            'unit_snapshot' => $service->unit,
            'quantity' => 1.5,
            'unit_price' => 12000,
            'discount_amount' => 0,
            'additional_fee' => 0,
            'subtotal' => 18000,
            'status' => OrderItem::STATUS_RECEIVED,
        ]);

        $this->loginCashier($branch);
        $this->get(route('reports.by-service'))->assertOk()->assertSee($service->name)->assertSee('1.5')->assertSee('18.000');
    }

    public function test_payment_method_report_counts_successful_payments_only(): void
    {
        $branch = Branch::query()->where('code', 'BJM')->firstOrFail();
        $cashier = User::query()->where('email', 'kasir.bjm@laundry.test')->firstOrFail();
        $order = $this->makeOrder($branch, 30000);
        $this->makePayment($order, PaymentMethod::query()->where('code', 'CASH')->firstOrFail(), $cashier, 5000);
        $this->makePayment($order, PaymentMethod::query()->where('code', 'QRIS')->firstOrFail(), $cashier, 9000, Payment::STATUS_VOIDED);

        $this->loginCashier($branch);
        $this->get(route('reports.by-payment-method'))->assertOk()->assertSee('5.000')->assertDontSee('9.000');
    }

    public function test_receivables_include_only_active_orders_with_remaining_balance(): void
    {
        $branch = Branch::query()->where('code', 'BJM')->firstOrFail();
        $otherBranch = Branch::query()->where('code', 'SMD')->firstOrFail();
        $cashier = User::query()->where('email', 'kasir.bjm@laundry.test')->firstOrFail();
        $partial = $this->makeOrder($branch, 30000);
        $this->makePayment($partial, PaymentMethod::query()->where('code', 'CASH')->firstOrFail(), $cashier, 10000);
        $completed = $this->makeOrder($branch, 25000, ['status' => Order::STATUS_COMPLETED]);
        $cancelled = $this->makeOrder($branch, 20000, ['status' => Order::STATUS_CANCELLED]);
        $foreign = $this->makeOrder($otherBranch, 40000);

        $this->loginCashier($branch);
        $this->get(route('reports.receivables'))
            ->assertOk()->assertSee($partial->order_number)->assertSee('20.000')
            ->assertDontSee($completed->order_number)->assertDontSee($cancelled->order_number)->assertDontSee($foreign->order_number);
    }

    public function test_owner_and_branch_dashboards_render_separately(): void
    {
        $branch = Branch::query()->where('code', 'BJM')->firstOrFail();
        $owner = User::query()->where('email', 'owner@laundry.test')->firstOrFail();
        $cashier = User::query()->where('email', 'kasir.bjm@laundry.test')->firstOrFail();

        $this->actingAs($owner)->withSession(['active_branch_id' => $branch->id])
            ->get(route('dashboard'))->assertOk()->assertSee('Dashboard Owner')->assertSee('Bulan ini');
        $this->actingAs($cashier)->withSession(['active_branch_id' => $branch->id])
            ->get(route('dashboard'))->assertOk()->assertSee('Dashboard Cabang')
            ->assertSee('Antrean produksi')->assertDontSee('Dashboard Owner');
    }

    public function test_branch_dashboard_revenue_includes_only_orders_received_today(): void
    {
        $branch = Branch::query()->where('code', 'BJM')->firstOrFail();
        $this->makeOrder($branch, 12000, ['received_at' => now()]);
        $this->makeOrder($branch, 50000, ['received_at' => now()->subDay()]);
        $this->makeOrder($branch, 70000, ['received_at' => now()->addDay()]);
        $this->loginCashier($branch);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('ordersToday', 1)
            ->assertViewHas('revenueToday', 12000);
    }

    public function test_sales_csv_export_is_downloadable_and_contains_report_data(): void
    {
        $branch = Branch::query()->where('code', 'BJM')->firstOrFail();
        $order = $this->makeOrder($branch, 36000);
        $this->loginCashier($branch);
        $date = $order->received_at->format('Ymd');

        $response = $this->get(route('reports.sales.export', [
            'from' => $order->received_at->toDateString(),
            'to' => $order->received_at->toDateString(),
        ]));

        $response->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->assertHeader('content-disposition', "attachment; filename=penjualan-{$date}-{$date}.csv");
        $this->assertStringContainsString('Omzet akrual', $response->streamedContent());
        $this->assertStringContainsString('36000', $response->streamedContent());
    }

    public function test_owner_cannot_select_inactive_branch_for_reports(): void
    {
        $activeBranch = Branch::query()->where('code', 'BJM')->firstOrFail();
        $inactiveBranch = Branch::query()->create(['code' => 'OFF', 'name' => 'Cabang Nonaktif', 'is_active' => false]);
        $owner = User::query()->where('email', 'owner@laundry.test')->firstOrFail();

        $this->actingAs($owner)->withSession(['active_branch_id' => $activeBranch->id])
            ->get(route('reports.sales', ['branch_id' => $inactiveBranch->id]))
            ->assertStatus(422);
    }

    private function loginCashier(Branch $branch): void
    {
        $cashier = User::query()->where('email', 'kasir.bjm@laundry.test')->firstOrFail();
        $this->actingAs($cashier)->withSession(['active_branch_id' => $branch->id]);
    }

    private function loginOwner(Branch $activeBranch): void
    {
        $owner = User::query()->where('email', 'owner@laundry.test')->firstOrFail();
        $this->actingAs($owner)->withSession(['active_branch_id' => $activeBranch->id]);
    }

    /** @param array<string, mixed> $attributes */
    private function makeOrder(Branch $branch, int $totalAmount, array $attributes = []): Order
    {
        $customer = Customer::query()->firstOrFail();
        $cashier = User::query()->where('email', 'kasir.bjm@laundry.test')->firstOrFail();

        return Order::query()->create(array_merge([
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'order_number' => 'P6-'.Str::uuid(),
            'created_by' => $cashier->id,
            'received_at' => now(),
            'estimated_completion_at' => now()->addHours(24),
            'status' => Order::STATUS_RECEIVED,
            'payment_status' => Order::PAYMENT_UNPAID,
            'subtotal' => $totalAmount,
            'discount_amount' => 0,
            'additional_fee' => 0,
            'tax_amount' => 0,
            'total_amount' => $totalAmount,
        ], $attributes));
    }

    private function makePayment(Order $order, PaymentMethod $method, User $cashier, int $amount, string $status = Payment::STATUS_SUCCESS): Payment
    {
        return Payment::query()->create([
            'order_id' => $order->id,
            'branch_id' => $order->branch_id,
            'payment_method_id' => $method->id,
            'cash_session_id' => null,
            'payment_number' => 'P6-'.Str::uuid(),
            'amount' => $amount,
            'paid_at' => now(),
            'status' => $status,
            'idempotency_key' => (string) Str::uuid(),
            'received_by' => $cashier->id,
        ]);
    }
}
