<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Approval;
use App\Models\Asset;
use App\Models\CapitalRecord;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (Transaction::where('is_demo', true)->exists()) {
            return;
        }

        $direktur = User::where('email', 'direktur@finkerjawan.id')->first();
        $bendahara = User::where('email', 'bendahara@finkerjawan.id')->first();
        $admin = User::where('email', 'admin@finkerjawan.id')->first();

        $kasUtama = Account::where('code', 'KAS-01')->first();
        $bankBpd = Account::where('code', 'BANK-01')->first();
        $kasUnit1 = Account::where('code', 'KAS-U1')->first();

        $units = Unit::orderBy('id')->get();
        $unit1 = $units[0] ?? null;
        $unit2 = $units[1] ?? null;
        $unit3 = $units[2] ?? null;

        $catPenjualan = Category::where('name', 'Penjualan')->where('type', 'income')->first();
        $catJasa = Category::where('name', 'Pendapatan jasa')->where('type', 'income')->first();
        $catSewa = Category::where('name', 'Pendapatan sewa')->where('type', 'income')->first();

        $catBarang = Category::where('name', 'Pembelian barang')->where('type', 'expense')->first();
        $catGaji = Category::where('name', 'Gaji dan honorarium')->where('type', 'expense')->first();
        $catOps = Category::where('name', 'Operasional')->where('type', 'expense')->first();
        $catListrik = Category::where('name', 'Listrik dan internet')->where('type', 'expense')->first();
        $catAset = Category::where('name', 'Pembelian aset')->where('type', 'expense')->first();

        $samples = [
            // 2 months ago
            [
                'num' => 'FKJ-DEMO-001',
                'type' => 'income',
                'date' => now()->subMonths(2)->startOfMonth()->addDays(4),
                'unit' => $unit1,
                'account' => $kasUnit1,
                'category' => $catPenjualan,
                'counterparty' => 'Penjualan Toko Sembako Minggu 1',
                'amount' => 14500000,
                'method' => 'tunai',
                'desc' => '[SIMULASI] Pendapatan penjualan sembako warga',
                'status' => 'approved',
                'creator' => $bendahara,
            ],
            [
                'num' => 'FKJ-DEMO-002',
                'type' => 'expense',
                'date' => now()->subMonths(2)->startOfMonth()->addDays(6),
                'unit' => $unit1,
                'account' => $bankBpd,
                'category' => $catBarang,
                'counterparty' => 'Distributor Beras Sleman',
                'amount' => 8200000,
                'method' => 'transfer',
                'desc' => '[SIMULASI] Kulakan stok beras dan minyak goreng',
                'status' => 'approved',
                'creator' => $bendahara,
            ],
            // 1 month ago
            [
                'num' => 'FKJ-DEMO-003',
                'type' => 'income',
                'date' => now()->subMonth()->startOfMonth()->addDays(5),
                'unit' => $unit2,
                'account' => $bankBpd,
                'category' => $catSewa,
                'counterparty' => 'Penyewaan Tenda & Kursi Acara Desa',
                'amount' => 11800000,
                'method' => 'transfer',
                'desc' => '[SIMULASI] Pendapatan sewa perlengkapan acara',
                'status' => 'approved',
                'creator' => $bendahara,
            ],
            [
                'num' => 'FKJ-DEMO-004',
                'type' => 'expense',
                'date' => now()->subMonth()->startOfMonth()->addDays(10),
                'unit' => $unit2,
                'account' => $kasUtama,
                'category' => $catGaji,
                'counterparty' => 'Tim Operasional Unit 2',
                'amount' => 3600000,
                'method' => 'tunai',
                'desc' => '[SIMULASI] Honorarium pengelola & teknisi unit 2',
                'status' => 'approved',
                'creator' => $bendahara,
            ],
            [
                'num' => 'FKJ-DEMO-005',
                'type' => 'income',
                'date' => now()->subMonth()->startOfMonth()->addDays(15),
                'unit' => $unit3,
                'account' => $kasUtama,
                'category' => $catJasa,
                'counterparty' => 'Retribusi Parkir & Pasar Kalurahan',
                'amount' => 6400000,
                'method' => 'tunai',
                'desc' => '[SIMULASI] Pendapatan jasa pengelolaan pasar',
                'status' => 'approved',
                'creator' => $admin,
            ],
            // Current month
            [
                'num' => 'FKJ-DEMO-006',
                'type' => 'income',
                'date' => now()->startOfMonth()->addDays(1),
                'unit' => $unit1,
                'account' => $kasUnit1,
                'category' => $catPenjualan,
                'counterparty' => 'Penjualan Toko Sembako',
                'amount' => 16200000,
                'method' => 'tunai',
                'desc' => '[SIMULASI] Penjualan kebutuhan pokok bulan berjalan',
                'status' => 'approved',
                'creator' => $bendahara,
            ],
            [
                'num' => 'FKJ-DEMO-007',
                'type' => 'expense',
                'date' => now()->startOfMonth()->addDays(2),
                'unit' => $unit1,
                'account' => $bankBpd,
                'category' => $catBarang,
                'counterparty' => 'PT Pangan Nusantara',
                'amount' => 9400000,
                'method' => 'transfer',
                'desc' => '[SIMULASI] Pembelian barang dagangan',
                'status' => 'approved',
                'creator' => $bendahara,
            ],
            [
                'num' => 'FKJ-DEMO-008',
                'type' => 'income',
                'date' => now()->startOfMonth()->addDays(3),
                'unit' => $unit2,
                'account' => $bankBpd,
                'category' => $catSewa,
                'counterparty' => 'Sewa Gedung Serbaguna',
                'amount' => 9500000,
                'method' => 'transfer',
                'desc' => '[SIMULASI] Sewa aula pertemuan warga',
                'status' => 'approved',
                'creator' => $bendahara,
            ],
            [
                'num' => 'FKJ-DEMO-009',
                'type' => 'expense',
                'date' => now()->startOfMonth()->addDays(4),
                'unit' => $unit3,
                'account' => $kasUtama,
                'category' => $catListrik,
                'counterparty' => 'PLN & Telkom IndiHome',
                'amount' => 1250000,
                'method' => 'transfer',
                'desc' => '[SIMULASI] Tagihan listrik dan internet kantor & unit',
                'status' => 'approved',
                'creator' => $admin,
            ],
            [
                'num' => 'FKJ-DEMO-010',
                'type' => 'expense',
                'date' => now()->startOfMonth()->addDays(5),
                'unit' => $unit3,
                'account' => $kasUtama,
                'category' => $catOps,
                'counterparty' => 'Biaya Kebersihan & Keamanan Pasar',
                'amount' => 7200000,
                'method' => 'tunai',
                'desc' => '[SIMULASI] Operasional rutin kawasan pasar & wisata',
                'status' => 'approved',
                'creator' => $bendahara,
            ],
            [
                'num' => 'FKJ-DEMO-011',
                'type' => 'expense',
                'date' => now()->startOfMonth()->addDays(6),
                'unit' => $unit1,
                'account' => $bankBpd,
                'category' => $catAset,
                'counterparty' => 'Toko Elektronik Jogja',
                'amount' => 4500000,
                'method' => 'transfer',
                'desc' => '[SIMULASI] Pembelian mesin kasir & timbangan digital (Aset)',
                'status' => 'approved',
                'creator' => $bendahara,
            ],
            // Pending approval sample
            [
                'num' => 'FKJ-DEMO-012',
                'type' => 'expense',
                'date' => now(),
                'unit' => $unit2,
                'account' => $kasUtama,
                'category' => $catOps,
                'counterparty' => 'Bengkel Perawatan Tenda',
                'amount' => 1850000,
                'method' => 'tunai',
                'desc' => '[SIMULASI] Pengajuan biaya perbaikan tenda (menunggu persetujuan)',
                'status' => 'pending',
                'creator' => $admin,
            ],
        ];

        foreach ($samples as $item) {
            $tx = Transaction::create([
                'transaction_number' => $item['num'],
                'type' => $item['type'],
                'transaction_date' => $item['date']->toDateString(),
                'unit_id' => $item['unit']?->id,
                'account_id' => $item['account']->id,
                'category_id' => $item['category']?->id,
                'counterparty' => $item['counterparty'],
                'amount' => $item['amount'],
                'payment_method' => $item['method'],
                'description' => $item['desc'],
                'status' => $item['status'],
                'created_by' => $item['creator']->id,
                'approved_by' => $item['status'] === 'approved' ? $direktur?->id : null,
                'approved_at' => $item['status'] === 'approved' ? now() : null,
                'is_demo' => true,
            ]);

            if ($item['status'] === 'pending') {
                Approval::create([
                    'transaction_id' => $tx->id,
                    'status' => 'pending',
                ]);
            }
        }

        // Demo transfer antar rekening
        Transaction::create([
            'transaction_number' => 'FKJ-DEMO-TRF-001',
            'type' => 'transfer',
            'transaction_date' => now()->startOfMonth()->addDays(4)->toDateString(),
            'account_id' => $kasUnit1->id,
            'destination_account_id' => $bankBpd->id,
            'counterparty' => 'Setoran Kas Unit 1 ke Bank BPD DIY',
            'amount' => 5000000,
            'payment_method' => 'transfer',
            'description' => '[SIMULASI] Setoran tunai hasil penjualan ke rekening bank utama',
            'status' => 'approved',
            'created_by' => $bendahara->id,
            'approved_by' => $direktur?->id,
            'approved_at' => now(),
            'is_demo' => true,
        ]);

        // Demo Asset
        Asset::updateOrCreate(
            ['code' => 'AST-DEMO-001'],
            [
                'name' => 'Mesin Kasir & Timbangan Digital',
                'category' => 'Peralatan Usaha',
                'purchase_date' => now()->startOfMonth()->addDays(6)->toDateString(),
                'acquisition_cost' => 4500000,
                'useful_life_years' => 5,
                'salvage_value' => 500000,
                'depreciation_method' => 'straight_line',
                'location' => 'Kios Unit Usaha 1',
                'unit_id' => $unit1?->id,
                'condition' => 'baik',
                'ownership_status' => 'milik_bumk',
                'is_demo' => true,
            ]
        );

        // Demo Capital Record
        CapitalRecord::create([
            'record_date' => now()->startOfYear()->toDateString(),
            'type' => 'initial',
            'source' => 'Penyertaan Modal Pemerintah Kalurahan Triharjo',
            'amount' => 65000000,
            'account_id' => $bankBpd->id,
            'notes' => '[SIMULASI] Modal awal operasional BUMKalurahan Triharjo',
            'created_by' => $direktur->id,
            'is_demo' => true,
        ]);
    }
}
