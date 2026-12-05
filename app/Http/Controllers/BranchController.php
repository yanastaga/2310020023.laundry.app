<?php

namespace App\Http\Controllers;

use App\Services\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    public function switch(Request $request, BranchContext $branchContext): RedirectResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
        ]);

        $branch = $branchContext->branches($request->user())->find($data['branch_id']);

        abort_if($branch === null, 403, 'Anda tidak memiliki akses ke cabang tersebut.');

        $branchContext->setActive($request, $branch);

        return to_route('dashboard')->with('success', 'Cabang aktif diperbarui.');
    }
}
