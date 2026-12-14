<?php

namespace App\Http\Controllers;

use App\Models\OrderItem;
use App\Models\ServiceCategory;
use App\Services\ItemStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ServiceCategoryController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-master-data');

        return view('service-categories.index', [
            'categories' => ServiceCategory::query()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('manage-master-data');

        return view('service-categories.create');
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-master-data');
        $data = $this->validated($request);

        ServiceCategory::create($data);

        return to_route('service-categories.index')->with('success', 'Kategori layanan berhasil dibuat.');
    }

    public function edit(ServiceCategory $serviceCategory): View
    {
        Gate::authorize('manage-master-data');

        return view('service-categories.edit', ['category' => $serviceCategory]);
    }

    public function update(Request $request, ServiceCategory $serviceCategory): RedirectResponse
    {
        Gate::authorize('manage-master-data');
        $serviceCategory->update($this->validated($request, $serviceCategory));

        return to_route('service-categories.index')->with('success', 'Kategori layanan diperbarui.');
    }

    public function destroy(ServiceCategory $serviceCategory): RedirectResponse
    {
        Gate::authorize('manage-master-data');

        if ($serviceCategory->services()->exists()) {
            return back()->with('error', 'Kategori masih dipakai layanan. Nonaktifkan kategori saja.');
        }

        $serviceCategory->delete();

        return to_route('service-categories.index')->with('success', 'Kategori layanan dihapus.');
    }

    private function validated(Request $request, ?ServiceCategory $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('service_categories', 'name')->ignore($category?->id)],
            'description' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
            'production_stages' => ['required', 'array', 'min:3', 'max:'.count(ItemStatusService::LABELS)],
            'production_stages.*' => ['required', 'string', 'distinct', Rule::in(array_keys(ItemStatusService::LABELS))],
        ]);

        $selectedStages = $data['production_stages'];
        $requiredStages = [
            OrderItem::STATUS_RECEIVED,
            OrderItem::STATUS_QUALITY_CHECK,
            OrderItem::STATUS_READY,
        ];

        if (array_diff($requiredStages, $selectedStages) !== []) {
            throw ValidationException::withMessages([
                'production_stages' => 'Tahap Diterima, QC, dan Siap diambil wajib dipilih.',
            ]);
        }

        $productionStages = array_values(array_filter(
            array_keys(ItemStatusService::LABELS),
            fn (string $stage): bool => in_array($stage, $selectedStages, true),
        ));

        return [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'production_stages' => $productionStages,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active', $category === null),
        ];
    }
}
