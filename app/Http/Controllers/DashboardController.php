<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Transaction;
use App\Services\FinancialReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly FinancialReportService $reports)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $unitId = $user->isPengelolaUnit() ? $user->unit_id : null;

        $period = $this->reports->resolvePeriod(
            $request->query('period', 'month'),
            $request->query('start_date'),
            $request->query('end_date')
        );

        $statement = $this->reports->getIncomeStatement($period['start'], $period['end'], $unitId);
        $totalCashBank = $this->reports->getTotalCashAndBankBalance($unitId);

        $basePeriodQuery = $this->reports->baseApprovedQuery($unitId)
            ->whereBetween('transaction_date', [$period['start']->toDateString(), $period['end']->toDateString()]);

        $transactionCount = (clone $basePeriodQuery)->count();

        $largestIncome = (clone $basePeriodQuery)
            ->with(['category', 'unit'])
            ->where('type', 'income')
            ->orderByDesc('amount')
            ->first();

        $largestExpense = (clone $basePeriodQuery)
            ->with(['category', 'unit'])
            ->where('type', 'expense')
            ->orderByDesc('amount')
            ->first();

        $includeDemo = $this->reports->includeDemo();

        $recentTransactions = Transaction::query()
            ->with(['category', 'unit', 'account'])
            ->when(! $includeDemo, fn ($q) => $q->where('is_demo', false))
            ->when($unitId, fn ($q) => $q->where('unit_id', $unitId))
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $lowCashAccounts = Account::query()
            ->where('is_active', true)
            ->when(! $includeDemo, fn ($q) => $q->where('is_demo', false))
            ->when($unitId, fn ($q) => $q->where('unit_id', $unitId))
            ->get()
            ->filter(fn (Account $acc) => $acc->current_balance < (float) $acc->minimum_balance)
            ->values();

        $pendingTransactions = Transaction::query()
            ->with(['creator', 'unit'])
            ->where('status', 'pending')
            ->when(! $includeDemo, fn ($q) => $q->where('is_demo', false))
            ->when($unitId, fn ($q) => $q->where('unit_id', $unitId))
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $monthlyTrend = $this->reports->getMonthlyTrend(6, $unitId);
        $unitPerformance = $this->reports->getUnitPerformance($period['start'], $period['end']);

        if ($unitId) {
            $unitPerformance = $unitPerformance->filter(fn ($row) => $row['unit']->id === $unitId)->values();
        }

        return view('dashboard.index', [
            'period' => $period,
            'statement' => $statement,
            'totalCashBank' => $totalCashBank,
            'transactionCount' => $transactionCount,
            'largestIncome' => $largestIncome,
            'largestExpense' => $largestExpense,
            'recentTransactions' => $recentTransactions,
            'lowCashAccounts' => $lowCashAccounts,
            'pendingTransactions' => $pendingTransactions,
            'monthlyTrend' => $monthlyTrend,
            'unitPerformance' => $unitPerformance,
        ]);
    }
}
