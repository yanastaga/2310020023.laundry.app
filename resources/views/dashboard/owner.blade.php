@extends('layouts.laundry')

@section('title', 'Dashboard Owner')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Dashboard Owner</h1>
                <p class="mt-1 text-sm text-slate-600">Ringkasan konsolidasi seluruh cabang.</p>
            </div>
            <form method="GET" class="flex flex-wrap items-end gap-2 text-sm">
                <div>
                    <label for="dashboard-from" class="mb-1 block text-xs text-slate-600">Dari</label>
                    <input id="dashboard-from" type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="rounded-md border-slate-300">
                </div>
                <div>
                    <label for="dashboard-to" class="mb-1 block text-xs text-slate-600">Sampai</label>
                    <input id="dashboard-to" type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="rounded-md border-slate-300">
                </div>
                <button class="rounded-md bg-slate-900 px-3 py-2 font-medium text-white hover:bg-slate-700">Terapkan</button>
            </form>
        </div>

        <div class="flex flex-wrap gap-2" aria-label="Rentang cepat">
            @foreach ($quickRanges as $label => $range)
                <a href="{{ route('dashboard', $range) }}" class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-sm hover:bg-slate-100">{{ $label }}</a>
            @endforeach
        </div>

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan utama">
            <article class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Omzet akrual</p>
                <p class="mt-2 text-2xl font-semibold">Rp {{ number_format($totals->revenue, 0, ',', '.') }}</p>
            </article>
            <article class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Order</p>
                <p class="mt-2 text-2xl font-semibold">{{ number_format($totals->order_count) }}</p>
            </article>
            <article class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Rata-rata order</p>
                <p class="mt-2 text-2xl font-semibold">Rp {{ number_format($totals->avg_order, 0, ',', '.') }}</p>
            </article>
            <article class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Order belum lunas</p>
                <p class="mt-2 text-2xl font-semibold text-rose-700">{{ number_format($unpaidCount) }}</p>
            </article>
        </section>

        <div class="grid gap-4 xl:grid-cols-3">
            <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm xl:col-span-2" aria-labelledby="daily-revenue-heading">
                <h2 id="daily-revenue-heading" class="font-semibold">Omzet harian</h2>
                @if ($dailyTrend->isEmpty())
                    <p class="mt-4 text-sm text-slate-500">Tidak ada data pada rentang ini.</p>
                @else
                    <div class="mt-5 flex h-52 items-end gap-1 border-b border-slate-200 pb-1">
                        @foreach ($dailyTrend as $row)
                            <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end">
                                <span class="mb-1 text-[10px] text-slate-600">{{ $row->revenue > 0 ? number_format($row->revenue / 1000, 0).'k' : '' }}</span>
                                <div class="w-full rounded-t bg-sky-600" style="height: {{ $row->pct }}%; min-height: {{ $row->revenue > 0 ? 2 : 0 }}px" title="{{ $row->date }} — Rp {{ number_format($row->revenue, 0, ',', '.') }}"></div>
                                <span class="mt-1 text-[10px] text-slate-600">{{ \Carbon\Carbon::parse($row->date)->format('d/m') }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <div class="space-y-4">
                <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <h2 class="font-semibold">Status order</h2>
                    <ul class="mt-3 space-y-2 text-sm">
                        @php($statusLabels = \App\Models\Order::statusLabels())
                        @forelse ($byStatus as $status => $total)
                            <li class="flex justify-between gap-3"><span class="text-slate-600">{{ $statusLabels[$status] ?? $status }}</span><span class="font-medium">{{ number_format($total) }}</span></li>
                        @empty
                            <li class="text-slate-500">Tidak ada data.</li>
                        @endforelse
                    </ul>
                </section>
                <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <h2 class="font-semibold">Kas masuk per metode</h2>
                    <ul class="mt-3 space-y-2 text-sm">
                        @forelse ($byPaymentMethod as $paymentMethod)
                            <li class="flex justify-between gap-3"><span class="text-slate-600">{{ $paymentMethod->method_name }}</span><span class="font-medium">Rp {{ number_format($paymentMethod->total, 0, ',', '.') }}</span></li>
                        @empty
                            <li class="text-slate-500">Belum ada pembayaran pada periode ini.</li>
                        @endforelse
                    </ul>
                </section>
            </div>
        </div>

        <section class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-4 py-3">
                <h2 class="font-semibold">Performa cabang</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-left text-slate-600">
                        <tr><th class="px-4 py-2 font-medium">Cabang</th><th class="px-4 py-2 text-right font-medium">Order</th><th class="px-4 py-2 text-right font-medium">Omzet</th><th class="px-4 py-2 text-right font-medium">Rata-rata</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($byBranch as $branch)
                            <tr class="border-t border-slate-100">
                                <td class="px-4 py-3">{{ $branch->branch_name }} <span class="text-xs text-slate-500">({{ $branch->branch_code }})</span></td>
                                <td class="px-4 py-3 text-right">{{ number_format($branch->order_count) }}</td>
                                <td class="px-4 py-3 text-right">Rp {{ number_format($branch->revenue, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right">Rp {{ number_format($branch->avg_order, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Belum ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
