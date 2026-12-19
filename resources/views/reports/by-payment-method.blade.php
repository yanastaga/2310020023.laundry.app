@extends('layouts.laundry')

@section('title', 'Penerimaan per Metode Bayar')

@section('content')
    <div>
        <h1 class="text-2xl font-semibold tracking-tight">Penerimaan per Metode Bayar</h1>
        <p class="mb-4 mt-1 text-sm text-slate-600">Kas masuk berdasarkan waktu pembayaran berhasil.</p>
        @include('reports._filters')
        <div class="mb-4 rounded-lg border border-slate-200 bg-white p-4 shadow-sm"><p class="text-xs uppercase tracking-wide text-slate-500">Total diterima</p><p class="mt-1 text-xl font-semibold">Rp {{ number_format($total, 0, ',', '.') }}</p></div>
        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-slate-600"><tr><th class="px-4 py-3 font-medium">Metode</th><th class="px-4 py-3 font-medium">Tipe</th><th class="px-4 py-3 text-right font-medium">Transaksi</th><th class="px-4 py-3 text-right font-medium">Total</th></tr></thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr class="border-t border-slate-100"><td class="px-4 py-3">{{ $row->method_name }}</td><td class="px-4 py-3 text-slate-600">{{ $row->method_type }}</td><td class="px-4 py-3 text-right">{{ number_format($row->payment_count) }}</td><td class="px-4 py-3 text-right">Rp {{ number_format($row->total, 0, ',', '.') }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Tidak ada pembayaran pada rentang ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
