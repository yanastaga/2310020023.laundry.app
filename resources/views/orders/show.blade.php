@extends('layouts.laundry')

@php
    use App\Models\Order;
    use App\Services\ItemStatusService;
@endphp

@section('title', 'Detail Order')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><a href="{{ route('orders.index') }}" class="text-sm text-blue-700 underline">← Daftar order</a><h1 class="mt-1 font-mono text-2xl font-bold">{{ $order->order_number }}</h1></div>
        <a href="{{ route('orders.print', $order) }}" target="_blank" rel="noopener" class="rounded-md bg-slate-800 px-4 py-2 text-sm text-white">Cetak nota</a>
    </div>

    <div class="mb-5 grid gap-4 md:grid-cols-3">
        <section class="rounded-lg border bg-white p-5 md:col-span-2">
            <h2 class="font-semibold">Pelanggan</h2>
            <p class="mt-2">{{ $order->customer->name }}</p>
            <p class="text-sm text-slate-600">{{ $order->customer->phone }}</p>
            @if ($order->customer->address)<p class="text-sm text-slate-600">{{ $order->customer->address }}</p>@endif
            @if ($order->notes)<p class="mt-4 border-t pt-3 text-sm"><span class="font-medium">Catatan:</span> {{ $order->notes }}</p>@endif
        </section>
        <section class="rounded-lg border bg-white p-5">
            <h2 class="font-semibold">Informasi order</h2>
            <dl class="mt-3 space-y-2 text-sm">
                <div class="flex justify-between gap-2"><dt class="text-slate-500">Cabang</dt><dd>{{ $order->branch->name }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-slate-500">Diterima</dt><dd>{{ $order->received_at->format('d-m-Y H:i') }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-slate-500">Estimasi</dt><dd>{{ $order->estimated_completion_at?->format('d-m-Y H:i') ?? '-' }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-slate-500">Kasir</dt><dd>{{ $order->createdBy?->name ?? '-' }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-slate-500">Status</dt><dd>{{ $order->statusLabel() }}</dd></div>
                <div class="flex justify-between gap-2"><dt class="text-slate-500">Pembayaran</dt><dd>{{ $order->payment_status }}</dd></div>
            </dl>
        </section>
    </div>

    <section class="mb-5 rounded-lg border border-slate-200 bg-white p-5" aria-labelledby="payment-heading">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h2 id="payment-heading" class="font-semibold">Pembayaran</h2>
            @if ($order->remainingAmount() > 0 && $order->status !== Order::STATUS_CANCELLED)
                <a href="{{ route('payments.create', $order) }}" class="rounded-md bg-blue-700 px-3 py-2 text-sm font-medium text-white hover:bg-blue-800">Catat pembayaran</a>
            @endif
        </div>

        <dl class="mb-4 grid grid-cols-1 gap-3 text-sm sm:grid-cols-3">
            <div>
                <dt class="text-xs text-slate-500">Total</dt>
                <dd class="font-semibold">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="text-xs text-slate-500">Dibayar</dt>
                <dd class="font-semibold text-emerald-700">Rp {{ number_format($order->paidAmount(), 0, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="text-xs text-slate-500">Sisa tagihan</dt>
                <dd class="font-semibold {{ $order->remainingAmount() > 0 ? 'text-red-700' : 'text-slate-500' }}">
                    Rp {{ number_format($order->remainingAmount(), 0, ',', '.') }}
                </dd>
            </div>
        </dl>

        @if ($order->payments->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-xs">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-3 py-2">No. pembayaran</th>
                            <th class="px-3 py-2">Metode</th>
                            <th class="px-3 py-2 text-right">Nominal</th>
                            <th class="px-3 py-2">Waktu</th>
                            <th class="px-3 py-2">Kasir</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->payments as $payment)
                            <tr class="border-t">
                                <td class="px-3 py-2 font-mono">{{ $payment->payment_number }}</td>
                                <td class="px-3 py-2">{{ $payment->paymentMethod->name }}</td>
                                <td class="px-3 py-2 text-right">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                                <td class="px-3 py-2">{{ $payment->paid_at->format('d-m-Y H:i') }}</td>
                                <td class="px-3 py-2">{{ $payment->receivedBy?->name ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-xs text-slate-500">Belum ada pembayaran.</p>
        @endif
    </section>

    <section class="mb-5 rounded-lg border border-slate-200 bg-white p-5" aria-labelledby="production-status-heading">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h2 id="production-status-heading" class="font-semibold">Status Produksi</h2>
            <a href="{{ route('production.show', $order) }}" class="text-sm font-medium text-blue-700 underline">Kelola produksi</a>
        </div>

        <div class="space-y-4">
            @foreach ($order->items as $item)
                @php
                    $stages = app(ItemStatusService::class)->stagesFor($item);
                    $currentIndex = array_search($item->status, $stages, true);
                @endphp
                <div class="space-y-2">
                    <div class="flex flex-wrap items-baseline justify-between gap-2 text-sm">
                        <span class="font-medium">{{ $item->service_name_snapshot }}</span>
                        <span class="text-slate-600">{{ rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ','), '0'), '.') }} {{ $item->unit_snapshot }}</span>
                    </div>
                    <ol class="flex gap-2 overflow-x-auto pb-1" aria-label="Tahapan {{ $item->service_name_snapshot }}">
                        @foreach ($stages as $index => $stage)
                            <li class="shrink-0 rounded px-2 py-1 text-xs {{ $index === $currentIndex ? 'bg-blue-700 font-semibold text-white' : ($currentIndex !== false && $index < $currentIndex ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600') }}">
                                {{ ItemStatusService::LABELS[$stage] ?? $stage }}
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endforeach
        </div>
    </section>

    <section class="overflow-x-auto rounded-lg border bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-100"><tr><th class="p-3">Layanan</th><th class="p-3 text-right">Jumlah</th><th class="p-3 text-right">Harga snapshot</th><th class="p-3 text-right">Subtotal</th><th class="p-3">Catatan</th></tr></thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr class="border-t"><td class="p-3">{{ $item->service_name_snapshot }}<div class="text-xs text-slate-500">{{ $item->unit_snapshot }}</div></td><td class="p-3 text-right">{{ rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ','), '0'), '.') }}</td><td class="p-3 text-right">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td><td class="p-3 text-right">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td><td class="p-3">{{ $item->item_notes ?: '-' }}</td></tr>
                @endforeach
            </tbody>
            <tfoot class="border-t bg-slate-50"><tr><td colspan="3" class="p-3 text-right">Subtotal</td><td class="p-3 text-right">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</td><td></td></tr><tr><td colspan="3" class="p-3 text-right font-semibold">Total</td><td class="p-3 text-right font-bold">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td><td></td></tr></tfoot>
        </table>
    </section>
@endsection
