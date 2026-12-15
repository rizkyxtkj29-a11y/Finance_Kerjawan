<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\CapitalRecord;
use App\Models\Category;
use App\Models\Setting;
use App\Models\Transaction;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $settings = Setting::pluck('value', 'key');
        $categories = Category::orderBy('type')->orderBy('name')->get();

        return view('settings.index', compact('settings', 'categories'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bumk_name' => ['required', 'string', 'max:150'],
            'bumk_address' => ['nullable', 'string', 'max:300'],
            'director_name' => ['required', 'string', 'max:120'],
            'fiscal_year' => ['required', 'integer', 'min:2020', 'max:2099'],
            'transaction_prefix' => ['required', 'string', 'max:10'],
            'low_cash_threshold' => ['required', 'numeric', 'min:0'],
            'approval_required' => ['nullable', 'boolean'],
            'include_demo_data' => ['nullable', 'boolean'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
        ]);

        $old = Setting::pluck('value', 'key')->toArray();

        $pairs = [
            'bumk_name' => [$validated['bumk_name'], 'profile'],
            'bumk_address' => [$validated['bumk_address'] ?? '', 'profile'],
            'director_name' => [$validated['director_name'], 'profile'],
            'fiscal_year' => [$validated['fiscal_year'], 'finance'],
            'transaction_prefix' => [strtoupper($validated['transaction_prefix']), 'finance'],
            'low_cash_threshold' => [$validated['low_cash_threshold'], 'finance'],
            'approval_required' => [$request->boolean('approval_required') ? '1' : '0', 'finance'],
            'include_demo_data' => [$request->boolean('include_demo_data') ? '1' : '0', 'system'],
        ];

        foreach ($pairs as $key => [$val, $group]) {
            Setting::setValue($key, $val, $group);
        }

        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('logos', 'public');
            Setting::setValue('bumk_logo', $path, 'profile');
        }

        AuditService::log('settings_updated', null, $old, Setting::pluck('value', 'key')->toArray(), 'Perubahan pengaturan aplikasi');

        return redirect()->route('settings.index')->with('success', 'Pengaturan aplikasi berhasil disimpan.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:income,expense'],
            'classification' => ['required', 'in:revenue,cogs,operating_expense,other_expense,asset_purchase'],
        ]);

        $cat = Category::create([
            ...$validated,
            'is_active' => true,
            'is_system' => false,
        ]);

        AuditService::log('category_created', $cat, null, $cat->toArray(), 'Penambahan kategori transaksi baru');

        return redirect()->route('settings.index')->with('success', "Kategori \"{$cat->name}\" berhasil ditambahkan.");
    }

    public function clearDemoData(): RedirectResponse
    {
        Transaction::where('is_demo', true)->forceDelete();
        Asset::where('is_demo', true)->delete();
        CapitalRecord::where('is_demo', true)->delete();
        Setting::setValue('include_demo_data', '0', 'system');

        AuditService::log('demo_data_cleared', null, null, null, 'Menghapus seluruh data simulasi untuk penggunaan operasional riil');

        return redirect()->route('settings.index')->with('success', 'Seluruh data simulasi telah dihapus. Aplikasi siap digunakan untuk data keuangan riil.');
    }

    public function backupDatabase()
    {
        $dbPath = config('database.connections.sqlite.database');
        if (config('database.default') === 'sqlite' && $dbPath && file_exists($dbPath)) {
            AuditService::log('database_backup', null, null, ['driver' => 'sqlite'], 'Unduh cadangan database');

            return response()->download($dbPath, 'backup-fin-kerjawan-' . now()->format('Ymd-His') . '.sqlite');
        }

        return back()->with('error', 'Backup otomatis langsung tersedia untuk SQLite; untuk MySQL silakan gunakan mysqldump sesuai panduan README.');
    }
}
