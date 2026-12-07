@extends('layouts.laundry')
@section('title', 'Ubah pelanggan')
@section('content')<h1 class="mb-5 text-2xl font-bold">Ubah pelanggan</h1><form method="POST" action="{{ route('customers.update', $customer) }}" class="rounded-lg border bg-white p-6">@csrf @method('PUT') @include('customers._form')<div class="mt-6 flex gap-3"><button class="rounded bg-slate-900 px-4 py-2 text-white">Simpan perubahan</button><a href="{{ route('customers.index') }}" class="px-4 py-2">Batal</a></div></form>@endsection
