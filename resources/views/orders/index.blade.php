@extends('layouts.laundry')

@section('title', 'Daftar Order')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold">Daftar order</h1>
            <p class="mt-1 text-sm text-slate-600">Cari dan pantau order laundry.</p>
        </div>
        <a href="{{ route('orders.create') }}" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white">+ Buat order</a>
    </div>

    <form method="GET" action="{{ route('orders.index') }}" class="mb-5 grid gap-3 rounded-lg border bg-white p-4 md:grid-cols-3">
        <label class="text-sm">No. nota / pelanggan / telepon
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Kata kunci" class="mt-1 block w-full rounded-md border-slate-300">
        </label>
        <label class="text-sm">Pelanggan
            <select name="customer_id" class="mt-1 block w-full rounded-md border-slate-300">
                <option value="">Semua pelanggan</option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}" @selected((string) request('customer_id') === (string) $customer->id)>{{ $customer->name }} — {{ $customer->phone }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm">Status
            <select name="status" class="mt-1 block w-full rounded-md border-slate-300">
                <option value="">Semua status</option>
                @foreach ($statusLabels as $status => $label)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        @if ($isOwner)
            <label class="text-sm">Cabang
                <select name="branch_id" class="mt-1 block w-full rounded-md border-slate-300">
                    <option value="">Semua cabang</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((string) $selectedBranchId === (string) $branch->id)>{{ $branch->name }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        <label class="text-sm">Dari tanggal<input type="date" name="from" value="{{ request('from') }}" class="mt-1 block w-full rounded-md border-slate-300"></label>
        <label class="text-sm">Sampai tanggal<input type="date" name="to" value="{{ request('to') }}" class="mt-1 block w-full rounded-md border-slate-300"></label>
        <div class="flex items-end gap-2">
            <button class="rounded-md bg-slate-800 px-4 py-2 text-sm font-medium text-white">Filter</button>
            <a href="{{ route('orders.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Reset</a>
        </div>
    </form>

    <div class="overflow-x-auto rounded-lg border bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-100"><tr><th class="p-3">No. nota</th><th class="p-3">Pelanggan</th><th class="p-3">Total</th><th class="p-3">Status</th><th class="p-3">Diterima</th><th class="p-3">Aksi</th></tr></thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr class="border-t">
                        <td class="p-3 font-mono text-xs">{{ $order->order_number }}</td>
                        <td class="p-3">{{ $order->customer->name }}<div class="text-xs text-slate-500">{{ $order->customer->phone }}</div></td>
                        <td class="p-3">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                        <td class="p-3">{{ $order->statusLabel() }}</td>
                        <td class="p-3">{{ $order->received_at->format('d-m-Y H:i') }}</td>
                        <td class="space-x-2 p-3"><a class="text-blue-700 underline" href="{{ route('orders.show', $order) }}">Detail</a><a class="text-slate-700 underline" href="{{ route('orders.print', $order) }}" target="_blank" rel="noopener">Cetak</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-slate-500">Belum ada order yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $orders->links() }}</div>
@endsection
