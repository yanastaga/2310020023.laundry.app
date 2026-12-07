<?php

namespace App\Http\Controllers;

use App\Models\PaymentMethod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentMethodController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manage-master-data');

        return view('payment-methods.index', [
            'paymentMethods' => PaymentMethod::query()->orderBy('sort_order')->orderBy('name')->paginate(15),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('manage-master-data');

        return view('payment-methods.create');
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-master-data');
        PaymentMethod::create($this->validated($request));

        return to_route('payment-methods.index')->with('success', 'Metode pembayaran berhasil dibuat.');
    }

    public function edit(PaymentMethod $paymentMethod): View
    {
        Gate::authorize('manage-master-data');

        return view('payment-methods.edit', compact('paymentMethod'));
    }

    public function update(Request $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        Gate::authorize('manage-master-data');
        $paymentMethod->update($this->validated($request, $paymentMethod));

        return to_route('payment-methods.index')->with('success', 'Metode pembayaran diperbarui.');
    }

    public function destroy(PaymentMethod $paymentMethod): RedirectResponse
    {
        Gate::authorize('manage-master-data');
        $paymentMethod->delete();

        return to_route('payment-methods.index')->with('success', 'Metode pembayaran dihapus.');
    }

    private function validated(Request $request, ?PaymentMethod $paymentMethod = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('payment_methods', 'code')->ignore($paymentMethod?->id)],
            'name' => ['required', 'string', 'max:80'],
            'type' => ['required', Rule::in(PaymentMethod::TYPES)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active', $paymentMethod === null);

        return $data;
    }
}
