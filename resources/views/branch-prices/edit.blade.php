@extends('layouts.laundry')
@section('title', 'Ubah harga cabang')
@section('content')<h1 class="mb-5 text-2xl font-bold">Ubah harga cabang</h1><form method="POST" action="{{ route('branch-prices.update', $price) }}" class="rounded-lg border bg-white p-6">@csrf @method('PUT') @include('branch-prices._form')<div class="mt-6 flex gap-3"><button class="rounded bg-slate-900 px-4 py-2 text-white">Simpan perubahan</button><a href="{{ route('branch-prices.index') }}" class="px-4 py-2">Batal</a></div></form>@endsection
