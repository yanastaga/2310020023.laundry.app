@extends('layouts.laundry')
@section('title', 'Ubah layanan')
@section('content')<h1 class="mb-5 text-2xl font-bold">Ubah layanan</h1><form method="POST" action="{{ route('services.update', $service) }}" class="rounded-lg border bg-white p-6">@csrf @method('PUT') @include('services._form')<div class="mt-6 flex gap-3"><button class="rounded bg-slate-900 px-4 py-2 text-white">Simpan perubahan</button><a class="px-4 py-2" href="{{ route('services.index') }}">Batal</a></div></form>@endsection
