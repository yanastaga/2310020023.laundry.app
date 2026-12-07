@php($service = $service ?? null)
<div class="grid gap-4 md:grid-cols-2">
<label class="text-sm">Kategori<select name="category_id" required class="mt-1 block w-full rounded border-slate-300"><option value="">Pilih kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id', $service?->category_id) == $category->id)>{{ $category->name }}</option>@endforeach</select></label>
<label class="text-sm">Kode<input name="code" required maxlength="40" value="{{ old('code', $service?->code) }}" class="mt-1 block w-full rounded border-slate-300"></label>
<label class="text-sm">Nama<input name="name" required value="{{ old('name', $service?->name) }}" class="mt-1 block w-full rounded border-slate-300"></label>
<label class="text-sm">Satuan<select name="unit" required class="mt-1 block w-full rounded border-slate-300">@foreach(\App\Models\Service::UNITS as $unit)<option value="{{ $unit }}" @selected(old('unit', $service?->unit) === $unit)>{{ $unit }}</option>@endforeach</select></label>
<label class="text-sm">Harga dasar (rupiah)<input type="number" min="0" step="1" name="base_price" required value="{{ old('base_price', $service?->base_price ?? 0) }}" class="mt-1 block w-full rounded border-slate-300"></label>
<label class="text-sm">Jumlah minimum<input type="number" min="0" step="0.001" name="minimum_quantity" required value="{{ old('minimum_quantity', $service?->minimum_quantity ?? 1) }}" class="mt-1 block w-full rounded border-slate-300"></label>
<label class="text-sm">Kelipatan jumlah<input type="number" min="0.001" step="0.001" name="quantity_step" required value="{{ old('quantity_step', $service?->quantity_step ?? 1) }}" class="mt-1 block w-full rounded border-slate-300"></label>
<label class="text-sm">Estimasi (jam)<input type="number" min="1" name="estimated_hours" required value="{{ old('estimated_hours', $service?->estimated_hours ?? 24) }}" class="mt-1 block w-full rounded border-slate-300"></label>
</div><label class="mt-4 flex gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $service?->is_active ?? true))> Aktif</label>
