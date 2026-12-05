@extends('layouts.laundry')

@section('title', 'Dashboard')

@section('content')
    <h1 class="text-2xl font-semibold tracking-tight">Dashboard</h1>
    <p class="mt-1 text-slate-600">Selamat datang, {{ $user->name }}.</p>

    @if ($activeBranch)
        <section class="mt-6 max-w-lg rounded-lg border border-slate-200 bg-white p-5" aria-labelledby="branch-details">
            <h2 id="branch-details" class="text-lg font-semibold">Informasi cabang</h2>

            <dl class="mt-4 grid grid-cols-[auto_1fr] gap-x-5 gap-y-2 text-sm">
                <dt class="text-slate-600">Kode</dt>
                <dd>{{ $activeBranch->code }}</dd>

                @if ($activeBranch->address)
                    <dt class="text-slate-600">Alamat</dt>
                    <dd>{{ $activeBranch->address }}</dd>
                @endif

                @if ($activeBranch->phone)
                    <dt class="text-slate-600">Telepon</dt>
                    <dd>{{ $activeBranch->phone }}</dd>
                @endif
            </dl>
        </section>
    @endif
@endsection
