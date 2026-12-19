@extends('layouts.laundry')

@section('title', 'Piutang')

@section('content')
    <div>
        <h1 class="text-2xl font-semibold tracking-tight">Piutang</h1>
        <p class="mb-4 mt-1 text-sm text-slate-600">Order aktif yang memiliki sisa tagihan.</p>
        @if ($isOwner)
            <form method="GET" class="mb-4 flex items-end gap-3 rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                <div><label for="receivable-branch" class="mb-1 block text-xs text-slate-600">Cabang</label><select id="receivable-branch" name="branch_id" class="rounded-md border-slate-300 text-sm" onchange="this.form.submit()">@foreach ($branches as $branch)<option value="{{ $branch->id }}" @selected($branchId === $branch->id)>{{ $branch->name }}</option>@endforeach</select></div>
            </form>
        @endif
        <div class="mb-4 rounded-lg border border-slate-200 bg-white p-4 shadow-sm"><p class="text-xs uppercase tracking-wide text-slate-500">Total piutang · {{ number_format($rows->count()) }} order</p><p class="mt-1 text-xl font-semibold text-rose-700">Rp {{ number_format($totalRemaining, 0, ',', '.') }}</p></div>
        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-slate-600"><tr><th class="px-3 py-3 font-medium">Nota</th><th class="px-3 py-3 font-medium">Pelanggan</th><th class="px-3 py-3 font-medium">Diterima</th><th class="px-3 py-3 text-right font-medium">Total</th><th class="px-3 py-3 text-right font-medium">Dibayar</th><th class="px-3 py-3 text-right font-medium">Sisa</th><th class="px-3 py-3 text-center font-medium">Pembayaran</th><th class="px-3 py-3"></th></tr></thead>
                <tbody>
                    @forelse ($rows as $order)
                        <tr class="border-t border-slate-100"><td class="px-3 py-3 font-mono text-xs">{{ $order->order_number }}</td><td class="px-3 py-3">{{ $order->customer->name }}<div class="text-xs text-slate-500">{{ $order->customer->phone }}</div></td><td class="px-3 py-3 text-xs">{{ $order->received_at->format('d-m-Y H:i') }}</td><td class="px-3 py-3 text-right">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td><td class="px-3 py-3 text-right text-emerald-700">Rp {{ number_format($order->paid_total ?? 0, 0, ',', '.') }}</td><td class="px-3 py-3 text-right font-semibold text-rose-700">Rp {{ number_format($order->remaining, 0, ',', '.') }}</td><td class="px-3 py-3 text-center">{{ ucfirst($order->payment_status) }}</td><td class="px-3 py-3 text-right"><a href="{{ route('payments.create', $order) }}" class="font-medium text-sky-700 underline">Bayar</a></td></tr>
                    @empty
                        <tr><td colspan="8" class="px-3 py-6 text-center text-slate-500">Tidak ada piutang untuk cabang ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
