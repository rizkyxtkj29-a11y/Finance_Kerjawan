<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\Unit;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class FinancialReportService
{
    public function includeDemo(): bool
    {
        return Setting::getValue('include_demo_data', '1') === '1';
    }

    /**
     * Resolve start & end dates from filter preset.
     *
     * @return array{start: Carbon, end: Carbon, label: string, preset: string}
     */
    public function resolvePeriod(?string $preset, ?string $startDate = null, ?string $endDate = null): array
    {
        $now = now('Asia/Jakarta');
        $preset = $preset ?: 'month';

        return match ($preset) {
            'today' => [
                'start' => $now->copy()->startOfDay(),
                'end' => $now->copy()->endOfDay(),
                'label' => 'Hari Ini (' . $now->format('d/m/Y') . ')',
                'preset' => 'today',
            ],
            'week' => [
                'start' => $now->copy()->startOfWeek(),
                'end' => $now->copy()->endOfWeek(),
                'label' => 'Minggu Ini',
                'preset' => 'week',
            ],
            'year' => [
                'start' => $now->copy()->startOfYear(),
                'end' => $now->copy()->endOfYear(),
                'label' => 'Tahun Ini (' . $now->year . ')',
                'preset' => 'year',
            ],
            'custom' => [
                'start' => $startDate ? Carbon::parse($startDate, 'Asia/Jakarta')->startOfDay() : $now->copy()->startOfMonth(),
                'end' => $endDate ? Carbon::parse($endDate, 'Asia/Jakarta')->endOfDay() : $now->copy()->endOfMonth(),
                'label' => 'Rentang Khusus',
                'preset' => 'custom',
            ],
            default => [
                'start' => $now->copy()->startOfMonth(),
                'end' => $now->copy()->endOfMonth(),
                'label' => 'Bulan Ini (' . $now->translatedFormat('F Y') . ')',
                'preset' => 'month',
            ],
        };
    }

    public function baseApprovedQuery(?int $unitId = null, ?bool $includeDemo = null): Builder
    {
        $demo = $includeDemo ?? $this->includeDemo();

        $query = Transaction::query()
            ->where('status', 'approved')
            ->when(! $demo, fn (Builder $q) => $q->where('is_demo', false));

        if ($unitId) {
            $query->where('unit_id', $unitId);
        }

        return $query;
    }

    /**
     * Compute Income Statement (Laba Rugi) accurately.
     * Asset purchases (classification = asset_purchase) and internal transfers are excluded from expenses.
     *
     * @return array<string, mixed>
     */
    public function getIncomeStatement(Carbon $start, Carbon $end, ?int $unitId = null): array
    {
        $transactions = $this->baseApprovedQuery($unitId)
            ->with('category')
            ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])
            ->whereIn('type', ['income', 'expense'])
            ->get();

        $revenue = 0.0;
        $cogs = 0.0;
        $operatingExpense = 0.0;
        $otherExpense = 0.0;
        $assetPurchase = 0.0;

        $revenueByCategory = [];
        $expenseByCategory = [];

        foreach ($transactions as $tx) {
            $amount = (float) $tx->amount;
            $catName = $tx->category?->name ?? 'Lainnya';
            $classification = $tx->category?->classification;

            if ($tx->type === 'income') {
                $revenue += $amount;
                $revenueByCategory[$catName] = ($revenueByCategory[$catName] ?? 0) + $amount;
            } elseif ($tx->type === 'expense') {
                match ($classification) {
                    'cogs' => $cogs += $amount,
                    'asset_purchase' => $assetPurchase += $amount,
                    'other_expense' => $otherExpense += $amount,
                    default => $operatingExpense += $amount,
                };

                if ($classification !== 'asset_purchase') {
                    $expenseByCategory[$catName] = ($expenseByCategory[$catName] ?? 0) + $amount;
                }
            }
        }

        $grossProfit = $revenue - $cogs;
        $totalExpenses = $operatingExpense + $otherExpense;
        $netProfit = $grossProfit - $totalExpenses;

        return [
            'revenue' => round($revenue, 2),
            'cogs' => round($cogs, 2),
            'gross_profit' => round($grossProfit, 2),
            'operating_expense' => round($operatingExpense, 2),
            'other_expense' => round($otherExpense, 2),
            'total_expenses' => round($totalExpenses, 2),
            'net_profit' => round($netProfit, 2),
            'asset_purchase' => round($assetPurchase, 2),
            'revenue_by_category' => $revenueByCategory,
            'expense_by_category' => $expenseByCategory,
        ];
    }

    /**
     * Compute Cash Flow Statement (Arus Kas) accurately.
     *
     * @return array<string, float>
     */
    public function getCashFlow(Carbon $start, Carbon $end, ?int $unitId = null): array
    {
        $demo = $this->includeDemo();

        $accounts = Account::query()
            ->when(! $demo, fn (Builder $q) => $q->where('is_demo', false))
            ->when($unitId, fn (Builder $q) => $q->where('unit_id', $unitId))
            ->get();

        $totalOpening = (float) $accounts->sum('opening_balance');

        // Transactions before start date affect opening cash balance for the period
        $priorInflow = (float) $this->baseApprovedQuery($unitId, $demo)
            ->where('type', 'income')
            ->where('transaction_date', '<', $start->toDateString())
            ->sum('amount');

        $priorOutflow = (float) $this->baseApprovedQuery($unitId, $demo)
            ->where('type', 'expense')
            ->where('transaction_date', '<', $start->toDateString())
            ->sum('amount');

        $periodOpening = round($totalOpening + $priorInflow - $priorOutflow, 2);

        $cashIn = (float) $this->baseApprovedQuery($unitId, $demo)
            ->where('type', 'income')
            ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])
            ->sum('amount');

        $cashOut = (float) $this->baseApprovedQuery($unitId, $demo)
            ->where('type', 'expense')
            ->whereBetween('transaction_date', [$start->toDateString(), $end->toDateString()])
            ->sum('amount');

        $netCashFlow = round($cashIn - $cashOut, 2);
        $endingBalance = round($periodOpening + $netCashFlow, 2);

        return [
            'opening_balance' => $periodOpening,
            'cash_in' => round($cashIn, 2),
            'cash_out' => round($cashOut, 2),
            'net_cash_flow' => $netCashFlow,
            'ending_balance' => $endingBalance,
        ];
    }

    public function getTotalCashAndBankBalance(?int $unitId = null): float
    {
        $demo = $this->includeDemo();

        $accounts = Account::query()
            ->where('is_active', true)
            ->when(! $demo, fn (Builder $q) => $q->where('is_demo', false))
            ->when($unitId, fn (Builder $q) => $q->where('unit_id', $unitId))
            ->get();

        return round((float) $accounts->sum(fn (Account $acc) => $acc->current_balance), 2);
    }

    /**
     * Monthly series for the last 6 or 12 months.
     *
     * @return array<string, mixed>
     */
    public function getMonthlyTrend(int $months = 6, ?int $unitId = null): array
    {
        $labels = [];
        $incomeData = [];
        $expenseData = [];
        $profitData = [];

        $startMonth = now('Asia/Jakarta')->startOfMonth()->subMonths($months - 1);

        for ($i = 0; $i < $months; $i++) {
            $mStart = $startMonth->copy()->addMonths($i)->startOfMonth();
            $mEnd = $mStart->copy()->endOfMonth();

            $statement = $this->getIncomeStatement($mStart, $mEnd, $unitId);

            $labels[] = $mStart->translatedFormat('M Y');
            $incomeData[] = $statement['revenue'];
            $expenseData[] = $statement['cogs'] + $statement['total_expenses'];
            $profitData[] = $statement['net_profit'];
        }

        return [
            'labels' => $labels,
            'income' => $incomeData,
            'expense' => $expenseData,
            'profit' => $profitData,
        ];
    }

    /**
     * Unit performance summary for a given period.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getUnitPerformance(Carbon $start, Carbon $end): Collection
    {
        $units = Unit::orderBy('id')->get();
        $totalIncomeAll = 0.0;

        $rows = $units->map(function (Unit $unit) use ($start, $end, &$totalIncomeAll) {
            $statement = $this->getIncomeStatement($start, $end, $unit->id);
            $totalIncomeAll += $statement['revenue'];

            return [
                'unit' => $unit,
                'income' => $statement['revenue'],
                'expense' => round($statement['cogs'] + $statement['total_expenses'], 2),
                'asset_purchase' => $statement['asset_purchase'],
                'net_profit' => $statement['net_profit'],
                'cash_balance' => $this->getTotalCashAndBankBalance($unit->id),
            ];
        });

        return $rows->map(function (array $row) use ($totalIncomeAll) {
            $row['contribution_percent'] = $totalIncomeAll > 0
                ? round(($row['income'] / $totalIncomeAll) * 100, 1)
                : 0.0;

            return $row;
        });
    }
}
