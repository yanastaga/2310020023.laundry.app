@extends('layouts.laundry')

@section('title', 'Sesi Kas')

@section('content')
    <div class="mx-auto max-w-4xl">
        <div class="mb-5">
            <p class="text-sm text-slate-600">{{ $activeBranch->name }}</p>
            <h1 class="mt-1 text-2xl font-semibold">Sesi kas</h1>
        </div>

        @if ($openSession)
            <section class="mb-6 rounded-lg border border-blue-200 bg-blue-50 p-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-blue-800">Sesi aktif</p>
                        <h2 class="mt-1 font-mono text-lg font-semibold">#{{ $openSession->id }}</h2>
                        <p class="mt-1 text-sm text-slate-600">Dibuka {{ $openSession->opened_at->format('d-m-Y H:i') }}</p>
                    </div>
                    <div class="text-right text-sm">
                        <p class="text-slate-600">Kas awal</p>
                        <p class="font-semibold">Rp {{ number_format($openSession->opening_balance, 0, ',', '.') }}</p>
                    </div>
                </div>
                <a href="{{ route('cash-sessions.close-form', $openSession) }}" class="mt-4 inline-flex rounded-md bg-red-700 px-3 py-2 text-sm font-medium text-white hover:bg-red-800">Tutup kasir</a>
            </section>
        @else
            <section class="mb-6 rounded-lg border border-slate-200 bg-white p-5">
                <h2 class="font-semibold">Buka kasir</h2>
                <p class="mt-1 text-sm text-slate-600">Masukkan uang tunai awal di laci sebelum menerima pembayaran tunai.</p>
                <form method="POST" action="{{ route('cash-sessions.store') }}" class="mt-4 flex flex-wrap items-end gap-3">
                    @csrf
                    <div class="min-w-56 flex-1">
                        <label for="opening_balance" class="mb-1 block text-sm font-medium">Kas awal (Rp)</label>
                        <input id="opening_balance" type="number" name="opening_balance" min="0" step="1" required value="{{ old('opening_balance', 0) }}" class="w-full rounded-md border-slate-300">
                        <x-input-error :messages="$errors->get('opening_balance')" class="mt-1" />
                    </div>
                    <button type="submit" class="rounded-md bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Buka kasir</button>
                </form>
            </section>
        @endif

        <h2 class="mb-3 font-semibold">Riwayat sesi (20 terakhir)</h2>
        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-4 py-3">#</th>
                        <th class="px-4 py-3">Dibuka</th>
                        <th class="px-4 py-3">Ditutup</th>
                        <th class="px-4 py-3 text-right">Kas awal</th>
                        <th class="px-4 py-3 text-right">Expected</th>
                        <th class="px-4 py-3 text-right">Fisik</th>
                        <th class="px-4 py-3 text-right">Selisih</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($history as $session)
                        @php($difference = (int) $session->difference_amount)
                        <tr class="border-t">
                            <td class="px-4 py-3 font-mono text-xs">#{{ $session->id }}</td>
                            <td class="px-4 py-3 text-xs">{{ $session->opened_at->format('d-m-Y H:i') }}</td>
                            <td class="px-4 py-3 text-xs">{{ $session->closed_at?->format('d-m-Y H:i') }}</td>
                            <td class="px-4 py-3 text-right">Rp {{ number_format($session->opening_balance, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right">Rp {{ number_format($session->expected_balance, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right">Rp {{ number_format($session->actual_balance, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right font-semibold {{ $difference === 0 ? 'text-emerald-700' : ($difference > 0 ? 'text-blue-700' : 'text-red-700') }}">
                                @if ($difference === 0)
                                    Cocok
                                @else
                                    {{ $difference > 0 ? '+' : '−' }}Rp {{ number_format(abs($difference), 0, ',', '.') }}
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">Belum ada riwayat sesi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
