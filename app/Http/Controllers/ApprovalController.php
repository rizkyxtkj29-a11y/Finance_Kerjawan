<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\FinancialReportService;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function __construct(
        private readonly TransactionService $txService,
        private readonly FinancialReportService $reports,
    ) {
    }

    public function index(): View
    {
        $includeDemo = $this->reports->includeDemo();

        $pending = Transaction::with(['creator', 'unit', 'account', 'category'])
            ->where('status', 'pending')
            ->when(! $includeDemo, fn ($q) => $q->where('is_demo', false))
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->get();

        $history = Transaction::with(['creator', 'approver', 'unit'])
            ->whereIn('status', ['approved', 'rejected'])
            ->whereNotNull('approved_at')
            ->when(! $includeDemo, fn ($q) => $q->where('is_demo', false))
            ->orderByDesc('approved_at')
            ->limit(20)
            ->get();

        return view('approvals.index', compact('pending', 'history'));
    }

    public function approve(Request $request, Transaction $transaction): RedirectResponse
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->txService->approve($transaction, $request->user(), $validated['notes'] ?? null);

        return back()->with('success', "Transaksi {$transaction->transaction_number} berhasil disetujui.");
    }

    public function reject(Request $request, Transaction $transaction): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'reason.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $this->txService->reject($transaction, $request->user(), $validated['reason']);

        return back()->with('success', "Transaksi {$transaction->transaction_number} telah ditolak.");
    }
}
