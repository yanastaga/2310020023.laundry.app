@extends('layouts.laundry')

@section('title', 'Penjualan per Periode')

@section('content')
    <div>
        <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
            <div><h1 class="text-2xl font-semibold tracking-tight">Penjualan per Periode</h1><p class="mt-1 text-sm text-slate-600">Omzet dicatat saat order diterima.</p></div>
            <a href="{{ route('reports.sales.export', request()->query()) }}" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-medium hover:bg-slate-100">Ekspor CSV</a>
        </div>
        @include('reports._filters')
        <div class="mb-4 grid gap-3 sm:grid-cols-3">
            <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm"><p class="text-xs uppercase tracking-wide text-slate-500">Total order</p><p class="mt-1 text-xl font-semibold">{{ number_format($summary['orders']) }}</p></div>
            <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm"><p class="text-xs uppercase tracking-wide text-slate-500">Omzet akrual</p><p class="mt-1 text-xl font-semibold">Rp {{ number_format($summary['revenue'], 0, ',', '.') }}</p></div>
            <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm"><p class="text-xs uppercase tracking-wide text-slate-500">Nilai order lunas</p><p class="mt-1 text-xl font-semibold text-emerald-700">Rp {{ number_format($summary['paid'], 0, ',', '.') }}</p></div>
        </div>
        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-slate-600"><tr><th class="px-4 py-3 font-medium">Tanggal</th><th class="px-4 py-3 text-right font-medium">Order</th><th class="px-4 py-3 text-right font-medium">Omzet</th><th class="px-4 py-3 text-right font-medium">Nilai order lunas</th><th class="px-4 py-3 text-right font-medium">Sisa belum lunas</th></tr></thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr class="border-t border-slate-100"><td class="px-4 py-3">{{ \Carbon\Carbon::parse($row->date)->format('d-m-Y') }}</td><td class="px-4 py-3 text-right">{{ number_format($row->order_count) }}</td><td class="px-4 py-3 text-right">Rp {{ number_format($row->revenue, 0, ',', '.') }}</td><td class="px-4 py-3 text-right text-emerald-700">Rp {{ number_format($row->paid_revenue, 0, ',', '.') }}</td><td class="px-4 py-3 text-right text-rose-700">Rp {{ number_format($row->revenue - $row->paid_revenue, 0, ',', '.') }}</td></tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Tidak ada data untuk rentang ini.</td></tr>
                    @endforelse
                </tbody>
                @if ($rows->isNotEmpty())
                    <tfoot class="border-t border-slate-200 bg-slate-50 font-semibold"><tr><td class="px-4 py-3">Total</td><td class="px-4 py-3 text-right">{{ number_format($summary['orders']) }}</td><td class="px-4 py-3 text-right">Rp {{ number_format($summary['revenue'], 0, ',', '.') }}</td><td class="px-4 py-3 text-right">Rp {{ number_format($summary['paid'], 0, ',', '.') }}</td><td class="px-4 py-3 text-right">Rp {{ number_format($summary['revenue'] - $summary['paid'], 0, ',', '.') }}</td></tr></tfoot>
                @endif
            </table>
        </div>
    </div>
@endsection
