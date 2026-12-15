@extends('layouts.app')

@section('title', 'Pengaturan Aplikasi')
@section('page_title', 'Pengaturan Aplikasi Fin Kerjawan')
@section('page_subtitle', 'Identitas BUMKalurahan, tahun buku, mekanisme persetujuan, kategori, dan cadangan data')

@section('content')
<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <!-- Pengaturan Utama -->
    <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data"
          class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs lg:col-span-2">
        @csrf
        <h2 class="text-sm font-bold text-[#172B4D]">Profil BUMKalurahan &amp; Konfigurasi Keuangan</h2>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Nama BUMKalurahan</label>
                <input type="text" name="bumk_name" value="{{ $settings['bumk_name'] ?? 'BUMKalurahan Triharjo' }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Nama Direktur</label>
                <input type="text" name="director_name" value="{{ $settings['director_name'] ?? '' }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div>
            <label class="mb-1 block text-xs font-semibold text-slate-600">Alamat Lengkap</label>
            <input type="text" name="bumk_address" value="{{ $settings['bumk_address'] ?? '' }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Tahun Buku Aktif</label>
                <input type="number" name="fiscal_year" value="{{ $settings['fiscal_year'] ?? now()->year }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Awalan Nomor Transaksi</label>
                <input type="text" name="transaction_prefix" value="{{ $settings['transaction_prefix'] ?? 'FKJ' }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Batas Peringatan Kas Rendah (Rp)</label>
                <input type="number" name="low_cash_threshold" value="{{ $settings['low_cash_threshold'] ?? 2500000 }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div class="space-y-2 rounded-xl bg-slate-50 p-4 text-xs">
            <label class="flex items-center gap-2 font-semibold text-[#172B4D]">
                <input type="hidden" name="approval_required" value="0">
                <input type="checkbox" name="approval_required" value="1" @checked(($settings['approval_required'] ?? '1') === '1') class="rounded border-slate-300 text-[#1E90FF]">
                <span>Aktifkan Persetujuan Transaksi oleh Direktur</span>
            </label>
            <label class="flex items-center gap-2 font-semibold text-[#172B4D]">
                <input type="hidden" name="include_demo_data" value="0">
                <input type="checkbox" name="include_demo_data" value="1" @checked(($settings['include_demo_data'] ?? '1') === '1') class="rounded border-slate-300 text-[#1E90FF]">
                <span>Tampilkan Data Simulasi (Demo) di Dashboard &amp; Laporan</span>
            </label>
        </div>

        <div>
            <label class="mb-1 block text-xs font-semibold text-slate-600">Logo BUMKalurahan (PNG/JPG)</label>
            <input type="file" name="logo" accept=".png,.jpg,.jpeg" class="text-xs">
        </div>

        <div class="pt-2">
            <button type="submit" class="rounded-xl bg-[#1E90FF] px-6 py-2.5 text-sm font-bold text-white hover:bg-[#1677D9]">
                Simpan Pengaturan
            </button>
        </div>
    </form>

    <!-- Backup & Reset Demo + Tambah Kategori -->
    <div class="space-y-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <h3 class="text-sm font-bold text-[#172B4D]">Cadangan &amp; Data Simulasi</h3>
            <div class="mt-4 space-y-3">
                <a href="{{ route('settings.backup') }}"
                   class="block w-full rounded-xl bg-[#172B4D] py-2.5 text-center text-xs font-bold text-white hover:bg-slate-800">
                    Unduh Backup Database
                </a>

                <form method="POST" action="{{ route('settings.clear-demo') }}"
                      onsubmit="return confirm('Hapus seluruh data simulasi? Data transaksi riil tidak akan terhapus.')">
                    @csrf
                    <button type="submit" class="w-full rounded-xl border border-rose-300 bg-rose-50 py-2.5 text-xs font-bold text-rose-700 hover:bg-rose-100">
                        Hapus Semua Data Simulasi
                    </button>
                </form>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <h3 class="text-sm font-bold text-[#172B4D]">Tambah Kategori Transaksi</h3>
            <form method="POST" action="{{ route('settings.categories.store') }}" class="mt-3 space-y-3 text-xs">
                @csrf
                <input type="text" name="name" required placeholder="Nama Kategori" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <select name="type" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="income">Pemasukan</option>
                    <option value="expense">Pengeluaran</option>
                </select>
                <select name="classification" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="revenue">Pendapatan</option>
                    <option value="cogs">HPP / Pembelian Barang</option>
                    <option value="operating_expense">Beban Operasional</option>
                    <option value="other_expense">Beban Lainnya</option>
                    <option value="asset_purchase">Pembelian Aset (Non-Beban)</option>
                </select>
                <button type="submit" class="w-full rounded-xl bg-[#1E90FF] py-2 text-xs font-bold text-white hover:bg-[#1677D9]">
                    + Tambah Kategori
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
