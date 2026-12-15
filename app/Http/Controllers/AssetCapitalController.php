<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Asset;
use App\Models\CapitalRecord;
use App\Models\Unit;
use App\Services\AuditService;
use App\Services\FinancialReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssetCapitalController extends Controller
{
    public function __construct(private readonly FinancialReportService $reports)
    {
    }

    public function index(): View
    {
        $includeDemo = $this->reports->includeDemo();

        $assets = Asset::with('unit')
            ->when(! $includeDemo, fn ($q) => $q->where('is_demo', false))
            ->orderByDesc('purchase_date')
            ->get();

        $capitals = CapitalRecord::with(['unit', 'account', 'creator'])
            ->when(! $includeDemo, fn ($q) => $q->where('is_demo', false))
            ->orderByDesc('record_date')
            ->get();

        $totalAcquisition = $assets->sum('acquisition_cost');
        $totalBookValue = $assets->sum(fn (Asset $a) => $a->book_value);
        $totalCapital = $capitals->sum(fn (CapitalRecord $c) => $c->type === 'withdrawal' ? -$c->amount : $c->amount);

        $units = Unit::where('is_active', true)->orderBy('name')->get();
        $accounts = Account::where('is_active', true)->orderBy('name')->get();

        return view('assets.index', compact(
            'assets',
            'capitals',
            'totalAcquisition',
            'totalBookValue',
            'totalCapital',
            'units',
            'accounts'
        ));
    }

    public function storeAsset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:assets,code'],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:80'],
            'purchase_date' => ['required', 'date'],
            'acquisition_cost' => ['required', 'numeric', 'min:0'],
            'useful_life_years' => ['required', 'integer', 'min:0', 'max:50'],
            'salvage_value' => ['nullable', 'numeric', 'min:0'],
            'depreciation_method' => ['required', 'in:straight_line,none'],
            'location' => ['nullable', 'string', 'max:150'],
            'unit_id' => ['nullable', 'exists:units,id'],
            'condition' => ['required', 'in:baik,rusak_ringan,rusak_berat'],
            'ownership_status' => ['required', 'in:milik_bumk,sewa,hibah'],
            'document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $docPath = $request->hasFile('document')
            ? $request->file('document')->store('assets', 'public')
            : null;

        $asset = Asset::create([
            'code' => strtoupper($validated['code']),
            'name' => $validated['name'],
            'category' => $validated['category'],
            'purchase_date' => $validated['purchase_date'],
            'acquisition_cost' => $validated['acquisition_cost'],
            'useful_life_years' => $validated['useful_life_years'],
            'salvage_value' => $validated['salvage_value'] ?? 0,
            'depreciation_method' => $validated['depreciation_method'],
            'location' => $validated['location'] ?? null,
            'unit_id' => $validated['unit_id'] ?? null,
            'condition' => $validated['condition'],
            'ownership_status' => $validated['ownership_status'],
            'document_path' => $docPath,
        ]);

        AuditService::log('asset_created', $asset, null, $asset->toArray(), 'Pencatatan aset baru BUMK');

        return redirect()->route('assets.index')->with('success', "Aset \"{$asset->name}\" berhasil dicatat.");
    }

    public function storeCapital(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'record_date' => ['required', 'date'],
            'type' => ['required', 'in:initial,addition,withdrawal'],
            'source' => ['required', 'string', 'max:150'],
            'amount' => ['required', 'numeric', 'min:1'],
            'unit_id' => ['nullable', 'exists:units,id'],
            'account_id' => ['nullable', 'exists:accounts,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $record = CapitalRecord::create([
            ...$validated,
            'created_by' => $request->user()->id,
        ]);

        AuditService::log('capital_recorded', $record, null, $record->toArray(), 'Pencatatan perubahan modal BUMK');

        return redirect()->route('assets.index')->with('success', 'Catatan modal berhasil disimpan.');
    }
}
