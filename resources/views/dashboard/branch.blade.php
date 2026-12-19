@extends('layouts.laundry')

@section('title', 'Dashboard Cabang')

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Dashboard Cabang</h1>
            <p class="mt-1 text-sm text-slate-600">Operasional hari ini · {{ $activeBranch->name }}</p>
        </div>

        <section class="grid grid-cols-2 gap-3 xl:grid-cols-4" aria-label="Ringkasan cabang hari ini">
            <article class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Order hari ini</p><p class="mt-2 text-2xl font-semibold">{{ number_format($ordersToday) }}</p></article>
            <article class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Omzet hari ini</p><p class="mt-2 text-2xl font-semibold">Rp {{ number_format($revenueToday, 0, ',', '.') }}</p></article>
            <article class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Dalam proses</p><p class="mt-2 text-2xl font-semibold">{{ number_format($inProcess) }}</p></article>
            <article class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Siap diambil</p><p class="mt-2 text-2xl font-semibold text-emerald-700">{{ number_format($ready) }}</p></article>
        </section>

        @if ($unpaidCount > 0)
            <div class="rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                Ada <strong>{{ $unpaidCount }}</strong> order aktif yang belum lunas.
                <a href="{{ route('reports.receivables') }}" class="font-medium underline">Lihat piutang</a>
            </div>
        @endif

        <div class="grid gap-4 xl:grid-cols-3">
            <section class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm xl:col-span-2">
                <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
                    <h2 class="font-semibold">Antrean produksi</h2>
                    <a href="{{ route('production.index') }}" class="text-sm font-medium text-sky-700 underline">Papan produksi</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-left text-slate-600"><tr><th class="px-3 py-2 font-medium">Nota</th><th class="px-3 py-2 font-medium">Pelanggan</th><th class="px-3 py-2 font-medium">Status</th><th class="px-3 py-2 font-medium">Estimasi</th></tr></thead>
                        <tbody>
                            @forelse ($productionQueue as $order)
                                <tr class="border-t border-slate-100"><td class="px-3 py-2 font-mono text-xs"><a href="{{ route('orders.show', $order) }}" class="text-sky-700 underline">{{ $order->order_number }}</a></td><td class="px-3 py-2">{{ $order->customer->name }}</td><td class="px-3 py-2">{{ $order->statusLabel() }}</td><td class="px-3 py-2 text-xs">{{ $order->estimated_completion_at?->format('d-m H:i') ?? '—' }}</td></tr>
                            @empty
                                <tr><td colspan="4" class="px-3 py-6 text-center text-slate-500">Tidak ada order dalam antrean.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                <h2 class="font-semibold">Sesi kas</h2>
                @if ($cashSession)
                    <p class="mt-3 text-sm font-semibold text-emerald-700">Terbuka</p>
                    <p class="mt-1 text-xs text-slate-600">Sejak {{ $cashSession->opened_at->format('d-m-Y H:i') }}</p>
                    <p class="mt-3 text-sm">Kas awal: <strong>Rp {{ number_format($cashSession->opening_balance, 0, ',', '.') }}</strong></p>
                    <a href="{{ route('cash-sessions.close-form', $cashSession) }}" class="mt-4 inline-flex rounded-md bg-rose-700 px-3 py-2 text-sm font-medium text-white">Tutup kasir</a>
                @else
                    <p class="mt-3 text-sm text-slate-600">Belum ada sesi kas terbuka.</p>
                    <a href="{{ route('cash-sessions.index') }}" class="mt-3 inline-flex rounded-md bg-slate-900 px-3 py-2 text-sm font-medium text-white">Buka kasir</a>
                @endif
            </section>
        </div>

        <section class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
                <h2 class="font-semibold">Transaksi terbaru</h2>
                <a href="{{ route('orders.index') }}" class="text-sm font-medium text-sky-700 underline">Semua order</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-slate-600"><tr><th class="px-3 py-2 font-medium">Nota</th><th class="px-3 py-2 font-medium">Pelanggan</th><th class="px-3 py-2 text-right font-medium">Total</th><th class="px-3 py-2 text-center font-medium">Status</th><th class="px-3 py-2 text-center font-medium">Bayar</th><th class="px-3 py-2 font-medium">Waktu</th></tr></thead>
                    <tbody>
                        @forelse ($recentOrders as $order)
                            <tr class="border-t border-slate-100"><td class="px-3 py-2 font-mono text-xs"><a href="{{ route('orders.show', $order) }}" class="text-sky-700 underline">{{ $order->order_number }}</a></td><td class="px-3 py-2">{{ $order->customer->name }}</td><td class="px-3 py-2 text-right">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td><td class="px-3 py-2 text-center">{{ $order->statusLabel() }}</td><td class="px-3 py-2 text-center">{{ ucfirst($order->payment_status) }}</td><td class="px-3 py-2 text-xs">{{ $order->received_at->format('d-m H:i') }}</td></tr>
                        @empty
                            <tr><td colspan="6" class="px-3 py-6 text-center text-slate-500">Belum ada order.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
