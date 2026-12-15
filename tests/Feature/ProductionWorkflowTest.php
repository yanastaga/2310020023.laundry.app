<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentMethod;
use App\Models\Role;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Services\ItemStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProductionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    private Branch $otherBranch;

    private Customer $customer;

    private Service $kiloanService;

    private Service $shirtService;

    private User $cashier;

    private PaymentMethod $qrisMethod;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::query()->create(['name' => 'kasir']);
        $this->branch = Branch::query()->create([
            'code' => 'BJM',
            'name' => 'Cabang Balikpapan',
            'timezone' => 'Asia/Makassar',
            'is_active' => true,
        ]);
        $this->otherBranch = Branch::query()->create([
            'code' => 'SMD',
            'name' => 'Cabang Samarinda',
            'timezone' => 'Asia/Makassar',
            'is_active' => true,
        ]);
        $this->cashier = User::factory()->create(['name' => 'Kasir Balikpapan']);
        $this->cashier->role()->associate($role);
        $this->cashier->save();
        $this->cashier->branches()->attach($this->branch, ['is_default' => true]);
        $this->customer = Customer::query()->create([
            'name' => 'Pelanggan Uji',
            'phone' => '081200000001',
            'type' => 'umum',
            'is_active' => true,
        ]);

        $kiloan = ServiceCategory::query()->create([
            'name' => 'Kiloan',
            'description' => 'Laundry kiloan',
            'sort_order' => 1,
            'is_active' => true,
            'production_stages' => ['received', 'washing', 'drying', 'ironing', 'packing', 'quality_check', 'ready'],
        ]);
        $satuan = ServiceCategory::query()->create([
            'name' => 'Satuan',
            'description' => 'Laundry satuan',
            'sort_order' => 2,
            'is_active' => true,
            'production_stages' => ['received', 'item_check', 'washing', 'ironing', 'packing', 'quality_check', 'ready'],
        ]);

        $this->kiloanService = Service::query()->create([
            'category_id' => $kiloan->id,
            'code' => 'KIL-CS',
            'name' => 'Cuci Setrika Kiloan',
            'unit' => 'kg',
            'base_price' => 8000,
            'minimum_quantity' => 2,
            'quantity_step' => 0.1,
            'estimated_hours' => 48,
            'is_active' => true,
        ]);
        $this->shirtService = Service::query()->create([
            'category_id' => $satuan->id,
            'code' => 'STN-KMJ',
            'name' => 'Kemeja',
            'unit' => 'pcs',
            'base_price' => 15000,
            'minimum_quantity' => 1,
            'quantity_step' => 1,
            'estimated_hours' => 48,
            'is_active' => true,
        ]);

        $this->actingAs($this->cashier)->withSession(['active_branch_id' => $this->branch->id]);
        $this->qrisMethod = PaymentMethod::query()->create([
            'code' => 'QRIS',
            'name' => 'QRIS',
            'type' => 'qris',
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }

    public function test_advance_creates_history_and_moves_order_to_in_process(): void
    {
        $order = $this->createOrder();
        $item = $this->createItem($order, $this->kiloanService);

        $this->post(route('production.advance', [$order, $item]), ['note' => 'Mulai dicuci'])
            ->assertRedirect(route('production.show', $order));

        $this->assertSame(OrderItem::STATUS_WASHING, $item->fresh()->status);
        $this->assertSame(Order::STATUS_IN_PROCESS, $order->fresh()->status);
        $this->assertDatabaseHas('item_status_histories', [
            'order_item_id' => $item->id,
            'from_status' => OrderItem::STATUS_RECEIVED,
            'to_status' => OrderItem::STATUS_WASHING,
            'note' => 'Mulai dicuci',
            'changed_by' => $this->cashier->id,
        ]);
    }

    public function test_category_stages_determine_the_next_production_step(): void
    {
        $order = $this->createOrder();
        $kiloanItem = $this->createItem($order, $this->kiloanService);
        $shirtItem = $this->createItem($order, $this->shirtService);
        $statusService = app(ItemStatusService::class);

        $this->assertSame(OrderItem::STATUS_WASHING, $statusService->nextStage($kiloanItem));
        $this->assertSame(OrderItem::STATUS_ITEM_CHECK, $statusService->nextStage($shirtItem));
    }

    public function test_order_becomes_ready_only_when_every_item_is_ready(): void
    {
        $order = $this->createOrder();
        $firstItem = $this->createItem($order, $this->kiloanService);
        $secondItem = $this->createItem($order, $this->shirtService);
        $this->moveItemToReady($firstItem);

        $this->assertSame(Order::STATUS_IN_PROCESS, $order->fresh()->status);

        $this->moveItemToReady($secondItem);

        $this->assertSame(Order::STATUS_READY, $order->fresh()->status);
        $this->assertSame(OrderItem::STATUS_READY, $firstItem->fresh()->status);
        $this->assertSame(OrderItem::STATUS_READY, $secondItem->fresh()->status);
    }

    public function test_invalid_transition_is_rejected_without_writing_history(): void
    {
        $order = $this->createOrder();
        $item = $this->createItem($order, $this->kiloanService);

        try {
            app(ItemStatusService::class)->transition($item, OrderItem::STATUS_READY, null, $this->cashier->id);
            $this->fail('Expected an invalid transition to be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $this->assertSame(OrderItem::STATUS_RECEIVED, $item->fresh()->status);
        $this->assertDatabaseCount('item_status_histories', 0);
    }

    public function test_regress_requires_a_note_and_records_the_reason(): void
    {
        $order = $this->createOrder();
        $item = $this->createItem($order, $this->kiloanService);
        app(ItemStatusService::class)->transition($item, OrderItem::STATUS_WASHING, null, $this->cashier->id);

        $this->post(route('production.regress', [$order, $item]), [])
            ->assertSessionHasErrors('note');

        $this->assertSame(OrderItem::STATUS_WASHING, $item->fresh()->status);

        $this->post(route('production.regress', [$order, $item]), ['note' => 'Salah klik'])
            ->assertRedirect(route('production.show', $order));

        $this->assertSame(OrderItem::STATUS_RECEIVED, $item->fresh()->status);
        $this->assertDatabaseHas('item_status_histories', [
            'order_item_id' => $item->id,
            'from_status' => OrderItem::STATUS_WASHING,
            'to_status' => OrderItem::STATUS_RECEIVED,
            'note' => 'Salah klik',
        ]);
    }

    public function test_handover_requires_ready_and_marks_order_completed(): void
    {
        $order = $this->createOrder();
        $item = $this->createItem($order, $this->kiloanService);

        $this->post(route('production.handover', $order))
            ->assertRedirect(route('production.show', $order))
            ->assertSessionHas('error');
        $this->assertSame(Order::STATUS_RECEIVED, $order->fresh()->status);

        $this->moveItemToReady($item);
        $this->post(route('payments.store', $order), [
            'payment_method_id' => $this->qrisMethod->id,
            'amount' => $order->total_amount,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect(route('orders.show', $order));

        $this->post(route('production.handover', $order))
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame(Order::STATUS_COMPLETED, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->completed_at);
        $this->assertNotNull($order->fresh()->picked_up_at);
    }

    public function test_production_board_is_scoped_to_the_active_branch(): void
    {
        $branchOrder = $this->createOrder($this->branch, 'BJM-001');
        $otherBranchOrder = $this->createOrder($this->otherBranch, 'SMD-001');
        $this->createItem($branchOrder, $this->kiloanService);
        $this->createItem($otherBranchOrder, $this->kiloanService);

        $this->get(route('production.index'))
            ->assertOk()
            ->assertSeeText('BJM-001')
            ->assertDontSeeText('SMD-001');

        $this->get(route('production.show', $branchOrder))
            ->assertOk()
            ->assertSeeText('Cuci Setrika Kiloan')
            ->assertSeeText('Belum ada riwayat perubahan status.');

        $this->get(route('production.show', $otherBranchOrder))->assertForbidden();
    }

    public function test_order_detail_displays_read_only_item_production_status(): void
    {
        $order = $this->createOrder();
        $this->createItem($order, $this->kiloanService);

        $this->get(route('orders.show', $order))
            ->assertOk()
            ->assertSeeText('Status Produksi')
            ->assertSeeText('Cuci Setrika Kiloan')
            ->assertSeeText('Diterima')
            ->assertSee(route('production.show', $order), false);
    }

    public function test_owner_can_configure_category_stages_but_cannot_remove_the_qc_gate(): void
    {
        $category = $this->kiloanService->category;
        $owner = User::factory()->create();
        $owner->role()->associate(Role::query()->create(['name' => 'owner']));
        $owner->save();
        $this->actingAs($owner)->withSession(['active_branch_id' => $this->branch->id]);
        $this->get(route('service-categories.edit', $category))
            ->assertOk()
            ->assertSeeText('Tahapan produksi')
            ->assertSee('name="production_stages[]"', false);

        $categoryPayload = [
            'name' => $category->name,
            'description' => $category->description,
            'sort_order' => $category->sort_order,
            'is_active' => true,
        ];

        $this->put(route('service-categories.update', $category), [
            ...$categoryPayload,
            'production_stages' => ['received', 'washing', 'ready'],
        ])->assertSessionHasErrors('production_stages');

        $this->put(route('service-categories.update', $category), [
            ...$categoryPayload,
            'production_stages' => ['received', 'washing', 'finishing', 'quality_check', 'ready'],
        ])->assertRedirect(route('service-categories.index'));

        $this->assertSame(
            ['received', 'washing', 'finishing', 'quality_check', 'ready'],
            $category->fresh()->production_stages,
        );
    }

    private function createOrder(?Branch $branch = null, ?string $orderNumber = null): Order
    {
        return Order::query()->create([
            'branch_id' => ($branch ?? $this->branch)->id,
            'customer_id' => $this->customer->id,
            'order_number' => $orderNumber ?? 'LDR-BJM-'.fake()->unique()->numerify('########').'-000001',
            'received_at' => now(),
            'estimated_completion_at' => now()->addHours(48),
            'status' => Order::STATUS_RECEIVED,
            'payment_status' => Order::PAYMENT_UNPAID,
            'subtotal' => 10000,
            'discount_amount' => 0,
            'additional_fee' => 0,
            'tax_amount' => 0,
            'total_amount' => 10000,
            'created_by' => $this->cashier->id,
        ]);
    }

    private function createItem(Order $order, Service $service): OrderItem
    {
        return OrderItem::query()->create([
            'order_id' => $order->id,
            'service_id' => $service->id,
            'service_name_snapshot' => $service->name,
            'unit_snapshot' => $service->unit,
            'quantity' => 2,
            'unit_price' => 5000,
            'discount_amount' => 0,
            'additional_fee' => 0,
            'subtotal' => 10000,
            'status' => OrderItem::STATUS_RECEIVED,
        ]);
    }

    private function moveItemToReady(OrderItem $item): void
    {
        $statusService = app(ItemStatusService::class);

        while (($nextStage = $statusService->nextStage($item->fresh())) !== null) {
            $statusService->transition($item->fresh(), $nextStage, null, $this->cashier->id);
        }
    }
}
