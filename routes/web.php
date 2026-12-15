<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AssetCapitalController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    // Transaksi
    Route::prefix('transactions')->name('transactions.')->group(function () {
        Route::get('/', [TransactionController::class, 'index'])->middleware('permission:transactions.view')->name('index');
        Route::get('/create', [TransactionController::class, 'create'])->middleware('permission:transactions.create')->name('create');
        Route::post('/', [TransactionController::class, 'store'])->middleware('permission:transactions.create')->name('store');
        Route::get('/export/excel', [TransactionController::class, 'exportExcel'])->middleware('permission:reports.export')->name('export.excel');
        Route::get('/export/pdf', [TransactionController::class, 'exportPdf'])->middleware('permission:reports.export')->name('export.pdf');
        Route::get('/{transaction}', [TransactionController::class, 'show'])->middleware('permission:transactions.view')->name('show');
        Route::get('/{transaction}/edit', [TransactionController::class, 'edit'])->middleware('permission:transactions.edit')->name('edit');
        Route::put('/{transaction}', [TransactionController::class, 'update'])->middleware('permission:transactions.edit')->name('update');
        Route::post('/{transaction}/cancel', [TransactionController::class, 'cancel'])->middleware('permission:transactions.cancel')->name('cancel');
        Route::get('/{transaction}/receipt', [TransactionController::class, 'receipt'])->middleware('permission:transactions.view')->name('receipt');
    });

    // Unit Usaha
    Route::prefix('units')->name('units.')->group(function () {
        Route::get('/', [UnitController::class, 'index'])->middleware('permission:units.view')->name('index');
        Route::post('/', [UnitController::class, 'store'])->middleware('permission:units.manage')->name('store');
        Route::get('/{unit}', [UnitController::class, 'show'])->middleware('permission:units.view')->name('show');
        Route::put('/{unit}', [UnitController::class, 'update'])->middleware('permission:units.manage')->name('update');
    });

    // Kas & Bank
    Route::prefix('accounts')->name('accounts.')->group(function () {
        Route::get('/', [AccountController::class, 'index'])->middleware('permission:accounts.view')->name('index');
        Route::post('/', [AccountController::class, 'store'])->middleware('permission:accounts.manage')->name('store');
        Route::post('/transfer', [AccountController::class, 'transfer'])->middleware('permission:accounts.manage')->name('transfer');
        Route::post('/{account}/opening-balance', [AccountController::class, 'updateOpeningBalance'])->middleware('permission:accounts.manage')->name('opening-balance');
        Route::post('/{account}/reconcile', [AccountController::class, 'reconcile'])->middleware('permission:accounts.reconcile')->name('reconcile');
    });

    // Laporan Keuangan
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->middleware('permission:reports.view')->name('index');
        Route::get('/unit', fn (\Illuminate\Http\Request $r) => redirect()->route('reports.index', ['tab' => 'units', 'unit_id' => $r->query('unit_id')]))
            ->middleware('permission:reports.view')->name('unit');
        Route::get('/export/pdf', [ReportController::class, 'exportPdf'])->middleware('permission:reports.export')->name('export.pdf');
        Route::get('/export/excel', [ReportController::class, 'exportExcel'])->middleware('permission:reports.export')->name('export.excel');
    });

    // Aset & Modal
    Route::prefix('assets')->name('assets.')->group(function () {
        Route::get('/', [AssetCapitalController::class, 'index'])->middleware('permission:assets.view')->name('index');
        Route::post('/asset', [AssetCapitalController::class, 'storeAsset'])->middleware('permission:assets.manage')->name('store-asset');
        Route::post('/capital', [AssetCapitalController::class, 'storeCapital'])->middleware('permission:assets.manage')->name('store-capital');
    });

    // Persetujuan
    Route::prefix('approvals')->name('approvals.')->middleware('permission:transactions.approve')->group(function () {
        Route::get('/', [ApprovalController::class, 'index'])->name('index');
        Route::post('/{transaction}/approve', [ApprovalController::class, 'approve'])->name('approve');
        Route::post('/{transaction}/reject', [ApprovalController::class, 'reject'])->name('reject');
    });

    // Audit Log
    Route::get('/audit-logs', [AuditLogController::class, 'index'])
        ->middleware('permission:audit.view')
        ->name('audit-logs.index');

    // Pengguna & Hak Akses
    Route::prefix('users')->name('users.')->middleware('permission:users.manage')->group(function () {
        Route::get('/', [UserManagementController::class, 'index'])->name('index');
        Route::post('/', [UserManagementController::class, 'store'])->name('store');
        Route::put('/{user}', [UserManagementController::class, 'update'])->name('update');
        Route::post('/roles/{role}/permissions', [UserManagementController::class, 'updateRolePermissions'])->name('roles.permissions');
    });

    // Pengaturan
    Route::prefix('settings')->name('settings.')->middleware('permission:settings.manage')->group(function () {
        Route::get('/', [SettingController::class, 'index'])->name('index');
        Route::post('/', [SettingController::class, 'update'])->name('update');
        Route::post('/categories', [SettingController::class, 'storeCategory'])->name('categories.store');
        Route::post('/clear-demo', [SettingController::class, 'clearDemoData'])->name('clear-demo');
        Route::get('/backup', [SettingController::class, 'backupDatabase'])->name('backup');
    });
});
