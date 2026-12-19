@extends('layouts.laundry')

@section('title', 'Penjualan per Layanan')

@section('content')
    <div>
        <h1 class="text-2xl font-semibold tracking-tight">Penjualan per Layanan</h1>
        @include('reports._filters')
        <div class="mb-4 grid gap-3 sm:grid-cols-2">
            <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm"><p class="text-xs uppercase tracking-wide text-slate-500">Total omzet</p><p class="mt-1 text-xl font-semibold">Rp {{ number_format($summary['revenue'], 0, ',', '.') }}</p></div>
            <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm"><p class="text-xs uppercase tracking-wide text-slate-500">Jumlah per satuan</p><p class="mt-1 text-sm font-semibold">@forelse ($summary['qty_per_unit'] as $unit => $quantity){{ rtrim(rtrim(number_format($quantity, 3, '.', ','), '0'), '.') }} {{ $unit }}@if (! $loop->last) · @endif @empty — @endforelse</p></div>
        </div>
        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-slate-600"><tr><th class="px-4 py-3 font-medium">Kategori</th><th class="px-4 py-3 font-medium">Layanan</th><th class="px-4 py-3 text-center font-medium">Satuan</th><th class="px-4 py-3 text-right font-medium">Jumlah</th><th class="px-4 py-3 text-right font-medium">Order</th><th class="px-4 py-3 text-right font-medium">Omzet</th></tr></thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr class="border-t border-slate-100"><td class="px-4 py-3 text-slate-600">{{ $row->category }}</td><td class="px-4 py-3">{{ $row->service_name }}</td><td class="px-4 py-3 text-center">{{ $row->unit }}</td><td class="px-4 py-3 text-right">{{ rtrim(rtrim(number_format($row->total_qty, 3, '.', ','), '0'), '.') }}</td><td class="px-4 py-3 text-right">{{ number_format($row->order_count) }}</td><td class="px-4 py-3 text-right">Rp {{ number_format($row->total_revenue, 0, ',', '.') }}</td></tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Tidak ada data untuk rentang ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="mt-2 text-xs text-slate-500">Nama layanan mengikuti master data saat ini.</p>
    </div>
@endsection
