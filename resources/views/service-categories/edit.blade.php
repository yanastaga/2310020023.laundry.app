@extends('layouts.laundry')
@section('title', 'Edit Kategori')
@section('content')
    <div class="mx-auto max-w-xl rounded-lg border border-slate-200 bg-white p-6">
        <h1 class="text-xl font-semibold">Edit kategori</h1>
        <form method="POST" action="{{ route('service-categories.update', $category) }}" class="mt-5">@csrf @method('PUT') @include('service-categories._form')
            <div class="mt-6 flex gap-3"><button class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white">Simpan perubahan</button><a href="{{ route('service-categories.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Batal</a></div>
        </form>
    </div>
@endsection
