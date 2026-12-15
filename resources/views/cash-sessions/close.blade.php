@extends('layouts.laundry')

@section('title', 'Tutup Kasir')

@section('content')
    <div class="mx-auto max-w-xl rounded-lg border border-slate-200 bg-white p-6">
        <a href="{{ route('cash-sessions.index') }}" class="text-sm text-blue-700 underline">← Sesi kas</a>
        <h1 class="mt-2 text-xl font-semibold">Tutup kasir</h1>
        <p class="mt-1 text-sm text-slate-600">Sesi #{{ $session->id }} · dibuka {{ $session->opened_at->format('d-m-Y H:i') }}</p>

        <dl class="mt-5 space-y-2 rounded-md border border-slate-200 bg-slate-50 p-4 text-sm">
            <div class="flex justify-between gap-3">
                <dt>Kas awal</dt>
                <dd>Rp {{ number_format($session->opening_balance, 0, ',', '.') }}</dd>
            </div>
            <div class="flex justify-between gap-3">
                <dt>Pembayaran tunai</dt>
                <dd>Rp {{ number_format($cashIn, 0, ',', '.') }}</dd>
            </div>
            <div class="flex justify-between gap-3 border-t border-slate-200 pt-2 font-semibold">
                <dt>Expected (sistem)</dt>
                <dd>Rp {{ number_format($expected, 0, ',', '.') }}</dd>
            </div>
        </dl>

        <form method="POST" action="{{ route('cash-sessions.close', $session) }}" class="mt-5 space-y-4" onsubmit="return confirm('Tutup sesi kas sekarang? Tindakan ini tidak bisa dibatalkan.')">
            @csrf
            <div>
                <label for="actual_balance" class="mb-1 block text-sm font-medium">Uang fisik di laci (Rp)</label>
                <input id="actual_balance" type="number" name="actual_balance" required min="0" step="1" value="{{ old('actual_balance', $expected) }}" class="w-full rounded-md border-slate-300 text-right text-lg font-semibold">
                <x-input-error :messages="$errors->get('actual_balance')" class="mt-1" />
            </div>
            <p class="rounded-md bg-slate-50 p-3 text-sm">
                Selisih:
                <output id="difference" class="font-semibold">Rp 0</output>
            </p>
            <div>
                <label for="notes" class="mb-1 block text-sm font-medium">Catatan (opsional)</label>
                <textarea id="notes" name="notes" rows="2" maxlength="500" class="w-full rounded-md border-slate-300" placeholder="Catatan jika ada selisih">{{ old('notes') }}</textarea>
                <x-input-error :messages="$errors->get('notes')" class="mt-1" />
            </div>
            <div class="flex gap-3">
                <button type="submit" class="rounded-md bg-red-700 px-4 py-2 text-sm font-semibold text-white hover:bg-red-800">Tutup kasir</button>
                <a href="{{ route('cash-sessions.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Batal</a>
            </div>
        </form>
    </div>

    <script>
        const expectedBalance = {{ $expected }};
        const actualBalanceInput = document.getElementById('actual_balance');
        const differenceOutput = document.getElementById('difference');

        function updateDifference() {
            const difference = (Number(actualBalanceInput.value) || 0) - expectedBalance;
            const amount = Math.abs(difference).toLocaleString('id-ID');
            differenceOutput.textContent = difference === 0
                ? 'Cocok (Rp 0)'
                : (difference > 0 ? '+Rp ' : '−Rp ') + amount;
            differenceOutput.className = 'font-semibold '+(difference === 0
                ? 'text-emerald-700'
                : (difference > 0 ? 'text-blue-700' : 'text-red-700'));
        }

        actualBalanceInput.addEventListener('input', updateDifference);
        updateDifference();
    </script>
@endsection
