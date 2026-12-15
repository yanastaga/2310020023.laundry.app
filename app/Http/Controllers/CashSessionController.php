<?php

namespace App\Http\Controllers;

use App\Models\CashSession;
use App\Models\Payment;
use App\Services\BranchContext;
use App\Services\CashSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CashSessionController extends Controller
{
    public function __construct(
        private BranchContext $branchContext,
        private CashSessionService $cashSessionService,
    ) {}

    public function index(Request $request): View
    {
        $branch = $this->branchContext->active($request);
        abort_if($branch === null, 403, 'Cabang aktif tidak ditemukan.');

        $openSession = CashSession::query()
            ->where('branch_id', $branch->id)
            ->where('kasir_id', $request->user()->id)
            ->where('status', CashSession::STATUS_OPEN)
            ->first();
        $history = CashSession::query()
            ->where('branch_id', $branch->id)
            ->where('kasir_id', $request->user()->id)
            ->where('status', CashSession::STATUS_CLOSED)
            ->orderByDesc('closed_at')
            ->limit(20)
            ->get();

        return view('cash-sessions.index', [
            'activeBranch' => $branch,
            'openSession' => $openSession,
            'history' => $history,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $branch = $this->branchContext->active($request);
        abort_if($branch === null, 403, 'Cabang aktif tidak ditemukan.');
        $validated = $request->validate([
            'opening_balance' => ['required', 'integer', 'min:0'],
        ]);

        try {
            $session = $this->cashSessionService->openSession(
                $branch->id,
                $request->user()->id,
                (int) $validated['opening_balance'],
            );
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors())->withInput();
        }

        return to_route('cash-sessions.index')
            ->with('success', 'Sesi kas dibuka. Kas awal Rp '.number_format($session->opening_balance, 0, ',', '.').'.');
    }

    public function closeForm(Request $request, CashSession $session): View|RedirectResponse
    {
        $this->authorizeSessionAccess($request, $session);

        if ($session->status !== CashSession::STATUS_OPEN) {
            return to_route('cash-sessions.index')->with('error', 'Sesi ini sudah ditutup.');
        }

        $cashIn = $session->payments()
            ->where('status', Payment::STATUS_SUCCESS)
            ->sum('amount');

        return view('cash-sessions.close', [
            'session' => $session,
            'cashIn' => (int) $cashIn,
            'expected' => (int) $session->opening_balance + (int) $cashIn,
        ]);
    }

    public function close(Request $request, CashSession $session): RedirectResponse
    {
        $this->authorizeSessionAccess($request, $session);
        $validated = $request->validate([
            'actual_balance' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $closedSession = $this->cashSessionService->closeSession(
                $session,
                (int) $validated['actual_balance'],
                $validated['notes'] ?? null,
            );
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors())->withInput();
        }

        $differenceAmount = (int) $closedSession->difference_amount;
        $differenceText = $differenceAmount === 0
            ? 'cocok'
            : (($differenceAmount > 0 ? 'lebih' : 'kurang')
                .' Rp '.number_format(abs($differenceAmount), 0, ',', '.'));

        return to_route('cash-sessions.index')
            ->with('success', 'Sesi kas ditutup. Selisih: '.$differenceText.'.');
    }

    private function authorizeSessionAccess(Request $request, CashSession $session): void
    {
        abort_unless($this->branchContext->canAccess($request->user(), $session->branch_id), 403);
        abort_unless($session->kasir_id === $request->user()->id, 403, 'Sesi kas milik kasir lain.');
    }
}
