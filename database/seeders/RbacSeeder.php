<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['slug' => 'dashboard.view', 'name' => 'Lihat Dashboard', 'group' => 'Dashboard'],
            ['slug' => 'transactions.view', 'name' => 'Lihat Transaksi', 'group' => 'Transaksi'],
            ['slug' => 'transactions.create', 'name' => 'Tambah Transaksi', 'group' => 'Transaksi'],
            ['slug' => 'transactions.edit', 'name' => 'Ubah Transaksi', 'group' => 'Transaksi'],
            ['slug' => 'transactions.cancel', 'name' => 'Batalkan Transaksi', 'group' => 'Transaksi'],
            ['slug' => 'transactions.approve', 'name' => 'Setujui / Tolak Transaksi', 'group' => 'Transaksi'],
            ['slug' => 'units.view', 'name' => 'Lihat Unit Usaha', 'group' => 'Unit Usaha'],
            ['slug' => 'units.manage', 'name' => 'Kelola Unit Usaha', 'group' => 'Unit Usaha'],
            ['slug' => 'accounts.view', 'name' => 'Lihat Kas & Bank', 'group' => 'Kas & Bank'],
            ['slug' => 'accounts.manage', 'name' => 'Kelola Kas, Bank & Transfer', 'group' => 'Kas & Bank'],
            ['slug' => 'accounts.reconcile', 'name' => 'Rekonsiliasi Saldo', 'group' => 'Kas & Bank'],
            ['slug' => 'reports.view', 'name' => 'Lihat Laporan Keuangan', 'group' => 'Laporan'],
            ['slug' => 'reports.export', 'name' => 'Export PDF & Excel', 'group' => 'Laporan'],
            ['slug' => 'assets.view', 'name' => 'Lihat Aset & Modal', 'group' => 'Aset & Modal'],
            ['slug' => 'assets.manage', 'name' => 'Kelola Aset & Modal', 'group' => 'Aset & Modal'],
            ['slug' => 'users.manage', 'name' => 'Kelola Pengguna & Hak Akses', 'group' => 'Administrasi'],
            ['slug' => 'settings.manage', 'name' => 'Kelola Pengaturan Aplikasi', 'group' => 'Administrasi'],
            ['slug' => 'audit.view', 'name' => 'Lihat Audit Log', 'group' => 'Administrasi'],
        ];

        foreach ($permissions as $perm) {
            Permission::updateOrCreate(['slug' => $perm['slug']], $perm);
        }

        $allPermissionIds = Permission::pluck('id', 'slug');

        $roles = [
            'direktur' => [
                'name' => 'Direktur',
                'description' => 'Akses penuh seluruh fitur, persetujuan transaksi, pengguna, dan konfigurasi.',
                'permissions' => $allPermissionIds->keys()->all(),
            ],
            'bendahara' => [
                'name' => 'Bendahara',
                'description' => 'Mengelola pemasukan, pengeluaran, kas & bank, aset, dan laporan keuangan.',
                'permissions' => [
                    'dashboard.view', 'transactions.view', 'transactions.create', 'transactions.edit',
                    'transactions.cancel', 'units.view', 'accounts.view', 'accounts.manage',
                    'accounts.reconcile', 'reports.view', 'reports.export', 'assets.view', 'assets.manage',
                ],
            ],
            'admin_keuangan' => [
                'name' => 'Admin Keuangan',
                'description' => 'Mencatat transaksi dan mengunggah bukti pembayaran.',
                'permissions' => [
                    'dashboard.view', 'transactions.view', 'transactions.create', 'transactions.edit',
                    'units.view', 'accounts.view', 'reports.view', 'assets.view',
                ],
            ],
            'pengelola_unit' => [
                'name' => 'Pengelola Unit Usaha',
                'description' => 'Mengelola transaksi dan melihat laporan unit usaha yang menjadi tanggung jawabnya.',
                'permissions' => [
                    'dashboard.view', 'transactions.view', 'transactions.create',
                    'units.view', 'accounts.view', 'reports.view', 'reports.export',
                ],
            ],
            'pengawas' => [
                'name' => 'Pengawas',
                'description' => 'Akses baca dashboard, laporan keuangan, dan audit log.',
                'permissions' => [
                    'dashboard.view', 'transactions.view', 'units.view', 'accounts.view',
                    'reports.view', 'reports.export', 'assets.view', 'audit.view',
                ],
            ],
        ];

        foreach ($roles as $slug => $data) {
            $role = Role::updateOrCreate(
                ['slug' => $slug],
                ['name' => $data['name'], 'description' => $data['description']]
            );

            $permIds = collect($data['permissions'])
                ->map(fn ($p) => $allPermissionIds[$p] ?? null)
                ->filter()
                ->all();

            $role->permissions()->sync($permIds);
        }

        $direkturRole = Role::where('slug', 'direktur')->first();
        $bendaharaRole = Role::where('slug', 'bendahara')->first();
        $adminRole = Role::where('slug', 'admin_keuangan')->first();
        $pengawasRole = Role::where('slug', 'pengawas')->first();

        User::updateOrCreate(
            ['email' => 'direktur@finkerjawan.id'],
            [
                'name' => 'H. Ahmad Suryanto',
                'password' => Hash::make('password'),
                'role_id' => $direkturRole->id,
                'position' => 'Direktur BUMKalurahan Triharjo',
                'phone' => '081234567801',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'bendahara@finkerjawan.id'],
            [
                'name' => 'Siti Rahmawati',
                'password' => Hash::make('password'),
                'role_id' => $bendaharaRole->id,
                'position' => 'Bendahara BUMKalurahan',
                'phone' => '081234567802',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin@finkerjawan.id'],
            [
                'name' => 'Budi Santoso',
                'password' => Hash::make('password'),
                'role_id' => $adminRole->id,
                'position' => 'Admin Keuangan',
                'phone' => '081234567803',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'pengawas@finkerjawan.id'],
            [
                'name' => 'Drs. Bambang Wijaya',
                'password' => Hash::make('password'),
                'role_id' => $pengawasRole->id,
                'position' => 'Pengawas BUMKalurahan',
                'phone' => '081234567804',
                'is_active' => true,
            ]
        );
    }
}
