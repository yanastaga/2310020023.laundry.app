<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('manage-master-data');

        $services = Service::query()
            ->with('category')
            ->when($request->filled('q'), function ($query) use ($request): void {
                $term = $request->string('q')->trim()->toString();
                $query->where(function ($query) use ($term): void {
                    $query->where('name', 'like', "%{$term}%")
                        ->orWhere('code', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('category_id'), fn ($query) => $query->where('category_id', $request->integer('category_id')))
            ->orderBy('category_id')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('services.index', [
            'services' => $services,
            'categories' => ServiceCategory::query()->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('manage-master-data');

        return view('services.create', ['categories' => $this->categories()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-master-data');
        Service::create($this->validated($request));

        return to_route('services.index')->with('success', 'Layanan berhasil dibuat.');
    }

    public function edit(Service $service): View
    {
        Gate::authorize('manage-master-data');

        return view('services.edit', [
            'service' => $service,
            'categories' => $this->categories(false),
        ]);
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        Gate::authorize('manage-master-data');
        $service->update($this->validated($request, $service));

        return to_route('services.index')->with('success', 'Layanan diperbarui.');
    }

    public function destroy(Service $service): RedirectResponse
    {
        Gate::authorize('manage-master-data');

        if ($service->orderItems()->exists()) {
            $service->update(['is_active' => false]);

            return to_route('services.index')->with('success', 'Layanan memiliki riwayat order, jadi dinonaktifkan agar nota lama tetap utuh.');
        }

        $service->delete();

        return to_route('services.index')->with('success', 'Layanan dihapus.');
    }

    /** @return Collection<int, ServiceCategory> */
    private function categories(bool $activeOnly = true): Collection
    {
        return ServiceCategory::query()
            ->when($activeOnly, fn ($query) => $query->where('is_active', true))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    private function validated(Request $request, ?Service $service = null): array
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer', 'exists:service_categories,id'],
            'code' => ['required', 'string', 'max:40', Rule::unique('services', 'code')->ignore($service?->id)],
            'name' => ['required', 'string', 'max:150'],
            'unit' => ['required', Rule::in(Service::UNITS)],
            'base_price' => ['required', 'integer', 'min:0'],
            'minimum_quantity' => ['required', 'numeric', 'min:0'],
            'quantity_step' => ['required', 'numeric', 'gt:0'],
            'estimated_hours' => ['required', 'integer', 'min:1', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active', $service === null);

        return $data;
    }
}
