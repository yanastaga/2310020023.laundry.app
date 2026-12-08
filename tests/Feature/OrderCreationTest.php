<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchServicePrice;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Role;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OrderCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_multi_item_order_using_server_prices_and_snapshots(): void
    {
        $this->travelTo(Carbon::parse('2026-12-08 10:00:00', 'Asia/Makassar'));
        $branch = $this->signInAsCashier('BJM');
        $customer = Customer::query()->where('phone', '081200000001')->firstOrFail();
        $wash = Service::query()->where('code', 'KIL-CS')->firstOrFail();
        $shirt = Service::query()->where('code', 'STN-KMJ')->firstOrFail();

        $response = $this->post(route('orders.store'), [
            'customer_id' => $customer->id,
            'items' => [
                ['service_id' => $wash->id, 'quantity' => 3, 'item_notes' => null, 'unit_price' => 1],
                ['service_id' => $shirt->id, 'quantity' => 2, 'item_notes' => 'Kemeja putih', 'subtotal' => 1],
            ],
            'total_amount' => 1,
        ]);

        $order = Order::query()->with('items')->firstOrFail();

        $response->assertRedirect(route('orders.show', $order));
        $response->assertSessionHas('success');
        $this->assertSame('LDR-BJM-20261208-000001', $order->order_number);
        $this->assertSame($branch->id, $order->branch_id);
        $this->assertSame($customer->id, $order->customer_id);
        $this->assertSame(54000, $order->total_amount);
        $this->assertSame(Order::PAYMENT_UNPAID, $order->payment_status);
        $this->assertCount(2, $order->items);
        $this->assertSame('Cuci Setrika Kiloan', $order->items[0]->service_name_snapshot);
        $this->assertSame('kg', $order->items[0]->unit_snapshot);
        $this->assertSame(8000, $order->items[0]->unit_price);
        $this->assertSame(15000, $order->items[1]->unit_price);
        $this->assertSame(30000, $order->items[1]->subtotal);

        $this->get(route('orders.show', $order))->assertOk()->assertSeeText($order->order_number);
        $this->get(route('orders.print', $order))->assertOk()->assertSee('58mm', false)->assertSeeText($order->order_number);
    }

    public function test_keeps_existing_order_snapshot_when_master_price_changes(): void
    {
        $this->travelTo(Carbon::parse('2026-12-08 10:00:00', 'Asia/Makassar'));
        $this->signInAsCashier('BJM');
        $customer = Customer::query()->where('phone', '081200000001')->firstOrFail();
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();

        $this->post(route('orders.store'), $this->payload($customer, $service, 3))->assertSessionHas('success');
        $order = Order::query()->with('items')->firstOrFail();
        $service->update(['base_price' => 15000]);

        $order->refresh();
        $order->load('items');

        $this->assertSame(24000, $order->total_amount);
        $this->assertSame(8000, $order->items->first()->unit_price);
        $this->assertSame('Cuci Setrika Kiloan', $order->items->first()->service_name_snapshot);

        $this->post(route('orders.store'), $this->payload($customer, $service, 3))->assertSessionHas('success');
        $newOrder = Order::query()->latest('id')->with('items')->firstOrFail();

        $this->assertSame(45000, $newOrder->total_amount);
        $this->assertSame(15000, $newOrder->items->first()->unit_price);
    }

    public function test_uses_effective_branch_price_when_creating_order(): void
    {
        $this->travelTo(Carbon::parse('2026-12-08 10:00:00', 'Asia/Makassar'));
        $branch = $this->signInAsCashier('SMD');
        $customer = Customer::query()->where('phone', '081200000001')->firstOrFail();
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();

        $this->post(route('orders.store'), $this->payload($customer, $service, 3))->assertSessionHas('success');
        $order = Order::query()->with('items')->firstOrFail();

        $this->assertSame($branch->id, $order->branch_id);
        $this->assertSame(26400, $order->total_amount);
        $this->assertSame(8800, $order->items->first()->unit_price);
    }

    public function test_displays_effective_branch_price_on_order_form(): void
    {
        $this->signInAsCashier('SMD');

        $this->get(route('orders.create'))
            ->assertOk()
            ->assertSeeText('Cabang Samarinda')
            ->assertSee('8800', false);
    }

    public function test_rejects_quantity_below_service_minimum(): void
    {
        $branch = $this->signInAsCashier('BJM');
        $customer = Customer::query()->where('phone', '081200000001')->firstOrFail();
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();

        $response = $this->postJson(route('orders.store'), $this->payload($customer, $service, 1));

        $response->assertUnprocessable()->assertJsonValidationErrors('items.0.quantity');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseMissing('order_sequences', ['branch_id' => $branch->id, 'period' => now('Asia/Makassar')->format('Ymd')]);
    }

    public function test_rejects_quantity_that_is_not_a_multiple_of_service_step(): void
    {
        $this->signInAsCashier('BJM');
        $customer = Customer::query()->where('phone', '081200000001')->firstOrFail();
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();

        $this->postJson(route('orders.store'), $this->payload($customer, $service, '2.25'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items.0.quantity');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_rejects_inactive_service(): void
    {
        $this->signInAsCashier('BJM');
        $customer = Customer::query()->where('phone', '081200000001')->firstOrFail();
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();
        $service->update(['is_active' => false]);

        $this->postJson(route('orders.store'), $this->payload($customer, $service, 3))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items.0.service_id');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_rejects_invalid_customer(): void
    {
        $this->signInAsCashier('BJM');
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();

        $this->postJson(route('orders.store'), [
            'customer_id' => 999999,
            'items' => [['service_id' => $service->id, 'quantity' => 3]],
        ])->assertUnprocessable()->assertJsonValidationErrors('customer_id');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_deactivates_customer_instead_of_deleting_order_history(): void
    {
        $this->signInAsCashier('BJM');
        $customer = Customer::query()->where('phone', '081200000001')->firstOrFail();
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();

        $this->post(route('orders.store'), $this->payload($customer, $service, 2))->assertSessionHas('success');

        $this->delete(route('customers.destroy', $customer))->assertRedirectToRoute('customers.index');

        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'is_active' => false]);
        $this->assertDatabaseHas('orders', ['customer_id' => $customer->id]);
    }

    public function test_deactivates_service_instead_of_deleting_order_snapshot(): void
    {
        $branch = $this->signInAsCashier('BJM');
        $customer = Customer::query()->where('phone', '081200000001')->firstOrFail();
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();

        $this->post(route('orders.store'), $this->payload($customer, $service, 2))->assertSessionHas('success');
        $owner = User::factory()->create();
        $owner->role()->associate(Role::query()->create(['name' => 'owner']));
        $owner->save();
        $owner->branches()->attach($branch, ['is_default' => true]);
        $this->actingAs($owner)->withSession(['active_branch_id' => $branch->id]);

        $this->delete(route('services.destroy', $service))->assertRedirectToRoute('services.index');

        $this->assertDatabaseHas('services', ['id' => $service->id, 'is_active' => false]);
        $this->assertDatabaseHas('order_items', [
            'service_id' => $service->id,
            'service_name_snapshot' => 'Cuci Setrika Kiloan',
            'unit_price' => 8000,
        ]);
    }

    public function test_generates_sequential_daily_order_numbers(): void
    {
        $this->travelTo(Carbon::parse('2026-12-08 10:00:00', 'Asia/Makassar'));
        $this->signInAsCashier('BJM');
        $customer = Customer::query()->where('phone', '081200000001')->firstOrFail();
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();

        $this->post(route('orders.store'), $this->payload($customer, $service, 2))->assertSessionHas('success');
        $this->post(route('orders.store'), $this->payload($customer, $service, 2))->assertSessionHas('success');

        $this->assertDatabaseHas('orders', ['order_number' => 'LDR-BJM-20261208-000001']);
        $this->assertDatabaseHas('orders', ['order_number' => 'LDR-BJM-20261208-000002']);
    }

    public function test_forbids_cashier_from_opening_another_branch_order(): void
    {
        $this->signInAsCashier('BJM');
        $customer = Customer::query()->where('phone', '081200000001')->firstOrFail();
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();

        $this->post(route('orders.store'), $this->payload($customer, $service, 2))->assertSessionHas('success');
        $order = Order::query()->firstOrFail();
        $samarindaCashier = User::query()->where('email', 'kasir.smd@laundry.test')->firstOrFail();
        $samarinda = Branch::query()->where('code', 'SMD')->firstOrFail();
        $this->actingAs($samarindaCashier)->withSession(['active_branch_id' => $samarinda->id]);

        $this->get(route('orders.show', $order))->assertForbidden();
        $this->get(route('orders.print', $order))->assertForbidden();
    }

    public function test_filters_order_list_by_customer_id(): void
    {
        $this->signInAsCashier('BJM');
        $firstCustomer = Customer::query()->where('phone', '081200000001')->firstOrFail();
        $secondCustomer = Customer::query()->where('phone', '081200000002')->firstOrFail();
        $service = Service::query()->where('code', 'KIL-CS')->firstOrFail();

        $this->post(route('orders.store'), $this->payload($firstCustomer, $service, 2))->assertSessionHas('success');
        $this->post(route('orders.store'), $this->payload($secondCustomer, $service, 2))->assertSessionHas('success');
        $firstOrder = Order::query()->where('customer_id', $firstCustomer->id)->firstOrFail();

        $this->get(route('orders.index', ['customer_id' => $firstCustomer->id]))
            ->assertOk()
            ->assertSeeText($firstOrder->order_number)
            ->assertViewHas('orders', fn ($orders): bool => $orders->total() === 1
                && $orders->first()->customer_id === $firstCustomer->id);
    }

    /** @return array<string, mixed> */
    private function payload(Customer $customer, Service $service, int|string $quantity): array
    {
        return [
            'customer_id' => $customer->id,
            'items' => [['service_id' => $service->id, 'quantity' => $quantity]],
        ];
    }

    private function signInAsCashier(string $branchCode): Branch
    {
        $this->prepareOrderFixtures();
        $branch = Branch::query()->where('code', $branchCode)->firstOrFail();
        $user = User::query()->where('email', 'kasir.'.strtolower($branchCode).'@laundry.test')->firstOrFail();

        $this->actingAs($user)->withSession(['active_branch_id' => $branch->id]);

        return $branch;
    }

    private function prepareOrderFixtures(): void
    {
        $role = Role::query()->firstOrCreate(['name' => 'kasir']);
        $branches = collect([
            'BJM' => 'Cabang Balikpapan',
            'SMD' => 'Cabang Samarinda',
        ])->map(function (string $name, string $code): Branch {
            return Branch::query()->firstOrCreate(
                ['code' => $code],
                ['name' => $name, 'timezone' => 'Asia/Makassar', 'is_active' => true],
            );
        });

        foreach ($branches as $code => $branch) {
            $user = User::factory()->create([
                'email' => 'kasir.'.strtolower($code).'@laundry.test',
                'name' => 'Kasir '.$code,
            ]);
            $user->role()->associate($role);
            $user->save();
            $user->branches()->attach($branch, ['is_default' => true]);
        }

        foreach ([
            '081200000001' => 'Pelanggan Pertama',
            '081200000002' => 'Pelanggan Kedua',
        ] as $phone => $name) {
            Customer::query()->firstOrCreate(
                ['phone' => $phone],
                ['name' => $name, 'type' => 'umum', 'is_active' => true],
            );
        }

        $kiloan = ServiceCategory::query()->firstOrCreate(
            ['name' => 'Kiloan'],
            ['description' => 'Laundry kiloan', 'sort_order' => 1, 'is_active' => true],
        );
        $satuan = ServiceCategory::query()->firstOrCreate(
            ['name' => 'Satuan'],
            ['description' => 'Laundry satuan', 'sort_order' => 2, 'is_active' => true],
        );
        $wash = Service::query()->firstOrCreate(
            ['code' => 'KIL-CS'],
            [
                'category_id' => $kiloan->id,
                'name' => 'Cuci Setrika Kiloan',
                'unit' => 'kg',
                'base_price' => 8000,
                'minimum_quantity' => 2,
                'quantity_step' => 0.1,
                'estimated_hours' => 48,
                'is_active' => true,
            ],
        );
        Service::query()->firstOrCreate(
            ['code' => 'STN-KMJ'],
            [
                'category_id' => $satuan->id,
                'name' => 'Kemeja',
                'unit' => 'pcs',
                'base_price' => 15000,
                'minimum_quantity' => 1,
                'quantity_step' => 1,
                'estimated_hours' => 48,
                'is_active' => true,
            ],
        );

        BranchServicePrice::query()->updateOrCreate(
            [
                'branch_id' => $branches['SMD']->id,
                'service_id' => $wash->id,
                'effective_from' => '2026-01-01 00:00:00',
            ],
            ['price' => 8800, 'effective_until' => null],
        );
    }
}
