@extends('layouts.laundry')

@section('title', 'Laporan')

@section('content')
    <div>
        <h1 class="text-2xl font-semibold tracking-tight">Laporan</h1>
        <p class="mt-1 text-sm text-slate-600">Pilih laporan dan rentang tanggal yang ingin ditinjau.</p>
        <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            <a href="{{ route('reports.sales') }}" class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm hover:border-slate-400">
                <h2 class="font-semibold">Penjualan per periode</h2><p class="mt-1 text-sm text-slate-600">Omzet akrual, jumlah order, dan order lunas per hari.</p>
            </a>
            <a href="{{ route('reports.by-service') }}" class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm hover:border-slate-400">
                <h2 class="font-semibold">Penjualan per layanan</h2><p class="mt-1 text-sm text-slate-600">Jumlah layanan dan omzet berdasarkan layanan.</p>
            </a>
            <a href="{{ route('reports.by-payment-method') }}" class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm hover:border-slate-400">
                <h2 class="font-semibold">Penerimaan per metode bayar</h2><p class="mt-1 text-sm text-slate-600">Kas masuk dari pembayaran sukses.</p>
            </a>
            @if (auth()->user()->isOwner())
                <a href="{{ route('reports.by-branch') }}" class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm hover:border-slate-400">
                    <h2 class="font-semibold">Penjualan per cabang</h2><p class="mt-1 text-sm text-slate-600">Perbandingan omzet dan jumlah order lintas cabang.</p>
                </a>
            @endif
            <a href="{{ route('reports.receivables') }}" class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm hover:border-slate-400">
                <h2 class="font-semibold">Piutang</h2><p class="mt-1 text-sm text-slate-600">Order aktif dengan sisa tagihan.</p>
            </a>
        </div>
    </div>
@endsection
