@extends('layouts.laundry')
@section('title', 'Ubah metode pembayaran')
@section('content')<h1 class="mb-5 text-2xl font-bold">Ubah metode pembayaran</h1><form method="POST" action="{{ route('payment-methods.update', $paymentMethod) }}" class="rounded-lg border bg-white p-6">@csrf @method('PUT') @include('payment-methods._form')<div class="mt-6 flex gap-3"><button class="rounded bg-slate-900 px-4 py-2 text-white">Simpan perubahan</button><a href="{{ route('payment-methods.index') }}" class="px-4 py-2">Batal</a></div></form>@endsection
