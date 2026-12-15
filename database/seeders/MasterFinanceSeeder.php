<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Category;
use App\Models\ChartOfAccount;
use App\Models\FiscalPeriod;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MasterFinanceSeeder extends Seeder
{
    public function run(): void
    {
        $coas = [
            ['code' => '1101', 'name' => 'Kas Tunai', 'type' => 'asset', 'normal_balance' => 'debit'],
            ['code' => '1102', 'name' => 'Rekening Bank', 'type' => 'asset', 'normal_balance' => 'debit'],
            ['code' => '1201', 'name' => 'Aset Tetap', 'type' => 'asset', 'normal_balance' => 'debit'],
            ['code' => '3101', 'name' => 'Modal BUMKalurahan', 'type' => 'equity', 'normal_balance' => 'credit'],
            ['code' => '4101', 'name' => 'Pendapatan Penjualan', 'type' => 'revenue', 'normal_balance' => 'credit'],
            ['code' => '4102', 'name' => 'Pendapatan Jasa', 'type' => 'revenue', 'normal_balance' => 'credit'],
            ['code' => '4103', 'name' => 'Pendapatan Sewa', 'type' => 'revenue', 'normal_balance' => 'credit'],
            ['code' => '4104', 'name' => 'Pendapatan Usaha & Bagi Hasil', 'type' => 'revenue', 'normal_balance' => 'credit'],
            ['code' => '4199', 'name' => 'Pendapatan Lainnya', 'type' => 'revenue', 'normal_balance' => 'credit'],
            ['code' => '5101', 'name' => 'Harga Pokok Penjualan / Pembelian Barang', 'type' => 'cogs', 'normal_balance' => 'debit'],
            ['code' => '6101', 'name' => 'Beban Gaji dan Honorarium', 'type' => 'expense', 'normal_balance' => 'debit'],
            ['code' => '6102', 'name' => 'Beban Operasional', 'type' => 'expense', 'normal_balance' => 'debit'],
            ['code' => '6103', 'name' => 'Beban Transportasi', 'type' => 'expense', 'normal_balance' => 'debit'],
            ['code' => '6104', 'name' => 'Beban Listrik dan Internet', 'type' => 'expense', 'normal_balance' => 'debit'],
            ['code' => '6105', 'name' => 'Beban Pemeliharaan', 'type' => 'expense', 'normal_balance' => 'debit'],
            ['code' => '6106', 'name' => 'Beban Administrasi', 'type' => 'expense', 'normal_balance' => 'debit'],
            ['code' => '6201', 'name' => 'Pajak dan Retribusi', 'type' => 'expense', 'normal_balance' => 'debit'],
            ['code' => '6299', 'name' => 'Pengeluaran Lainnya', 'type' => 'expense', 'normal_balance' => 'debit'],
        ];

        foreach ($coas as $coa) {
            ChartOfAccount::updateOrCreate(['code' => $coa['code']], $coa);
        }

        $coaMap = ChartOfAccount::pluck('id', 'code');

        $categories = [
            // Income
            ['name' => 'Penjualan', 'type' => 'income', 'classification' => 'revenue', 'coa' => '4101'],
            ['name' => 'Pendapatan jasa', 'type' => 'income', 'classification' => 'revenue', 'coa' => '4102'],
            ['name' => 'Pendapatan sewa', 'type' => 'income', 'classification' => 'revenue', 'coa' => '4103'],
            ['name' => 'Pendapatan usaha', 'type' => 'income', 'classification' => 'revenue', 'coa' => '4104'],
            ['name' => 'Bagi hasil', 'type' => 'income', 'classification' => 'revenue', 'coa' => '4104'],
            ['name' => 'Pendapatan lainnya', 'type' => 'income', 'classification' => 'revenue', 'coa' => '4199'],

            // Expense
            ['name' => 'Pembelian barang', 'type' => 'expense', 'classification' => 'cogs', 'coa' => '5101'],
            ['name' => 'Gaji dan honorarium', 'type' => 'expense', 'classification' => 'operating_expense', 'coa' => '6101'],
            ['name' => 'Operasional', 'type' => 'expense', 'classification' => 'operating_expense', 'coa' => '6102'],
            ['name' => 'Transportasi', 'type' => 'expense', 'classification' => 'operating_expense', 'coa' => '6103'],
            ['name' => 'Listrik dan internet', 'type' => 'expense', 'classification' => 'operating_expense', 'coa' => '6104'],
            ['name' => 'Pemeliharaan', 'type' => 'expense', 'classification' => 'operating_expense', 'coa' => '6105'],
            ['name' => 'Pembelian aset', 'type' => 'expense', 'classification' => 'asset_purchase', 'coa' => '1201'],
            ['name' => 'Administrasi', 'type' => 'expense', 'classification' => 'operating_expense', 'coa' => '6106'],
            ['name' => 'Pajak dan retribusi', 'type' => 'expense', 'classification' => 'other_expense', 'coa' => '6201'],
            ['name' => 'Pengeluaran lainnya', 'type' => 'expense', 'classification' => 'other_expense', 'coa' => '6299'],
        ];

        foreach ($categories as $cat) {
            Category::updateOrCreate(
                ['name' => $cat['name'], 'type' => $cat['type']],
                [
                    'classification' => $cat['classification'],
                    'chart_of_account_id' => $coaMap[$cat['coa']] ?? null,
                    'is_active' => true,
                    'is_system' => true,
                ]
            );
        }

        $units = [
            [
                'code' => 'UNIT-01',
                'name' => 'Unit Usaha 1',
                'description' => 'Unit usaha perdagangan dan sembako warga Triharjo (dapat diubah namanya oleh Direktur).',
                'manager_name' => 'Agus Prasetyo',
                'started_at' => now()->startOfYear()->toDateString(),
                'initial_capital' => 25000000,
                'is_active' => true,
            ],
            [
                'code' => 'UNIT-02',
                'name' => 'Unit Usaha 2',
                'description' => 'Unit usaha jasa penyewaan peralatan dan gedung serbaguna.',
                'manager_name' => 'Dewi Lestari',
                'started_at' => now()->startOfYear()->toDateString(),
                'initial_capital' => 20000000,
                'is_active' => true,
            ],
            [
                'code' => 'UNIT-03',
                'name' => 'Unit Usaha 3',
                'description' => 'Unit usaha pengelolaan wisata dan pasar kalurahan.',
                'manager_name' => 'Hendra Kusuma',
                'started_at' => now()->startOfYear()->toDateString(),
                'initial_capital' => 15000000,
                'is_active' => true,
            ],
        ];

        foreach ($units as $u) {
            Unit::updateOrCreate(['code' => $u['code']], $u);
        }

        $unit1 = Unit::where('code', 'UNIT-01')->first();
        $pengelolaRole = Role::where('slug', 'pengelola_unit')->first();

        if ($unit1 && $pengelolaRole) {
            User::updateOrCreate(
                ['email' => 'unit1@finkerjawan.id'],
                [
                    'name' => 'Agus Prasetyo',
                    'password' => Hash::make('password'),
                    'role_id' => $pengelolaRole->id,
                    'unit_id' => $unit1->id,
                    'position' => 'Pengelola Unit Usaha 1',
                    'phone' => '081234567805',
                    'is_active' => true,
                ]
            );
        }

        $accounts = [
            [
                'code' => 'KAS-01',
                'name' => 'Kas Tunai Utama',
                'type' => 'cash',
                'chart_of_account_id' => $coaMap['1101'] ?? null,
                'opening_balance' => 15000000,
                'minimum_balance' => 2500000,
                'is_active' => true,
            ],
            [
                'code' => 'BANK-01',
                'name' => 'Bank BPD DIY - BUMKalurahan',
                'type' => 'bank',
                'bank_name' => 'Bank BPD DIY',
                'account_number' => '001-221-004589',
                'account_holder' => 'BUMKalurahan Triharjo',
                'chart_of_account_id' => $coaMap['1102'] ?? null,
                'opening_balance' => 45000000,
                'minimum_balance' => 5000000,
                'is_active' => true,
            ],
            [
                'code' => 'KAS-U1',
                'name' => 'Kas Operasional Unit 1',
                'type' => 'cash',
                'unit_id' => $unit1?->id,
                'chart_of_account_id' => $coaMap['1101'] ?? null,
                'opening_balance' => 5000000,
                'minimum_balance' => 1000000,
                'is_active' => true,
            ],
        ];

        foreach ($accounts as $acc) {
            Account::updateOrCreate(['code' => $acc['code']], $acc);
        }

        $year = (int) now()->year;
        FiscalPeriod::updateOrCreate(
            ['year' => $year],
            [
                'name' => "Tahun Buku {$year}",
                'start_date' => "{$year}-01-01",
                'end_date' => "{$year}-12-31",
                'is_closed' => false,
                'is_active' => true,
            ]
        );

        $settings = [
            'bumk_name' => ['value' => 'BUMKalurahan Triharjo', 'group' => 'profile'],
            'bumk_address' => ['value' => 'Kalurahan Triharjo, Kapanewon Sleman, Kabupaten Sleman, DIY', 'group' => 'profile'],
            'director_name' => ['value' => 'H. Ahmad Suryanto', 'group' => 'profile'],
            'fiscal_year' => ['value' => (string) $year, 'group' => 'finance'],
            'transaction_prefix' => ['value' => 'FKJ', 'group' => 'finance'],
            'approval_required' => ['value' => '1', 'group' => 'finance'],
            'low_cash_threshold' => ['value' => '2500000', 'group' => 'finance'],
            'include_demo_data' => ['value' => '1', 'group' => 'system'],
            'initial_setup_completed' => ['value' => '1', 'group' => 'system'],
        ];

        foreach ($settings as $key => $meta) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $meta['value'], 'group' => $meta['group']]
            );
        }
    }
}
