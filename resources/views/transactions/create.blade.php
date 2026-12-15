@extends('layouts.app')

@section('title', $type === 'income' ? 'Tambah Pemasukan' : 'Tambah Pengeluaran')
@section('page_title', $type === 'income' ? 'Catat Uang Masuk (Pemasukan)' : 'Catat Uang Keluar (Pengeluaran)')
@section('page_subtitle', 'Isi formulir sederhana di bawah ini. Angka Rupiah diformat otomatis.')

@section('content')
<div class="mx-auto max-w-3xl">
    <!-- Switcher Pemasukan / Pengeluaran -->
    <div class="mb-5 grid grid-cols-2 gap-3">
        <a href="{{ route('transactions.create', ['type' => 'income']) }}"
           class="flex items-center justify-center rounded-xl border-2 px-4 py-3 text-sm font-bold transition {{ $type === 'income' ? 'border-emerald-600 bg-emerald-50 text-emerald-700' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
            + Uang Masuk (Pemasukan)
        </a>
        <a href="{{ route('transactions.create', ['type' => 'expense']) }}"
           class="flex items-center justify-center rounded-xl border-2 px-4 py-3 text-sm font-bold transition {{ $type === 'expense' ? 'border-rose-600 bg-rose-50 text-rose-700' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
            - Uang Keluar (Pengeluaran)
        </a>
    </div>

    <form method="POST" action="{{ route('transactions.store') }}" enctype="multipart/form-data"
          onsubmit="return confirm('Pastikan nominal dan akun sudah benar. Simpan transaksi ini?')"
          class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        @csrf
        <input type="hidden" name="type" value="{{ $type }}">
        <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Nomor Transaksi (Otomatis)</label>
                <input type="text" value="{{ $previewNumber }}" readonly
                       class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-mono text-slate-600">
            </div>
            <div>
                <label for="transaction_date" class="mb-1 block text-xs font-semibold text-slate-600">Tanggal Transaksi *</label>
                <input id="transaction_date" type="date" name="transaction_date" value="{{ old('transaction_date', now()->toDateString()) }}" required
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#1E90FF] focus:outline-none">
            </div>
        </div>

        <div x-data="rupiahInput('{{ old('amount', '') }}')">
            <label for="amount_display" class="mb-1 block text-xs font-semibold text-slate-600">
                Nominal (Rupiah) *
            </label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-base font-bold text-slate-500">Rp</span>
                <input id="amount_display" type="text" inputmode="numeric" x-model="display" @input="onInput" required
                       placeholder="0"
                       class="w-full rounded-xl border border-slate-300 py-3 pl-12 pr-4 text-xl font-bold text-[#172B4D] tabular-nums focus:border-[#1E90FF] focus:outline-none focus:ring-2 focus:ring-[#1E90FF]/20">
                <input type="hidden" name="amount" x-model="raw">
            </div>
            <p class="mt-1 text-[11px] text-slate-500">Ketik angka saja, contoh: 1500000 akan otomatis tampil 1.500.000.</p>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="counterparty" class="mb-1 block text-xs font-semibold text-slate-600">
                    {{ $type === 'income' ? 'Sumber Pemasukan *' : 'Penerima Pembayaran *' }}
                </label>
                <input id="counterparty" type="text" name="counterparty" value="{{ old('counterparty') }}" required
                       placeholder="{{ $type === 'income' ? 'Contoh: Penjualan Toko / Sewa Gedung' : 'Contoh: PLN / Toko Bahan / Honor Tim' }}"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#1E90FF] focus:outline-none">
            </div>

            <div>
                <label for="category_id" class="mb-1 block text-xs font-semibold text-slate-600">Kategori *</label>
                <select id="category_id" name="category_id" required
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#1E90FF] focus:outline-none">
                    <option value="">-- Pilih Kategori --</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(old('category_id') == $cat->id)>
                            {{ $cat->name }}
                            @if($cat->classification === 'asset_purchase') (Dicatat sebagai Aset, bukan Beban) @endif
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label for="unit_id" class="mb-1 block text-xs font-semibold text-slate-600">Unit Usaha</label>
                <select id="unit_id" name="unit_id"
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#1E90FF] focus:outline-none">
                    @if(!auth()->user()->isPengelolaUnit())
                        <option value="">Umum (BUMKalurahan)</option>
                    @endif
                    @foreach($units as $unit)
                        <option value="{{ $unit->id }}" @selected(old('unit_id', auth()->user()->unit_id) == $unit->id)>{{ $unit->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="account_id" class="mb-1 block text-xs font-semibold text-slate-600">
                    {{ $type === 'income' ? 'Masuk ke Akun Kas/Bank *' : 'Dibayar dari Akun Kas/Bank *' }}
                </label>
                <select id="account_id" name="account_id" required
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#1E90FF] focus:outline-none">
                    @foreach($accounts as $acc)
                        <option value="{{ $acc->id }}" @selected(old('account_id') == $acc->id)>
                            {{ $acc->name }} (Saldo: Rp {{ number_format($acc->current_balance, 0, ',', '.') }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="payment_method" class="mb-1 block text-xs font-semibold text-slate-600">Metode Pembayaran *</label>
                <select id="payment_method" name="payment_method" required
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#1E90FF] focus:outline-none">
                    <option value="tunai" @selected(old('payment_method') === 'tunai')>Tunai</option>
                    <option value="transfer" @selected(old('payment_method') === 'transfer')>Transfer Bank</option>
                    <option value="qris" @selected(old('payment_method') === 'qris')>QRIS</option>
                    <option value="cek" @selected(old('payment_method') === 'cek')>Cek / Giro</option>
                    <option value="lainnya" @selected(old('payment_method') === 'lainnya')>Lainnya</option>
                </select>
            </div>
        </div>

        <div>
            <label for="description" class="mb-1 block text-xs font-semibold text-slate-600">Keterangan Tambahan</label>
            <textarea id="description" name="description" rows="2"
                      placeholder="Catatan singkat agar mudah dipahami saat pemeriksaan laporan..."
                      class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-[#1E90FF] focus:outline-none">{{ old('description') }}</textarea>
        </div>

        <div>
            <label for="attachments" class="mb-1 block text-xs font-semibold text-slate-600">Upload Bukti Transaksi (Foto Nota / PDF, maks. 5 MB)</label>
            <input id="attachments" type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.pdf"
                   class="w-full rounded-lg border border-dashed border-slate-300 bg-slate-50 px-3.5 py-3 text-xs text-slate-600">
        </div>

        <div class="flex items-center justify-between border-t border-slate-100 pt-4">
            <a href="{{ route('transactions.index') }}" class="text-sm font-semibold text-slate-500 hover:text-slate-700">Batal</a>
            <button type="submit"
                    class="rounded-xl px-6 py-3 text-sm font-bold text-white shadow-sm transition {{ $type === 'income' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-rose-600 hover:bg-rose-700' }}">
                Simpan {{ $type === 'income' ? 'Pemasukan' : 'Pengeluaran' }}
            </button>
        </div>
    </form>
</div>
@endsection
