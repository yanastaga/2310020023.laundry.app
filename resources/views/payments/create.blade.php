@extends('layouts.laundry')

@section('title', 'Catat Pembayaran')

@section('content')
    <div class="mx-auto max-w-xl rounded-lg border border-slate-200 bg-white p-6">
        <a href="{{ route('orders.show', $order) }}" class="text-sm text-blue-700 underline">← Kembali ke order</a>
        <h1 class="mt-2 text-xl font-semibold">Catat pembayaran</h1>
        <p class="mt-1 text-sm text-slate-600">
            Nota <span class="font-mono font-semibold">{{ $order->order_number }}</span>
            · {{ $order->customer->name }}
        </p>

        <dl class="mt-5 space-y-2 rounded-md border border-slate-200 bg-slate-50 p-4 text-sm">
            <div class="flex justify-between gap-3">
                <dt>Total order</dt>
                <dd>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</dd>
            </div>
            <div class="flex justify-between gap-3">
                <dt>Sudah dibayar</dt>
                <dd>Rp {{ number_format($order->paidAmount(), 0, ',', '.') }}</dd>
            </div>
            <div class="flex justify-between gap-3 border-t border-slate-200 pt-2 font-semibold">
                <dt>Sisa tagihan</dt>
                <dd>Rp {{ number_format($remaining, 0, ',', '.') }}</dd>
            </div>
        </dl>

        @if ($remaining === 0)
            <p class="mt-5 rounded-md border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-900">Order ini sudah lunas.</p>
        @else
            <form method="POST" action="{{ route('payments.store', $order) }}" class="mt-5 space-y-4">
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">

                <div>
                    <label for="payment_method_id" class="mb-1 block text-sm font-medium">Metode pembayaran</label>
                    <select id="payment_method_id" name="payment_method_id" required class="w-full rounded-md border-slate-300">
                        <option value="">Pilih metode</option>
                        @foreach ($methods as $method)
                            <option value="{{ $method->id }}" @selected(old('payment_method_id') == $method->id)>
                                {{ $method->name }} ({{ $method->type }})
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('payment_method_id')" class="mt-1" />
                    <x-input-error :messages="$errors->get('cash_session')" class="mt-1" />
                </div>

                <div>
                    <label for="amount" class="mb-1 block text-sm font-medium">Nominal (Rp)</label>
                    <input id="amount" type="number" name="amount" required min="1" max="{{ $remaining }}" step="1"
                        value="{{ old('amount', $remaining) }}" class="w-full rounded-md border-slate-300 text-right text-lg font-semibold">
                    <x-input-error :messages="$errors->get('amount')" class="mt-1" />
                    <p class="mt-1 text-xs text-slate-500">Bayar sebagian untuk DP atau seluruh sisa tagihan untuk pelunasan.</p>
                </div>

                <div>
                    <label for="reference_number" class="mb-1 block text-sm font-medium">Nomor referensi (opsional)</label>
                    <input id="reference_number" type="text" name="reference_number" maxlength="100"
                        value="{{ old('reference_number') }}" placeholder="Nomor transfer atau persetujuan QRIS"
                        class="w-full rounded-md border-slate-300">
                    <x-input-error :messages="$errors->get('reference_number')" class="mt-1" />
                </div>

                <div>
                    <label for="notes" class="mb-1 block text-sm font-medium">Catatan (opsional)</label>
                    <textarea id="notes" name="notes" rows="2" maxlength="500" class="w-full rounded-md border-slate-300">{{ old('notes') }}</textarea>
                    <x-input-error :messages="$errors->get('notes')" class="mt-1" />
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="submit" class="rounded-md bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Simpan pembayaran</button>
                    <a href="{{ route('orders.show', $order) }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Batal</a>
                </div>
            </form>
        @endif
    </div>
@endsection
