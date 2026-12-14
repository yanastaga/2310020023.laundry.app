@php
    use App\Models\OrderItem;
    use App\Services\ItemStatusService;

    $selectedProductionStages = old(
        'production_stages',
        $category->production_stages ?? [
            OrderItem::STATUS_RECEIVED,
            OrderItem::STATUS_QUALITY_CHECK,
            OrderItem::STATUS_READY,
        ],
    );
@endphp

<div class="space-y-5">
    <div><label for="name" class="mb-1 block text-sm font-medium">Nama kategori</label><input id="name" name="name" maxlength="100" required value="{{ old('name', $category->name ?? '') }}" class="w-full rounded-md border-slate-300"><x-input-error :messages="$errors->get('name')" class="mt-1" /></div>
    <div><label for="description" class="mb-1 block text-sm font-medium">Deskripsi</label><textarea id="description" name="description" rows="3" class="w-full rounded-md border-slate-300">{{ old('description', $category->description ?? '') }}</textarea></div>
    <div><label for="sort_order" class="mb-1 block text-sm font-medium">Urutan</label><input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $category->sort_order ?? 0) }}" class="w-full rounded-md border-slate-300"></div>
    <fieldset>
        <legend class="text-sm font-medium">Tahapan produksi</legend>
        <p class="mt-1 text-xs text-slate-600">Urutan mengikuti alur standar. Diterima, QC, dan Siap diambil wajib dipilih.</p>
        <div class="mt-3 grid gap-2 sm:grid-cols-2">
            @foreach (ItemStatusService::LABELS as $code => $label)
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="production_stages[]" value="{{ $code }}" @checked(in_array($code, $selectedProductionStages, true)) class="rounded border-slate-300">
                    {{ $label }}
                </label>
            @endforeach
        </div>
        <x-input-error :messages="$errors->get('production_stages')" class="mt-2" />
        <x-input-error :messages="$errors->get('production_stages.*')" class="mt-1" />
    </fieldset>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active ?? true)) class="rounded border-slate-300"> Aktif</label>
</div>
