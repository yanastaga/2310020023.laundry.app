<form method="GET" class="mb-4 flex flex-wrap items-end gap-3 rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
    <div>
        <label for="report-from" class="mb-1 block text-xs text-slate-600">Dari</label>
        <input id="report-from" type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="rounded-md border-slate-300 text-sm">
    </div>
    <div>
        <label for="report-to" class="mb-1 block text-xs text-slate-600">Sampai</label>
        <input id="report-to" type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="rounded-md border-slate-300 text-sm">
    </div>
    @if ($isOwner && $branches->isNotEmpty() && ($showBranchFilter ?? true))
        <div>
            <label for="report-branch" class="mb-1 block text-xs text-slate-600">Cabang</label>
            <select id="report-branch" name="branch_id" class="rounded-md border-slate-300 text-sm">
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected($branchId === $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
        </div>
    @endif
    <button class="rounded-md bg-slate-900 px-3 py-2 text-sm font-medium text-white hover:bg-slate-700">Terapkan</button>
    <a href="{{ url()->current() }}" class="px-1 py-2 text-sm text-slate-600 underline">Reset</a>
</form>
