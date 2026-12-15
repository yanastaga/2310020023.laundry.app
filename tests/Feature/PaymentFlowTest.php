<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\CashSession;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Service;
use App\Models\User;
use App\Services\ItemStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $cashier;

    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->cashier = User::query()->where('email', 'kasir.bjm@laundry.test')->firstOrFail();
        $this->branch = Branch::query()->where('code', 'BJM')->firstOrFail();
        $this->actingAs($this->cashier)->withSession(['active_branch_id' => $this->branch->id]);
    }

    public function test_partial_payment_updates_order_status_and_remaining_amount(): void
    {
        $this->openCashSession();
        $order = $this->makeOrder();

        $this->post(route('payments.store', $order), $this->paymentPayload($this->cashMethod(), 10000))
            ->assertRedirect(route('orders.show', $order));

        $order->refresh();

        $this->assertSame(Order::PAYMENT_PARTIAL, $order->payment_status);
        $this->assertSame(10000, $order->paidAmount());
        $this->assertSame(14000, $order->remainingAmount());
    }

    public function test_full_qris_payment_updates_order_to_paid_without_cash_session(): void
    {
        $order = $this->makeOrder();
        $this->get(route('payments.create', $order))
            ->assertOk()
            ->assertSeeText('Sisa tagihan')
            ->assertSee('name="idempotency_key"', false);

        $this->post(route('payments.store', $order), $this->paymentPayload($this->qrisMethod(), $order->total_amount))
            ->assertRedirect(route('orders.show', $order));

        $order->refresh();

        $this->assertSame(Order::PAYMENT_PAID, $order->payment_status);
        $this->assertTrue($order->isFullyPaid());
        $this->assertSame(0, $order->remainingAmount());
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'payment_number' => 'PAY-BJM-'.now($this->branch->timezone)->format('Ymd').'-000001',
            'cash_session_id' => null,
        ]);
    }

    public function test_idempotency_prevents_duplicate_payment_rows(): void
    {
        $order = $this->makeOrder();
        $payload = $this->paymentPayload($this->qrisMethod(), 10000);

        $this->post(route('payments.store', $order), $payload)->assertRedirect();
        $this->post(route('payments.store', $order), $payload)->assertRedirect();

        $this->assertSame(1, Payment::query()->where('order_id', $order->id)->count());
        $this->assertSame(10000, $order->fresh()->paidAmount());
    }

    public function test_idempotency_key_cannot_be_reused_for_another_order(): void
    {
        $firstOrder = $this->makeOrder();
        $secondOrder = $this->makeOrder();
        $payload = $this->paymentPayload($this->qrisMethod(), 10000);

        $this->post(route('payments.store', $firstOrder), $payload)->assertRedirect();
        $this->post(route('payments.store', $secondOrder), $payload)->assertSessionHasErrors('idempotency_key');

        $this->assertSame(1, Payment::query()->count());
        $this->assertSame(0, $secondOrder->fresh()->paidAmount());
    }

    public function test_overpayment_is_rejected(): void
    {
        $order = $this->makeOrder();

        $this->post(route('payments.store', $order), $this->paymentPayload($this->qrisMethod(), $order->total_amount + 1))
            ->assertSessionHasErrors('amount');

        $this->assertSame(0, Payment::query()->where('order_id', $order->id)->count());
        $this->assertSame(Order::PAYMENT_UNPAID, $order->fresh()->payment_status);
    }

    public function test_cash_payment_requires_open_session_and_qris_does_not(): void
    {
        $order = $this->makeOrder();

        $this->post(route('payments.store', $order), $this->paymentPayload($this->cashMethod(), 10000))
            ->assertSessionHasErrors('cash_session');
        $this->assertSame(0, Payment::query()->where('order_id', $order->id)->count());

        $this->post(route('payments.store', $order), $this->paymentPayload($this->qrisMethod(), 10000))
            ->assertRedirect();

        $this->assertSame(1, Payment::query()->where('order_id', $order->id)->count());
    }

    public function test_cash_session_can_only_be_opened_once_until_closed(): void
    {
        $this->openCashSession(100000);
        $this->get(route('cash-sessions.index'))
            ->assertOk()
            ->assertSeeText('Sesi aktif')
            ->assertSeeText('Riwayat sesi');

        $this->post(route('cash-sessions.store'), ['opening_balance' => 200000])
            ->assertSessionHasErrors('opening_balance');

        $this->assertSame(1, CashSession::query()
            ->where('branch_id', $this->branch->id)
            ->where('kasir_id', $this->cashier->id)
            ->where('status', CashSession::STATUS_OPEN)
            ->count());
    }

    public function test_closing_session_calculates_expected_balance_and_difference(): void
    {
        $session = $this->openCashSession(100000);
        $order = $this->makeOrder();
        $this->post(route('payments.store', $order), $this->paymentPayload($this->cashMethod(), $order->total_amount))
            ->assertRedirect();

        $this->get(route('cash-sessions.close-form', $session))
            ->assertOk()
            ->assertSeeText('Expected (sistem)');

        $this->post(route('cash-sessions.close', $session), [
            'actual_balance' => 123500,
            'notes' => 'Selisih kurang Rp 500',
        ])->assertRedirect(route('cash-sessions.index'))->assertSessionHas('success');

        $session->refresh();

        $this->assertSame(CashSession::STATUS_CLOSED, $session->status);
        $this->assertSame(124000, $session->expected_balance);
        $this->assertSame(123500, $session->actual_balance);
        $this->assertSame(-500, $session->difference_amount);
    }

    public function test_cashier_cannot_close_another_cashiers_session(): void
    {
        $session = $this->openCashSession();
        $otherCashier = User::query()->where('email', 'operator.bjm@laundry.test')->firstOrFail();
        $this->actingAs($otherCashier)->withSession(['active_branch_id' => $this->branch->id]);

        $this->post(route('cash-sessions.close', $session), ['actual_balance' => 100000])->assertForbidden();
        $this->assertSame(CashSession::STATUS_OPEN, $session->fresh()->status);
    }

    public function test_handover_requires_ready_and_fully_paid_order(): void
    {
        $this->openCashSession();
        $order = $this->makeOrder();
        $item = $order->items()->firstOrFail();
        $statusService = app(ItemStatusService::class);

        while (($nextStage = $statusService->nextStage($item->fresh())) !== null) {
            $statusService->transition($item->fresh(), $nextStage, null, $this->cashier->id);
        }

        $this->assertSame(Order::STATUS_READY, $order->fresh()->status);
        $this->post(route('production.handover', $order))
            ->assertRedirect(route('production.show', $order))
            ->assertSessionHas('error', 'Order belum lunas. Catat pelunasan terlebih dahulu.');
        $this->assertSame(Order::STATUS_READY, $order->fresh()->status);

        $this->post(route('payments.store', $order), $this->paymentPayload($this->cashMethod(), $order->total_amount))
            ->assertRedirect();
        $this->post(route('production.handover', $order))
            ->assertRedirect(route('orders.show', $order));

        $this->assertSame(Order::STATUS_COMPLETED, $order->fresh()->status);
    }

    public function test_cashier_cannot_view_or_pay_another_branch_order(): void
    {
        $order = $this->makeOrder();
        $samarindaCashier = User::query()->where('email', 'kasir.smd@laundry.test')->firstOrFail();
        $samarinda = Branch::query()->where('code', 'SMD')->firstOrFail();
        $this->actingAs($samarindaCashier)->withSession(['active_branch_id' => $samarinda->id]);

        $this->get(route('payments.create', $order))->assertForbidden();
        $this->post(route('payments.store', $order), $this->paymentPayload($this->qrisMethod(), 10000))->assertForbidden();
        $this->assertSame(0, Payment::query()->count());
    }

    public function test_order_detail_shows_payment_summary_and_history(): void
    {
        $order = $this->makeOrder();
        $this->post(route('payments.store', $order), $this->paymentPayload($this->qrisMethod(), 10000));

        $this->get(route('orders.show', $order))
            ->assertOk()
            ->assertSeeText('Pembayaran')
            ->assertSeeText('PAY-BJM-')
            ->assertSeeText('QRIS')
            ->assertSeeText('Sisa tagihan');
    }

    private function makeOrder(int $quantity = 3): Order
    {
        $customer = Customer::query()->where('phone', '081200000001')->firstOrFail();
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();

        $this->post(route('orders.store'), [
            'customer_id' => $customer->id,
            'items' => [['service_id' => $service->id, 'quantity' => $quantity]],
        ])->assertSessionHas('success');

        return Order::query()->latest('id')->firstOrFail();
    }

    private function openCashSession(int $openingBalance = 100000): CashSession
    {
        $this->post(route('cash-sessions.store'), ['opening_balance' => $openingBalance])
            ->assertRedirect(route('cash-sessions.index'))
            ->assertSessionHas('success');

        return CashSession::query()
            ->where('branch_id', $this->branch->id)
            ->where('kasir_id', $this->cashier->id)
            ->where('status', CashSession::STATUS_OPEN)
            ->firstOrFail();
    }

    private function cashMethod(): PaymentMethod
    {
        return PaymentMethod::query()->where('code', 'CASH')->firstOrFail();
    }

    private function qrisMethod(): PaymentMethod
    {
        return PaymentMethod::query()->where('code', 'QRIS')->firstOrFail();
    }

    /** @return array{payment_method_id: int, amount: int, idempotency_key: string} */
    private function paymentPayload(PaymentMethod $method, int $amount): array
    {
        return [
            'payment_method_id' => $method->id,
            'amount' => $amount,
            'idempotency_key' => (string) Str::uuid(),
        ];
    }
}
