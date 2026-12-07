<div class="space-y-5">
    <div><label for="name" class="mb-1 block text-sm font-medium">Nama kategori</label><input id="name" name="name" maxlength="100" required value="{{ old('name', $category->name ?? '') }}" class="w-full rounded-md border-slate-300"><x-input-error :messages="$errors->get('name')" class="mt-1" /></div>
    <div><label for="description" class="mb-1 block text-sm font-medium">Deskripsi</label><textarea id="description" name="description" rows="3" class="w-full rounded-md border-slate-300">{{ old('description', $category->description ?? '') }}</textarea></div>
    <div><label for="sort_order" class="mb-1 block text-sm font-medium">Urutan</label><input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $category->sort_order ?? 0) }}" class="w-full rounded-md border-slate-300"></div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active ?? true)) class="rounded border-slate-300"> Aktif</label>
</div>
