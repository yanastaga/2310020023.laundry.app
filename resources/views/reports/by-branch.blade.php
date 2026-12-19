@extends('layouts.laundry')

@section('title', 'Penjualan per Cabang')

@section('content')
    <div>
        <h1 class="text-2xl font-semibold tracking-tight">Penjualan per Cabang</h1>
        <p class="mb-4 mt-1 text-sm text-slate-600">Konsolidasi omzet akrual seluruh cabang.</p>
        <form method="GET" class="mb-4 flex flex-wrap items-end gap-3 rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
            <div><label for="branch-report-from" class="mb-1 block text-xs text-slate-600">Dari</label><input id="branch-report-from" type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="rounded-md border-slate-300 text-sm"></div>
            <div><label for="branch-report-to" class="mb-1 block text-xs text-slate-600">Sampai</label><input id="branch-report-to" type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="rounded-md border-slate-300 text-sm"></div>
            <button class="rounded-md bg-slate-900 px-3 py-2 text-sm font-medium text-white">Terapkan</button>
        </form>
        <div class="mb-4 grid gap-3 sm:grid-cols-2">
            <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm"><p class="text-xs uppercase tracking-wide text-slate-500">Total omzet</p><p class="mt-1 text-xl font-semibold">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</p></div>
            <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm"><p class="text-xs uppercase tracking-wide text-slate-500">Total order</p><p class="mt-1 text-xl font-semibold">{{ number_format($totalOrders) }}</p></div>
        </div>
        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-slate-600"><tr><th class="px-4 py-3 font-medium">Cabang</th><th class="px-4 py-3 text-right font-medium">Order</th><th class="px-4 py-3 text-right font-medium">Omzet</th><th class="px-4 py-3 text-right font-medium">Rata-rata</th></tr></thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr class="border-t border-slate-100"><td class="px-4 py-3">{{ $row->branch_name }} <span class="text-xs text-slate-500">({{ $row->branch_code }})</span></td><td class="px-4 py-3 text-right">{{ number_format($row->order_count) }}</td><td class="px-4 py-3 text-right">Rp {{ number_format($row->revenue, 0, ',', '.') }}</td><td class="px-4 py-3 text-right">Rp {{ number_format($row->avg_order, 0, ',', '.') }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Tidak ada data untuk rentang ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
