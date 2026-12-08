@extends('layouts.laundry')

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
