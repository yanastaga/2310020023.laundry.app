@extends('layouts.laundry')
@section('title', 'Tambah Kategori')
@section('content')
    <div class="mx-auto max-w-xl rounded-lg border border-slate-200 bg-white p-6">
        <h1 class="text-xl font-semibold">Tambah kategori layanan</h1>
        <form method="POST" action="{{ route('service-categories.store') }}" class="mt-5">@csrf @include('service-categories._form')
            <div class="mt-6 flex gap-3"><button class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white">Simpan</button><a href="{{ route('service-categories.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Batal</a></div>
        </form>
    </div>
@endsection
