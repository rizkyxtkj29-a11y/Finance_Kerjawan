<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\Unit;
use App\Services\AuditService;
use App\Services\FinancialReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UnitController extends Controller
{
    public function __construct(private readonly FinancialReportService $reports)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $period = $this->reports->resolvePeriod(
            $request->query('period', 'month'),
            $request->query('start_date'),
            $request->query('end_date')
        );

        $performance = $this->reports->getUnitPerformance($period['start'], $period['end']);

        if ($user->isPengelolaUnit()) {
            $performance = $performance->filter(fn ($row) => $row['unit']->id === $user->unit_id)->values();
        }

        $mostProfitable = $performance->sortByDesc('net_profit')->first();
        $lossUnits = $performance->filter(fn ($r) => $r['net_profit'] < 0)->values();

        return view('units.index', [
            'period' => $period,
            'performance' => $performance,
            'mostProfitable' => $mostProfitable,
            'lossUnits' => $lossUnits,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:units,code'],
            'name' => ['required', 'string', 'max:120'],
            'manager_name' => ['nullable', 'string', 'max:120'],
            'started_at' => ['nullable', 'date'],
            'initial_capital' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $unit = Unit::create([
            'code' => strtoupper($validated['code']),
            'name' => $validated['name'],
            'manager_name' => $validated['manager_name'] ?? null,
            'started_at' => $validated['started_at'] ?? now()->toDateString(),
            'initial_capital' => $validated['initial_capital'] ?? 0,
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        AuditService::log('unit_created', $unit, null, $unit->toArray(), 'Penambahan unit usaha baru');

        return redirect()->route('units.index')->with('success', "Unit usaha \"{$unit->name}\" berhasil ditambahkan.");
    }

    public function show(Request $request, Unit $unit): View
    {
        $user = $request->user();
        if ($user->isPengelolaUnit() && $user->unit_id !== $unit->id) {
            abort(403, 'Anda hanya dapat melihat unit usaha Anda sendiri.');
        }

        $period = $this->reports->resolvePeriod(
            $request->query('period', 'year'),
            $request->query('start_date'),
            $request->query('end_date')
        );

        $statement = $this->reports->getIncomeStatement($period['start'], $period['end'], $unit->id);
        $monthlyTrend = $this->reports->getMonthlyTrend(6, $unit->id);
        $cashBalance = $this->reports->getTotalCashAndBankBalance($unit->id);

        $transactions = Transaction::with(['category', 'account', 'creator'])
            ->where('unit_id', $unit->id)
            ->when(! $this->reports->includeDemo(), fn ($q) => $q->where('is_demo', false))
            ->whereBetween('transaction_date', [$period['start']->toDateString(), $period['end']->toDateString()])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('units.show', compact('unit', 'period', 'statement', 'monthlyTrend', 'cashBalance', 'transactions'));
    }

    public function update(Request $request, Unit $unit): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'manager_name' => ['nullable', 'string', 'max:120'],
            'started_at' => ['nullable', 'date'],
            'initial_capital' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $old = $unit->toArray();
        $unit->update([
            'name' => $validated['name'],
            'manager_name' => $validated['manager_name'] ?? null,
            'started_at' => $validated['started_at'] ?? $unit->started_at,
            'initial_capital' => $validated['initial_capital'] ?? $unit->initial_capital,
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active', $unit->is_active),
        ]);

        AuditService::log('unit_updated', $unit, $old, $unit->fresh()->toArray(), 'Pembaruan data unit usaha');

        return redirect()->route('units.show', $unit)->with('success', 'Data unit usaha berhasil diperbarui.');
    }
}
