<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\Unit;
use App\Models\User;
use App\Services\FinancialReportService;
use App\Services\TransactionService;
use Database\Seeders\MasterFinanceSeeder;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FinKerjawanFinancialTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
        $this->seed(MasterFinanceSeeder::class);
        Setting::setValue('include_demo_data', '0', 'system');
    }

    public function test_income_expense_asset_separation_and_profit_loss_calculation(): void
    {
        $direktur = User::where('email', 'direktur@finkerjawan.id')->first();
        $kas = Account::where('code', 'KAS-01')->first();
        $unit1 = Unit::where('code', 'UNIT-01')->first();

        $catSales = Category::where('name', 'Penjualan')->first();
        $catCogs = Category::where('name', 'Pembelian barang')->first();
        $catOps = Category::where('name', 'Operasional')->first();
        $catAsset = Category::where('name', 'Pembelian aset')->first();

        $initialKas = $kas->current_balance;
        $txService = app(TransactionService::class);

        // 1. Income Rp 10.000.000
        $txService->create([
            'type' => 'income',
            'transaction_date' => now()->toDateString(),
            'unit_id' => $unit1->id,
            'account_id' => $kas->id,
            'category_id' => $catSales->id,
            'counterparty' => 'Pelanggan Toko',
            'amount' => 10000000,
            'payment_method' => 'tunai',
        ], $direktur);

        // 2. COGS Rp 4.000.000
        $txService->create([
            'type' => 'expense',
            'transaction_date' => now()->toDateString(),
            'unit_id' => $unit1->id,
            'account_id' => $kas->id,
            'category_id' => $catCogs->id,
            'counterparty' => 'Supplier Beras',
            'amount' => 4000000,
            'payment_method' => 'tunai',
        ], $direktur);

        // 3. Operating Expense Rp 1.500.000
        $txService->create([
            'type' => 'expense',
            'transaction_date' => now()->toDateString(),
            'unit_id' => $unit1->id,
            'account_id' => $kas->id,
            'category_id' => $catOps->id,
            'counterparty' => 'Listrik & Kebersihan',
            'amount' => 1500000,
            'payment_method' => 'tunai',
        ], $direktur);

        // 4. Asset Purchase Rp 2.000.000 (reduces cash, MUST NOT reduce net profit!)
        $txService->create([
            'type' => 'expense',
            'transaction_date' => now()->toDateString(),
            'unit_id' => $unit1->id,
            'account_id' => $kas->id,
            'category_id' => $catAsset->id,
            'counterparty' => 'Toko Peralatan',
            'amount' => 2000000,
            'payment_method' => 'tunai',
        ], $direktur);

        $kas->refresh();
        $expectedKas = $initialKas + 10000000 - 4000000 - 1500000 - 2000000;
        $this->assertEquals($expectedKas, $kas->current_balance);

        $reports = app(FinancialReportService::class);
        $stmt = $reports->getIncomeStatement(now()->startOfMonth(), now()->endOfMonth(), $unit1->id);

        $this->assertEquals(10000000, $stmt['revenue']);
        $this->assertEquals(4000000, $stmt['cogs']);
        $this->assertEquals(6000000, $stmt['gross_profit']);
        $this->assertEquals(1500000, $stmt['operating_expense']);
        $this->assertEquals(4500000, $stmt['net_profit']);
        $this->assertEquals(2000000, $stmt['asset_purchase']);
    }

    public function test_internal_transfer_updates_balances_without_affecting_income_or_expense(): void
    {
        $direktur = User::where('email', 'direktur@finkerjawan.id')->first();
        $kas = Account::where('code', 'KAS-01')->first();
        $bank = Account::where('code', 'BANK-01')->first();

        $kasBefore = $kas->current_balance;
        $bankBefore = $bank->current_balance;

        $txService = app(TransactionService::class);
        $txService->create([
            'type' => 'transfer',
            'transaction_date' => now()->toDateString(),
            'account_id' => $kas->id,
            'destination_account_id' => $bank->id,
            'counterparty' => 'Setoran ke Bank',
            'amount' => 3000000,
            'payment_method' => 'transfer',
        ], $direktur);

        $kas->refresh();
        $bank->refresh();

        $this->assertEquals($kasBefore - 3000000, $kas->current_balance);
        $this->assertEquals($bankBefore + 3000000, $bank->current_balance);

        $reports = app(FinancialReportService::class);
        $stmt = $reports->getIncomeStatement(now()->startOfMonth(), now()->endOfMonth());

        $this->assertEquals(0, $stmt['revenue']);
        $this->assertEquals(0, $stmt['total_expenses']);
        $this->assertEquals(0, $stmt['net_profit']);
    }

    public function test_approval_workflow_and_self_approval_prevention(): void
    {
        $admin = User::where('email', 'admin@finkerjawan.id')->first();
        $direktur = User::where('email', 'direktur@finkerjawan.id')->first();
        $kas = Account::where('code', 'KAS-01')->first();
        $catSales = Category::where('name', 'Penjualan')->first();

        $initialBalance = $kas->current_balance;
        $txService = app(TransactionService::class);

        $tx = $txService->create([
            'type' => 'income',
            'transaction_date' => now()->toDateString(),
            'account_id' => $kas->id,
            'category_id' => $catSales->id,
            'counterparty' => 'Penjualan Harian',
            'amount' => 1250000,
            'payment_method' => 'tunai',
        ], $admin);

        $this->assertEquals('pending', $tx->status);
        $this->assertEquals($initialBalance, $kas->fresh()->current_balance);

        // Admin cannot approve own transaction
        $this->expectException(ValidationException::class);
        $txService->approve($tx, $admin, 'Coba setujui sendiri');
    }

    public function test_director_approval_and_cancellation_reversal_with_audit_log(): void
    {
        $admin = User::where('email', 'admin@finkerjawan.id')->first();
        $direktur = User::where('email', 'direktur@finkerjawan.id')->first();
        $kas = Account::where('code', 'KAS-01')->first();
        $catSales = Category::where('name', 'Penjualan')->first();

        $initialBalance = $kas->current_balance;
        $txService = app(TransactionService::class);

        $tx = $txService->create([
            'type' => 'income',
            'transaction_date' => now()->toDateString(),
            'account_id' => $kas->id,
            'category_id' => $catSales->id,
            'counterparty' => 'Penjualan Harian',
            'amount' => 2000000,
            'payment_method' => 'tunai',
            'idempotency_key' => (string) Str::uuid(),
        ], $admin);

        // Idempotency check
        $duplicate = $txService->create([
            'type' => 'income',
            'transaction_date' => now()->toDateString(),
            'account_id' => $kas->id,
            'category_id' => $catSales->id,
            'counterparty' => 'Penjualan Harian',
            'amount' => 2000000,
            'payment_method' => 'tunai',
            'idempotency_key' => $tx->idempotency_key,
        ], $admin);
        $this->assertEquals($tx->id, $duplicate->id);

        // Approve by Direktur
        $txService->approve($tx, $direktur, 'Bukti nota valid');
        $this->assertEquals($initialBalance + 2000000, $kas->fresh()->current_balance);

        // Cancel / Reversal
        $txService->cancel($tx, $direktur, 'Salah input tanggal transaksi');
        $this->assertEquals('cancelled', $tx->fresh()->status);
        $this->assertEquals($initialBalance, $kas->fresh()->current_balance);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'transaction_cancelled',
            'auditable_id' => $tx->id,
        ]);
    }

    public function test_rbac_access_control_for_pengawas_and_pengelola_unit(): void
    {
        $pengawas = User::where('email', 'pengawas@finkerjawan.id')->first();
        $pengelola = User::where('email', 'unit1@finkerjawan.id')->first();
        $unit2 = Unit::where('code', 'UNIT-02')->first();

        // Pengawas can view dashboard & reports, cannot create transactions
        $this->actingAs($pengawas)->get(route('dashboard'))->assertOk();
        $this->actingAs($pengawas)->get(route('reports.index'))->assertOk();
        $this->actingAs($pengawas)->get(route('transactions.create'))->assertForbidden();

        // Pengelola Unit 1 cannot view Unit 2
        $this->actingAs($pengelola)->get(route('units.show', $unit2))->assertForbidden();
    }

    public function test_pdf_and_excel_exports_return_valid_responses(): void
    {
        $direktur = User::where('email', 'direktur@finkerjawan.id')->first();

        $this->actingAs($direktur)
            ->get(route('reports.export.pdf'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($direktur)
            ->get(route('reports.export.excel'))
            ->assertOk();

        $this->actingAs($direktur)
            ->get(route('transactions.export.excel'))
            ->assertOk();
    }
}
