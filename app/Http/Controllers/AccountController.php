<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\AccountReconciliation;
use App\Models\Transaction;
use App\Models\Unit;
use App\Services\AuditService;
use App\Services\FinancialReportService;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __construct(
        private readonly FinancialReportService $reports,
        private readonly TransactionService $txService,
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $includeDemo = $this->reports->includeDemo();

        $accounts = Account::with('unit')
            ->when(! $includeDemo, fn ($q) => $q->where('is_demo', false))
            ->when($user->isPengelolaUnit(), fn ($q) => $q->where('unit_id', $user->unit_id))
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        $totalBalance = $accounts->where('is_active', true)->sum(fn ($a) => $a->current_balance);
        $units = Unit::where('is_active', true)->orderBy('name')->get();

        $recentMutations = Transaction::with(['account', 'destinationAccount', 'category'])
            ->where('status', 'approved')
            ->when(! $includeDemo, fn ($q) => $q->where('is_demo', false))
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        return view('accounts.index', compact('accounts', 'totalBalance', 'units', 'recentMutations'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:accounts,code'],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:cash,bank'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'account_number' => ['nullable', 'string', 'max:60'],
            'account_holder' => ['nullable', 'string', 'max:120'],
            'unit_id' => ['nullable', 'exists:units,id'],
            'opening_balance' => ['required', 'numeric', 'min:0'],
            'minimum_balance' => ['nullable', 'numeric', 'min:0'],
        ]);

        $account = Account::create([
            'code' => strtoupper($validated['code']),
            'name' => $validated['name'],
            'type' => $validated['type'],
            'bank_name' => $validated['bank_name'] ?? null,
            'account_number' => $validated['account_number'] ?? null,
            'account_holder' => $validated['account_holder'] ?? null,
            'unit_id' => $validated['unit_id'] ?? null,
            'opening_balance' => $validated['opening_balance'],
            'minimum_balance' => $validated['minimum_balance'] ?? 1000000,
            'is_active' => true,
        ]);

        AuditService::log('account_created', $account, null, $account->toArray(), 'Pembuatan akun kas/bank baru');

        return redirect()->route('accounts.index')->with('success', "Akun \"{$account->name}\" berhasil ditambahkan.");
    }

    public function updateOpeningBalance(Request $request, Account $account): RedirectResponse
    {
        $validated = $request->validate([
            'opening_balance' => ['required', 'numeric', 'min:0'],
            'minimum_balance' => ['required', 'numeric', 'min:0'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $old = ['opening_balance' => $account->opening_balance, 'minimum_balance' => $account->minimum_balance];
        $account->update([
            'opening_balance' => $validated['opening_balance'],
            'minimum_balance' => $validated['minimum_balance'],
        ]);

        AuditService::log('opening_balance_updated', $account, $old, [
            'opening_balance' => $account->opening_balance,
            'minimum_balance' => $account->minimum_balance,
        ], $validated['reason']);

        return redirect()->route('accounts.index')->with('success', "Saldo awal {$account->name} berhasil diperbarui dan tercatat di Audit Log.");
    }

    public function transfer(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'transaction_date' => ['required', 'date'],
            'account_id' => ['required', 'exists:accounts,id'],
            'destination_account_id' => ['required', 'exists:accounts,id', 'different:account_id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'destination_account_id.different' => 'Rekening tujuan harus berbeda dengan rekening asal.',
        ]);

        $source = Account::findOrFail($validated['account_id']);
        $dest = Account::findOrFail($validated['destination_account_id']);

        $tx = $this->txService->create([
            'type' => 'transfer',
            'transaction_date' => $validated['transaction_date'],
            'account_id' => $source->id,
            'destination_account_id' => $dest->id,
            'counterparty' => "Transfer: {$source->name} -> {$dest->name}",
            'amount' => $validated['amount'],
            'payment_method' => 'transfer',
            'description' => $validated['description'] ?: "Transfer saldo dari {$source->name} ke {$dest->name}",
        ], $request->user());

        return redirect()->route('accounts.index')->with('success', "Transfer {$tx->transaction_number} berhasil dicatat tanpa memengaruhi pendapatan/pengeluaran BUMK.");
    }

    public function reconcile(Request $request, Account $account): RedirectResponse
    {
        $validated = $request->validate([
            'reconciled_date' => ['required', 'date'],
            'physical_balance' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $systemBalance = $account->current_balance;
        $physicalBalance = round((float) $validated['physical_balance'], 2);
        $diff = round($physicalBalance - $systemBalance, 2);

        $rec = AccountReconciliation::create([
            'account_id' => $account->id,
            'reconciled_date' => $validated['reconciled_date'],
            'system_balance' => $systemBalance,
            'physical_balance' => $physicalBalance,
            'difference' => $diff,
            'notes' => $validated['notes'] ?? null,
            'reconciled_by' => $request->user()->id,
        ]);

        AuditService::log('account_reconciled', $rec, null, $rec->toArray(), 'Rekonsiliasi saldo kas/bank');

        return redirect()->route('accounts.index')->with('success', "Rekonsiliasi {$account->name} berhasil dicatat (Selisih: Rp " . number_format($diff, 0, ',', '.') . ').');
    }
}
