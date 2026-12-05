@if ($branches->count() > 1)
    <form method="POST" action="{{ route('branch.switch') }}" class="flex flex-wrap items-center gap-2">
        @csrf
        <label for="branch_id" class="text-sm font-medium text-slate-700">Cabang aktif</label>
        <select id="branch_id" name="branch_id" class="rounded-md border-slate-300 text-sm">
            @foreach ($branches as $branch)
                <option value="{{ $branch->id }}" @selected($branch->is($activeBranch))>{{ $branch->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-md bg-slate-900 px-3 py-2 text-sm font-medium text-white hover:bg-slate-700">
            Pilih
        </button>
    </form>
@else
    <div class="text-sm">
        <p class="text-slate-600">Cabang aktif</p>
        <p class="font-semibold">{{ $activeBranch?->name ?? 'Belum ada cabang aktif' }}</p>
    </div>
@endif
