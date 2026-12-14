@extends('layouts.laundry')

@php
    use App\Models\Order;
@endphp

@section('title', 'Detail Produksi')

@section('content')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <a href="{{ route('production.index') }}" class="text-sm text-blue-700 underline">← Papan produksi</a>
            <h1 class="mt-2 font-mono text-2xl font-bold">{{ $order->order_number }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ $order->customer->name }} · {{ $order->branch->name }}</p>
        </div>
        <div class="text-right text-sm">
            <p>Status order: <span class="font-semibold">{{ $order->statusLabel() }}</span></p>
            <p class="mt-1 text-slate-600">Estimasi {{ $order->estimated_completion_at?->format('d-m-Y H:i') ?? '-' }}</p>
            <a href="{{ route('orders.show', $order) }}" class="mt-2 inline-block text-blue-700 underline">Detail order</a>
        </div>
    </div>

    <div class="space-y-5">
        @foreach ($order->items as $item)
            @php($progress = $itemStages[$item->id])
            @php($currentIndex = $progress['current_index'])
            <section class="rounded-lg border border-slate-200 bg-white p-5" aria-labelledby="item-{{ $item->id }}">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 id="item-{{ $item->id }}" class="font-semibold">{{ $item->service_name_snapshot }}</h2>
                        <p class="mt-1 text-sm text-slate-600">
                            {{ rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ','), '0'), '.') }} {{ $item->unit_snapshot }}
                            · {{ $item->service?->category?->name ?? 'Kategori tidak tersedia' }}
                        </p>
                    </div>
                    <p class="rounded-full bg-blue-50 px-3 py-1 text-sm font-medium text-blue-800">{{ $stageLabels[$item->status] ?? $item->status }}</p>
                </div>

                <ol class="mt-5 flex gap-2 overflow-x-auto pb-2" aria-label="Progres {{ $item->service_name_snapshot }}">
                    @foreach ($progress['stages'] as $index => $stage)
                        <li class="shrink-0 rounded px-3 py-2 text-xs {{ $index === $currentIndex ? 'bg-blue-700 font-semibold text-white' : ($currentIndex !== false && $index < $currentIndex ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600') }}">
                            <span class="mr-1">{{ $index < ($currentIndex === false ? -1 : $currentIndex) ? '✓' : $index + 1 }}</span>
                            {{ $stageLabels[$stage] ?? $stage }}
                        </li>
                    @endforeach
                </ol>

                @if (! in_array($order->status, [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED], true))
                    <div class="mt-3 flex flex-wrap gap-3 border-t border-slate-100 pt-4">
                        @if ($progress['next'])
                            <form method="POST" action="{{ route('production.advance', [$order, $item]) }}" class="flex flex-wrap items-center gap-2">
                                @csrf
                                <input name="note" maxlength="1000" placeholder="Catatan opsional" class="w-48 rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <button type="submit" class="rounded-md bg-blue-700 px-3 py-2 text-sm font-medium text-white hover:bg-blue-800">
                                    Lanjut ke {{ $stageLabels[$progress['next']] ?? $progress['next'] }}
                                </button>
                            </form>
                        @endif

                        @if ($progress['previous'])
                            <form method="POST" action="{{ route('production.regress', [$order, $item]) }}" class="flex flex-wrap items-center gap-2">
                                @csrf
                                <label for="regress-note-{{ $item->id }}" class="sr-only">Catatan koreksi</label>
                                <input id="regress-note-{{ $item->id }}" name="note" required maxlength="1000" placeholder="Alasan kembali tahap" class="w-48 rounded-md border-slate-300 text-sm shadow-sm focus:border-amber-500 focus:ring-amber-500">
                                <button type="submit" class="rounded-md border border-amber-400 px-3 py-2 text-sm font-medium text-amber-900 hover:bg-amber-50">
                                    Kembali ke {{ $stageLabels[$progress['previous']] ?? $progress['previous'] }}
                                </button>
                            </form>
                        @endif
                    </div>
                @endif

                @if ($item->statusHistories->isNotEmpty())
                    <div class="mt-5 border-t border-slate-100 pt-4">
                        <h3 class="text-sm font-semibold">Riwayat status</h3>
                        <ol class="mt-3 space-y-2 text-sm">
                            @foreach ($item->statusHistories as $history)
                                <li class="flex flex-wrap items-baseline gap-x-2 gap-y-1">
                                    <time class="text-xs text-slate-500" datetime="{{ $history->created_at?->toIso8601String() }}">{{ $history->created_at?->format('d-m-Y H:i') }}</time>
                                    <span class="text-slate-500">{{ $history->changedBy?->name ?? 'Pengguna' }}</span>
                                    <span>{{ $stageLabels[$history->from_status] ?? $history->from_status ?? '—' }} → <strong>{{ $stageLabels[$history->to_status] ?? $history->to_status }}</strong></span>
                                    @if ($history->note)
                                        <span class="text-slate-600">({{ $history->note }})</span>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @else
                    <p class="mt-5 border-t border-slate-100 pt-4 text-sm text-slate-500">Belum ada riwayat perubahan status.</p>
                @endif
            </section>
        @endforeach
    </div>

    @if ($order->status === Order::STATUS_READY)
        <section class="mt-6 flex flex-wrap items-center justify-between gap-4 rounded-lg border border-emerald-200 bg-emerald-50 p-5">
            <div>
                <h2 class="font-semibold text-emerald-950">Order siap diserahkan</h2>
                <p class="mt-1 text-sm text-emerald-800">Semua item sudah melewati QC dan siap diambil.</p>
            </div>
            <form method="POST" action="{{ route('production.handover', $order) }}">
                @csrf
                <button type="submit" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Serahkan ke pelanggan</button>
            </form>
        </section>
    @endif
@endsection
