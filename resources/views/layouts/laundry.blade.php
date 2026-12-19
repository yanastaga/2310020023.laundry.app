<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title', 'Dashboard') | Laundry</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
        <div class="min-h-screen md:flex">
            <aside class="border-b border-slate-800 bg-slate-950 px-5 py-4 text-white md:w-56 md:shrink-0 md:border-b-0 md:px-6 md:py-6">
                <a href="{{ route('dashboard') }}" class="text-xl font-semibold">Laundry</a>

                <nav aria-label="Navigasi utama" class="mt-4 flex gap-2 text-sm md:mt-8 md:flex-col">
                    <a href="{{ route('dashboard') }}" aria-current="page" class="rounded-md bg-slate-800 px-3 py-2 font-medium">
                        Dashboard
                    </a>
                    <p class="px-3 pt-4 text-xs font-semibold uppercase tracking-wide text-slate-400">Kasir</p>
                    <a href="{{ route('orders.index') }}" class="rounded-md px-3 py-2 text-slate-200 hover:bg-slate-800">Daftar order</a>
                    <a href="{{ route('orders.create') }}" class="rounded-md px-3 py-2 text-slate-200 hover:bg-slate-800">Buat order baru</a>
                    <a href="{{ route('production.index') }}" class="rounded-md px-3 py-2 text-slate-200 hover:bg-slate-800">Papan produksi</a>
                    <a href="{{ route('cash-sessions.index') }}" @class(['rounded-md px-3 py-2 text-slate-200 hover:bg-slate-800', 'bg-slate-800' => request()->routeIs('cash-sessions.*')])>Sesi Kas</a>
                    <p class="px-3 pt-4 text-xs font-semibold uppercase tracking-wide text-slate-400">Laporan</p>
                    <a href="{{ route('reports.index') }}" @class(['rounded-md px-3 py-2 text-slate-200 hover:bg-slate-800', 'bg-slate-800' => request()->routeIs('reports.*')])>Laporan</a>
                    @can('manage-master-data')
                        <p class="px-3 pt-4 text-xs font-semibold uppercase tracking-wide text-slate-400">Master data</p>
                        <a href="{{ route('service-categories.index') }}" class="rounded-md px-3 py-2 text-slate-200 hover:bg-slate-800">Kategori layanan</a>
                        <a href="{{ route('services.index') }}" class="rounded-md px-3 py-2 text-slate-200 hover:bg-slate-800">Layanan</a>
                        <a href="{{ route('branch-prices.index') }}" class="rounded-md px-3 py-2 text-slate-200 hover:bg-slate-800">Harga cabang</a>
                        <a href="{{ route('payment-methods.index') }}" class="rounded-md px-3 py-2 text-slate-200 hover:bg-slate-800">Metode pembayaran</a>
                    @endcan
                    <a href="{{ route('customers.index') }}" class="rounded-md px-3 py-2 text-slate-200 hover:bg-slate-800">Pelanggan</a>
                    <a href="{{ route('profile.edit') }}" class="rounded-md px-3 py-2 text-slate-200 hover:bg-slate-800">
                        Profil
                    </a>
                </nav>
            </aside>

            <div class="min-w-0 flex-1">
                <header class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 bg-white px-5 py-4 md:px-8">
                    @include('partials.branch-selector')

                    <div class="flex items-center gap-4">
                        <div class="text-sm">
                            <p class="font-semibold">{{ $user->name }}</p>
                            <p class="text-slate-600">{{ $user->role?->name ?? 'Pengguna' }}</p>
                        </div>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="rounded-md border border-slate-300 px-3 py-2 text-sm font-medium hover:bg-slate-100">
                                Keluar
                            </button>
                        </form>
                    </div>
                </header>

                <main class="mx-auto max-w-5xl p-5 md:p-8">
                    @if (session('success'))
                        <p role="status" class="mb-5 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                            {{ session('success') }}
                        </p>
                    @endif

                    @if (session('error'))
                        <p role="alert" class="mb-5 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                            {{ session('error') }}
                        </p>
                    @endif

                    @if ($errors->any())
                        <div role="alert" class="mb-5 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                            <p class="font-semibold">Periksa kembali isian berikut.</p>
                            <ul class="mt-2 list-inside list-disc">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @error('branch_id')
                        <p role="alert" class="mb-5 text-sm text-red-700">{{ $message }}</p>
                    @enderror

                    @yield('content')
                </main>
            </div>
        </div>
    </body>
</html>
