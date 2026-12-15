<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Service;
use App\Services\BranchContext;
use App\Services\OrderNumberGenerator;
use App\Services\PricingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private BranchContext $branchContext,
        private PricingService $pricingService,
        private OrderNumberGenerator $numberGenerator,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(Order::statusLabels()))],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'branch_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $user = $request->user();
        $branches = $this->branchContext->branches($user)->orderBy('branches.name')->get();
        $selectedBranchId = $this->branchContext->active($request)?->id;

        if ($user->isOwner()) {
            $selectedBranchId = null;

            if (filled($filters['branch_id'] ?? null)) {
                $selectedBranchId = (int) $filters['branch_id'];

                abort_unless($this->branchContext->canAccess($user, $selectedBranchId), 403);
            }
        }

        $orders = Order::query()
            ->with('customer')
            ->when($selectedBranchId, fn (Builder $query): Builder => $query->where('branch_id', $selectedBranchId))
            ->when($filters['q'] ?? null, function (Builder $query, string $term): void {
                $query->where(function (Builder $query) use ($term): void {
                    $query->where('order_number', 'like', "%{$term}%")
                        ->orWhereHas('customer', function (Builder $customerQuery) use ($term): void {
                            $customerQuery->where('name', 'like', "%{$term}%")
                                ->orWhere('phone', 'like', "%{$term}%");
                        });
                });
            })
            ->when($filters['customer_id'] ?? null, fn (Builder $query, int $customerId): Builder => $query->where('customer_id', $customerId))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->when($filters['from'] ?? null, fn (Builder $query, string $from): Builder => $query->whereDate('received_at', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to): Builder => $query->whereDate('received_at', '<=', $to))
            ->orderByDesc('received_at')
            ->paginate(20)
            ->withQueryString();

        return view('orders.index', [
            'orders' => $orders,
            'statusLabels' => Order::statusLabels(),
            'customers' => Customer::query()->orderBy('name')->get(),
            'branches' => $branches,
            'selectedBranchId' => $selectedBranchId,
            'isOwner' => $user->isOwner(),
        ]);
    }

    public function create(Request $request): View
    {
        $branch = $this->activeBranch($request);
        $services = Service::query()
            ->with('category')
            ->where('is_active', true)
            ->whereHas('category', fn (Builder $query): Builder => $query->where('is_active', true))
            ->orderBy('name')
            ->get()
            ->map(fn (Service $service): array => [
                'id' => $service->id,
                'code' => $service->code,
                'name' => $service->name,
                'unit' => $service->unit,
                'category' => $service->category->name,
                'minimum_quantity' => $service->minimum_quantity,
                'quantity_step' => $service->quantity_step,
                'estimated_hours' => $service->estimated_hours,
                'price' => $this->pricingService->priceFor($branch->id, $service->id),
            ]);

        return view('orders.create', [
            'activeBranch' => $branch,
            'customers' => Customer::query()->where('is_active', true)->orderBy('name')->get(),
            'services' => $services,
            'defaultEstimate' => now()->addHours(48)->format('Y-m-d\TH:i'),
        ]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $branch = $this->activeBranch($request);
        $data = $request->validated();

        $order = DB::transaction(function () use ($branch, $data, $request): Order {
            $orderNumber = $this->numberGenerator->generate($branch->id);
            $serviceIds = collect($data['items'])->pluck('service_id')->map(fn ($id): int => (int) $id)->unique();
            $services = Service::query()->with('category')->whereIn('id', $serviceIds)->get()->keyBy('id');
            $subtotal = 0;
            $maxEstimatedHours = 0;
            $preparedItems = [];

            foreach ($data['items'] as $index => $itemData) {
                $service = $services->get((int) $itemData['service_id']);

                if ($service === null || ! $service->is_active || ! $service->category->is_active) {
                    throw ValidationException::withMessages([
                        "items.{$index}.service_id" => 'Layanan tidak tersedia atau sudah nonaktif.',
                    ]);
                }

                $quantityMilli = $this->quantityInMilli($itemData['quantity'], $index);
                $minimumMilli = $this->quantityInMilli($service->minimum_quantity, $index, 'minimum_quantity');
                $stepMilli = $this->quantityInMilli($service->quantity_step, $index, 'quantity_step');

                if ($quantityMilli < $minimumMilli) {
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity" => sprintf(
                            'Minimum untuk %s adalah %s %s.',
                            $service->name,
                            $this->formatMilli($minimumMilli),
                            $service->unit,
                        ),
                    ]);
                }

                if ($stepMilli < 1 || $quantityMilli % $stepMilli !== 0) {
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity" => sprintf(
                            'Jumlah %s harus kelipatan %s %s.',
                            $service->name,
                            $this->formatMilli($stepMilli),
                            $service->unit,
                        ),
                    ]);
                }

                $unitPrice = $this->pricingService->priceFor($branch->id, $service->id);
                $lineSubtotal = (int) round($unitPrice * ($quantityMilli / 1000));

                if ($lineSubtotal > PHP_INT_MAX - $subtotal) {
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity" => 'Total order terlalu besar untuk diproses.',
                    ]);
                }

                $subtotal += $lineSubtotal;
                $maxEstimatedHours = max($maxEstimatedHours, $service->estimated_hours);
                $preparedItems[] = [
                    'service_id' => $service->id,
                    'service_name_snapshot' => $service->name,
                    'unit_snapshot' => $service->unit,
                    'quantity' => $this->formatMilli($quantityMilli),
                    'unit_price' => $unitPrice,
                    'discount_amount' => 0,
                    'additional_fee' => 0,
                    'subtotal' => $lineSubtotal,
                    'status' => OrderItem::STATUS_RECEIVED,
                    'item_notes' => $itemData['item_notes'] ?? null,
                ];
            }

            $customer = Customer::query()->where('is_active', true)->findOrFail($data['customer_id']);
            $estimatedCompletionAt = filled($data['estimated_completion_at'] ?? null)
                ? Carbon::parse($data['estimated_completion_at'])
                : now()->addHours($maxEstimatedHours ?: 48);

            $order = Order::query()->create([
                'branch_id' => $branch->id,
                'customer_id' => $customer->id,
                'order_number' => $orderNumber,
                'received_at' => now(),
                'estimated_completion_at' => $estimatedCompletionAt,
                'status' => Order::STATUS_RECEIVED,
                'payment_status' => Order::PAYMENT_UNPAID,
                'subtotal' => $subtotal,
                'discount_amount' => 0,
                'additional_fee' => 0,
                'tax_amount' => 0,
                'total_amount' => $subtotal,
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            $order->items()->createMany($preparedItems);

            return $order;
        });

        return to_route('orders.show', $order)->with('success', "Order {$order->order_number} berhasil dibuat.");
    }

    public function show(Request $request, Order $order): View
    {
        $this->authorizeOrderAccess($request, $order);
        $order->load([
            'branch',
            'customer',
            'items.service.category',
            'createdBy',
            'payments.paymentMethod',
            'payments.receivedBy',
        ]);

        return view('orders.show', compact('order'));
    }

    public function print(Request $request, Order $order): View
    {
        $this->authorizeOrderAccess($request, $order);
        $order->load(['branch', 'customer', 'items', 'createdBy']);

        return view('orders.print', compact('order'));
    }

    private function activeBranch(Request $request): Branch
    {
        $branch = $this->branchContext->active($request);

        abort_if($branch === null, 403, 'Cabang aktif tidak ditemukan.');

        return $branch;
    }

    private function authorizeOrderAccess(Request $request, Order $order): void
    {
        abort_unless($this->branchContext->canAccess($request->user(), $order->branch_id), 403, 'Anda tidak memiliki akses ke order ini.');
    }

    private function quantityInMilli(mixed $quantity, int $itemIndex, string $field = 'quantity'): int
    {
        $value = (string) $quantity;

        if (! preg_match('/^\d{1,9}(?:\.\d{1,3})?$/', $value)) {
            throw ValidationException::withMessages([
                "items.{$itemIndex}.{$field}" => 'Jumlah maksimal memiliki tiga angka di belakang koma.',
            ]);
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        return ((int) $whole * 1000) + (int) str_pad($fraction, 3, '0');
    }

    private function formatMilli(int $quantityMilli): string
    {
        return rtrim(rtrim(number_format($quantityMilli / 1000, 3, '.', ''), '0'), '.');
    }
}
