@extends('layouts.laundry')
@section('title', 'Pelanggan')
@section('content')
<div class="flex items-center justify-between"><div><h1 class="text-2xl font-bold">Pelanggan</h1><p class="mt-1 text-sm text-slate-600">Cari pelanggan berdasarkan nama, nomor telepon, atau email.</p></div><a class="rounded bg-slate-900 px-4 py-2 text-white" href="{{ route('customers.create') }}">Tambah pelanggan</a></div>
<form class="my-5 flex gap-2" method="GET"><input class="w-full max-w-md rounded border-slate-300" name="q" value="{{ request('q') }}" placeholder="Nama, nomor telepon, atau email"><button class="rounded border px-4 py-2">Cari</button></form>
<div class="overflow-x-auto rounded-lg border bg-white"><table class="w-full text-left text-sm"><thead class="bg-slate-100"><tr><th class="p-3">Nama</th><th class="p-3">No. HP</th><th class="p-3">Tipe</th><th class="p-3">Status</th><th class="p-3">Aksi</th></tr></thead><tbody>
@forelse($customers as $customer)<tr class="border-t"><td class="p-3">{{ $customer->name }}</td><td class="p-3">{{ $customer->phone }}</td><td class="p-3">{{ ucfirst($customer->type) }}</td><td class="p-3">{{ $customer->is_active ? 'Aktif' : 'Nonaktif' }}</td><td class="p-3"><a class="underline" href="{{ route('customers.edit', $customer) }}">Ubah</a><form class="inline" method="POST" action="{{ route('customers.destroy', $customer) }}" onsubmit="return confirm('Hapus pelanggan ini?')">@csrf @method('DELETE')<button class="ml-2 text-red-700 underline">Hapus</button></form></td></tr>@empty<tr><td colspan="5" class="p-4">Belum ada pelanggan.</td></tr>@endforelse
</tbody></table></div><div class="mt-4">{{ $customers->links() }}</div>
@endsection
