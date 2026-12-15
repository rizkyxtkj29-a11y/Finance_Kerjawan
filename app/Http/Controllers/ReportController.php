<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\Unit;
use App\Services\ExcelExportService;
use App\Services\FinancialReportService;
use App\Support\FinanceFormat;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        private readonly FinancialReportService $reports,
        private readonly ExcelExportService $excel,
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $tab = $request->query('tab', 'profit_loss');
        $unitId = $user->isPengelolaUnit()
            ? $user->unit_id
            : ($request->filled('unit_id') ? (int) $request->query('unit_id') : null);

        $period = $this->reports->resolvePeriod(
            $request->query('period', 'month'),
            $request->query('start_date'),
            $request->query('end_date')
        );

        $statement = $this->reports->getIncomeStatement($period['start'], $period['end'], $unitId);
        $cashFlow = $this->reports->getCashFlow($period['start'], $period['end'], $unitId);
        $unitPerformance = $this->reports->getUnitPerformance($period['start'], $period['end']);

        if ($user->isPengelolaUnit()) {
            $unitPerformance = $unitPerformance->filter(fn ($r) => $r['unit']->id === $user->unit_id)->values();
        }

        // Annual report
        $year = (int) $request->query('year', now()->year);
        $annualMonthly = [];
        $runningBalance = $this->reports->getCashFlow(
            Carbon::create($year, 1, 1)->startOfDay(),
            Carbon::create($year, 1, 1)->startOfDay(),
            $unitId
        )['opening_balance'];

        for ($m = 1; $m <= 12; $m++) {
            $mStart = Carbon::create($year, $m, 1)->startOfMonth();
            $mEnd = $mStart->copy()->endOfMonth();
            $mStmt = $this->reports->getIncomeStatement($mStart, $mEnd, $unitId);
            $mCf = $this->reports->getCashFlow($mStart, $mEnd, $unitId);
            $runningBalance += $mCf['net_cash_flow'];

            $annualMonthly[] = [
                'month' => $mStart->translatedFormat('F'),
                'income' => $mStmt['revenue'],
                'expense' => $mStmt['cogs'] + $mStmt['total_expenses'],
                'net_profit' => $mStmt['net_profit'],
                'ending_balance' => round($runningBalance, 2),
            ];
        }

        // Transaction report list
        $txList = $this->reports->baseApprovedQuery($unitId)
            ->with(['category', 'unit', 'account'])
            ->whereBetween('transaction_date', [$period['start']->toDateString(), $period['end']->toDateString()])
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->query('category_id')))
            ->when($request->filled('account_id'), fn ($q) => $q->where('account_id', $request->query('account_id')))
            ->orderByDesc('transaction_date')
            ->get();

        $units = Unit::when($user->isPengelolaUnit(), fn ($q) => $q->where('id', $user->unit_id))->orderBy('name')->get();
        $accounts = Account::where('is_active', true)->orderBy('name')->get();
        $categories = Category::where('is_active', true)->orderBy('name')->get();

        return view('reports.index', compact(
            'tab',
            'period',
            'unitId',
            'statement',
            'cashFlow',
            'unitPerformance',
            'year',
            'annualMonthly',
            'txList',
            'units',
            'accounts',
            'categories'
        ));
    }

    public function exportPdf(Request $request)
    {
        $user = $request->user();
        $unitId = $user->isPengelolaUnit()
            ? $user->unit_id
            : ($request->filled('unit_id') ? (int) $request->query('unit_id') : null);

        $period = $this->reports->resolvePeriod(
            $request->query('period', 'month'),
            $request->query('start_date'),
            $request->query('end_date')
        );

        $statement = $this->reports->getIncomeStatement($period['start'], $period['end'], $unitId);
        $cashFlow = $this->reports->getCashFlow($period['start'], $period['end'], $unitId);
        $unitPerformance = $this->reports->getUnitPerformance($period['start'], $period['end']);
        $unit = $unitId ? Unit::find($unitId) : null;

        $pdf = Pdf::loadView('pdf.financial-report', compact('period', 'statement', 'cashFlow', 'unitPerformance', 'unit'));

        return $pdf->download('laporan-keuangan-fin-kerjawan-' . now()->format('Ymd') . '.pdf');
    }

    public function exportExcel(Request $request)
    {
        $user = $request->user();
        $unitId = $user->isPengelolaUnit()
            ? $user->unit_id
            : ($request->filled('unit_id') ? (int) $request->query('unit_id') : null);

        $period = $this->reports->resolvePeriod(
            $request->query('period', 'month'),
            $request->query('start_date'),
            $request->query('end_date')
        );

        $statement = $this->reports->getIncomeStatement($period['start'], $period['end'], $unitId);
        $cashFlow = $this->reports->getCashFlow($period['start'], $period['end'], $unitId);

        $rows = [
            ['LAPORAN LABA RUGI', $period['label'], ''],
            ['Total Pendapatan', '', (float) $statement['revenue']],
            ['Harga Pokok Penjualan (HPP)', '', (float) $statement['cogs']],
            ['Laba Kotor', '', (float) $statement['gross_profit']],
            ['Biaya Operasional', '', (float) $statement['operating_expense']],
            ['Biaya Lainnya', '', (float) $statement['other_expense']],
            ['Laba / Rugi Bersih', '', (float) $statement['net_profit']],
            ['Belanja Aset (Tidak masuk beban)', '', (float) $statement['asset_purchase']],
            ['', '', ''],
            ['LAPORAN ARUS KAS', $period['label'], ''],
            ['Saldo Awal Periode', '', (float) $cashFlow['opening_balance']],
            ['Kas Masuk', '', (float) $cashFlow['cash_in']],
            ['Kas Keluar', '', (float) $cashFlow['cash_out']],
            ['Arus Kas Bersih', '', (float) $cashFlow['net_cash_flow']],
            ['Saldo Akhir Periode', '', (float) $cashFlow['ending_balance']],
        ];

        return $this->excel->download(
            'laporan-keuangan-' . now()->format('Ymd') . '.xlsx',
            ['Pos Laporan', 'Keterangan', 'Nilai (IDR)'],
            $rows,
            'Laporan Keuangan BUMKalurahan Triharjo (' . FinanceFormat::date($period['start']) . ' - ' . FinanceFormat::date($period['end']) . ')'
        );
    }
}
