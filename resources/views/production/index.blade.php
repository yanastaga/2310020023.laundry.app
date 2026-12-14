@extends('layouts.laundry')

@section('title', 'Papan Produksi')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm text-slate-600">{{ $activeBranch->name }}</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight">Papan produksi</h1>
            <p class="mt-1 text-sm text-slate-600">Item dikelompokkan menurut tahap produksinya.</p>
        </div>

        <form method="GET" action="{{ route('production.index') }}" class="flex gap-2">
            <label for="production-search" class="sr-only">Cari nota atau pelanggan</label>
            <input id="production-search" name="q" value="{{ $search }}" placeholder="Cari nota atau pelanggan" class="w-64 rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
            <button type="submit" class="rounded-md bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Cari</button>
        </form>
    </div>

    <div class="-mx-5 overflow-x-auto px-5 pb-4 md:-mx-8 md:px-8">
        <div class="flex min-w-max items-start gap-4">
            @foreach ($board as $stage => $cards)
                <section class="w-72 shrink-0 rounded-lg border border-slate-200 bg-slate-100 p-3" aria-labelledby="stage-{{ $stage }}">
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <h2 id="stage-{{ $stage }}" class="font-semibold">{{ $stageLabels[$stage] ?? $stage }}</h2>
                        <span class="rounded-full bg-white px-2 py-0.5 text-xs text-slate-600">{{ count($cards) }}</span>
                    </div>

                    <div class="space-y-3">
                        @forelse ($cards as $card)
                            @php($order = $card['order'])
                            @php($item = $card['item'])
                            <article class="rounded-md border border-slate-200 bg-white p-3 shadow-sm">
                                <a href="{{ route('production.show', $order) }}" class="font-mono text-sm font-semibold text-blue-800 underline">{{ $order->order_number }}</a>
                                <p class="mt-1 text-sm font-medium">{{ $order->customer->name }}</p>
                                <p class="mt-3 text-sm">{{ $item->service_name_snapshot }}</p>
                                <p class="text-xs text-slate-600">{{ rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ','), '0'), '.') }} {{ $item->unit_snapshot }}</p>
                                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-2 text-xs text-slate-500">
                                    <span>{{ $item->service?->category?->name ?? 'Kategori tidak tersedia' }}</span>
                                    <span>Estimasi: {{ $order->estimated_completion_at?->format('d-m H:i') ?? '-' }}</span>
                                </div>
                            </article>
                        @empty
                            <p class="rounded-md border border-dashed border-slate-300 bg-white/60 p-3 text-sm text-slate-500">Belum ada item.</p>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>
    </div>
@endsection
