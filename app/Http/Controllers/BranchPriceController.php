<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\BranchServicePrice;
use App\Models\Service;
use App\Services\BranchContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BranchPriceController extends Controller
{
    public function index(Request $request, BranchContext $branchContext): View
    {
        Gate::authorize('manage-master-data');
        $branches = $this->branches($request, $branchContext);
        $branchId = $request->integer('branch_id') ?: (int) $request->session()->get('active_branch_id');

        if ($branchId !== 0 && ! (clone $branches)->whereKey($branchId)->exists()) {
            abort(403, 'Anda tidak memiliki akses ke cabang tersebut.');
        }

        return view('branch-prices.index', [
            'prices' => BranchServicePrice::query()
                ->with(['branch', 'service'])
                ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
                ->orderByDesc('effective_from')
                ->paginate(20)
                ->withQueryString(),
            'branches' => $branches->orderBy('name')->get(),
            'selectedBranchId' => $branchId,
        ]);
    }

    public function create(Request $request, BranchContext $branchContext): View
    {
        Gate::authorize('manage-master-data');

        return view('branch-prices.create', [
            'branches' => $this->branches($request, $branchContext)->orderBy('name')->get(),
            'services' => Service::query()->where('is_active', true)->orderBy('name')->get(),
            'price' => null,
        ]);
    }

    public function store(Request $request, BranchContext $branchContext): RedirectResponse
    {
        Gate::authorize('manage-master-data');
        BranchServicePrice::create($this->validated($request, $branchContext));

        return to_route('branch-prices.index')->with('success', 'Harga cabang berhasil dibuat.');
    }

    public function edit(Request $request, BranchServicePrice $branchPrice, BranchContext $branchContext): View
    {
        Gate::authorize('manage-master-data');
        abort_unless((clone $this->branches($request, $branchContext))->whereKey($branchPrice->branch_id)->exists(), 403);

        return view('branch-prices.edit', [
            'branches' => $this->branches($request, $branchContext)->orderBy('name')->get(),
            'services' => Service::query()->orderBy('name')->get(),
            'price' => $branchPrice,
        ]);
    }

    public function update(Request $request, BranchServicePrice $branchPrice, BranchContext $branchContext): RedirectResponse
    {
        Gate::authorize('manage-master-data');
        abort_unless((clone $this->branches($request, $branchContext))->whereKey($branchPrice->branch_id)->exists(), 403);
        $branchPrice->update($this->validated($request, $branchContext, $branchPrice));

        return to_route('branch-prices.index')->with('success', 'Harga cabang diperbarui.');
    }

    public function destroy(Request $request, BranchServicePrice $branchPrice, BranchContext $branchContext): RedirectResponse
    {
        Gate::authorize('manage-master-data');
        abort_unless((clone $this->branches($request, $branchContext))->whereKey($branchPrice->branch_id)->exists(), 403);
        $branchPrice->delete();

        return to_route('branch-prices.index')->with('success', 'Harga cabang dihapus.');
    }

    /** @return Builder<Branch> */
    private function branches(Request $request, BranchContext $branchContext): Builder
    {
        return $branchContext->branches($request->user());
    }

    private function validated(
        Request $request,
        BranchContext $branchContext,
        ?BranchServicePrice $branchPrice = null,
    ): array {
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'price' => ['required', 'integer', 'min:0'],
            'effective_from' => ['required', 'date'],
            'effective_until' => ['nullable', 'date', 'after_or_equal:effective_from'],
        ]);

        $branch = $this->branches($request, $branchContext)->find($data['branch_id']);

        abort_if($branch === null, 403, 'Anda tidak memiliki akses ke cabang tersebut.');

        $overlappingPrices = BranchServicePrice::query()
            ->where('branch_id', $branch->id)
            ->where('service_id', $data['service_id'])
            ->when($branchPrice, fn ($query) => $query->where('id', '<>', $branchPrice->id))
            ->where('effective_from', '<=', $data['effective_until'] ?? '9999-12-31 23:59:59')
            ->where(function ($query) use ($data): void {
                $query->whereNull('effective_until')
                    ->orWhere('effective_until', '>=', $data['effective_from']);
            })
            ->exists();

        if ($overlappingPrices) {
            throw ValidationException::withMessages([
                'effective_from' => 'Rentang tanggal bertumpang tindih dengan harga cabang yang sudah ada.',
            ]);
        }

        return $data;
    }
}
