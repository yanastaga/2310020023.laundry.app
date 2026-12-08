@extends('layouts.laundry')

@section('title', 'Buat Order')

@section('content')
    <div class="mx-auto max-w-5xl rounded-lg border bg-white p-5 md:p-7" x-data="orderForm(@js($services), @js(old('items', [])))" x-init="items.forEach((item) => updateLine(item))">
        <h1 class="text-2xl font-bold">Buat order baru</h1>
        <p class="mb-6 mt-1 text-sm text-slate-600">Cabang aktif: <strong>{{ $activeBranch->name }}</strong></p>

        <form method="POST" action="{{ route('orders.store') }}">
            @csrf
            <div class="mb-6 grid gap-4 md:grid-cols-2">
                <label class="text-sm">Pelanggan
                    <select required name="customer_id" class="mt-1 block w-full rounded-md border-slate-300">
                        <option value="">Pilih pelanggan</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>{{ $customer->name }} — {{ $customer->phone }}</option>
                        @endforeach
                    </select>
                    <span class="mt-1 block text-xs text-slate-500">Pelanggan baru? <a href="{{ route('customers.create') }}" target="_blank" rel="noopener" class="underline">Tambah pelanggan</a>.</span>
                </label>
                <label class="text-sm">Estimasi selesai
                    <input type="datetime-local" name="estimated_completion_at" value="{{ old('estimated_completion_at', $defaultEstimate) }}" class="mt-1 block w-full rounded-md border-slate-300">
                </label>
                <label class="text-sm md:col-span-2">Catatan order (opsional)
                    <textarea name="notes" rows="2" maxlength="1000" class="mt-1 block w-full rounded-md border-slate-300">{{ old('notes') }}</textarea>
                </label>
            </div>

            <h2 class="mb-2 font-semibold">Item layanan</h2>
            <div class="overflow-x-auto rounded-md border">
                <table class="w-full min-w-[760px] text-sm">
                    <thead class="bg-slate-100"><tr><th class="p-2 text-left">Layanan</th><th class="w-32 p-2 text-right">Jumlah</th><th class="p-2 text-left">Catatan item</th><th class="w-32 p-2 text-right">Harga</th><th class="w-36 p-2 text-right">Subtotal</th><th class="w-12"></th></tr></thead>
                    <tbody>
                        <template x-for="(item, index) in items" :key="item.uid">
                            <tr class="border-t align-top">
                                <td class="p-2">
                                    <select x-model.number="item.service_id" @change="updateLine(item)" class="w-full rounded-md border-slate-300">
                                        <option value="">Pilih layanan</option>
                                        <template x-for="service in services" :key="service.id"><option :value="service.id" x-text="`${service.name} (${service.unit}) — ${formatRupiah(service.price)}/${service.unit}`"></option></template>
                                    </select>
                                    <p class="mt-1 text-xs text-slate-500" x-show="selectedService(item)" x-text="minInfo(selectedService(item))"></p>
                                    <input type="hidden" :name="`items[${index}][service_id]`" :value="item.service_id">
                                </td>
                                <td class="p-2">
                                    <input type="number" min="0.001" max="999999999.999" step="0.001" x-model="item.quantity" @input="updateLine(item)" class="w-full rounded-md border-slate-300 text-right">
                                    <span class="mt-1 block text-right text-xs text-slate-500" x-text="selectedService(item)?.unit ?? ''"></span>
                                    <input type="hidden" :name="`items[${index}][quantity]`" :value="item.quantity">
                                </td>
                                <td class="p-2"><input type="text" maxlength="500" x-model="item.item_notes" class="w-full rounded-md border-slate-300" placeholder="Opsional"><input type="hidden" :name="`items[${index}][item_notes]`" :value="item.item_notes"></td>
                                <td class="p-2 text-right" x-text="formatRupiah(item.unit_price)"></td>
                                <td class="p-2 text-right font-medium" x-text="formatRupiah(item.subtotal)"></td>
                                <td class="p-2 text-center"><button type="button" @click="removeItem(index)" :disabled="items.length === 1" aria-label="Hapus item" class="text-red-700 disabled:text-slate-300">×</button></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                <button type="button" @click="addItem()" :disabled="items.length >= 20" class="rounded-md border border-slate-300 px-3 py-2 text-sm disabled:opacity-50">+ Tambah item</button>
                <div class="text-right"><span class="block text-sm text-slate-500">Total sementara</span><strong class="text-2xl" x-text="formatRupiah(grandTotal)"></strong></div>
            </div>
            <p class="mt-2 text-xs text-slate-500">Harga pada form hanya perkiraan tampilan. Server menghitung ulang harga dan total saat order disimpan.</p>
            <div class="mt-6 flex gap-3"><button class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white">Simpan order</button><a href="{{ route('orders.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Batal</a></div>
        </form>
    </div>

    <script>
        function orderForm(services, oldItems) {
            const items = oldItems.length > 0
                ? oldItems.map((item, index) => ({ uid: index + 1, service_id: Number(item.service_id) || '', quantity: item.quantity ?? 1, item_notes: item.item_notes ?? '', unit_price: 0, subtotal: 0 }))
                : [{ uid: 1, service_id: '', quantity: 1, item_notes: '', unit_price: 0, subtotal: 0 }];

            return {
                services,
                items,
                nextUid: items.length + 1,
                get grandTotal() { return this.items.reduce((total, item) => total + (Number(item.subtotal) || 0), 0); },
                selectedService(item) { return this.services.find((service) => Number(service.id) === Number(item.service_id)) ?? null; },
                minInfo(service) { return `Minimum ${this.trimNumber(service.minimum_quantity)} ${service.unit} · kelipatan ${this.trimNumber(service.quantity_step)}`; },
                trimNumber(value) { return String(value).replace(/\.?0+$/, ''); },
                addItem() {
                    if (this.items.length >= 20) return;
                    this.items.push({ uid: this.nextUid++, service_id: '', quantity: 1, item_notes: '', unit_price: 0, subtotal: 0 });
                },
                removeItem(index) { if (this.items.length > 1) this.items.splice(index, 1); },
                updateLine(item) {
                    const service = this.selectedService(item);
                    item.unit_price = service ? Number(service.price) || 0 : 0;
                    item.subtotal = Math.round(item.unit_price * (Number(item.quantity) || 0));
                },
                formatRupiah(value) { return `Rp ${(Number(value) || 0).toLocaleString('id-ID')}`; },
            };
        }
    </script>
@endsection
