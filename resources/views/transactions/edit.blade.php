@extends('layouts.app')

@section('title', 'Edit Transaksi')
@section('page_title', 'Edit Transaksi ' . $transaction->transaction_number)

@section('content')
<div class="mx-auto max-w-2xl">
    <form method="POST" action="{{ route('transactions.update', $transaction) }}" enctype="multipart/form-data"
          class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Tanggal Transaksi</label>
                <input type="date" name="transaction_date" value="{{ old('transaction_date', $transaction->transaction_date->toDateString()) }}" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div x-data="rupiahInput('{{ old('amount', $transaction->amount) }}')">
                <label class="mb-1 block text-xs font-semibold text-slate-600">Nominal (Rp)</label>
                <input type="text" x-model="display" @input="onInput" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-bold tabular-nums">
                <input type="hidden" name="amount" x-model="raw">
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Sumber / Penerima</label>
                <input type="text" name="counterparty" value="{{ old('counterparty', $transaction->counterparty) }}" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Kategori</label>
                <select name="category_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(old('category_id', $transaction->category_id) == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Unit Usaha</label>
                <select name="unit_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Umum</option>
                    @foreach($units as $u)
                        <option value="{{ $u->id }}" @selected(old('unit_id', $transaction->unit_id) == $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Akun Kas / Bank</label>
                <select name="account_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($accounts as $acc)
                        <option value="{{ $acc->id }}" @selected(old('account_id', $transaction->account_id) == $acc->id)>{{ $acc->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Metode Pembayaran</label>
                <select name="payment_method" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach(['tunai', 'transfer', 'qris', 'cek', 'lainnya'] as $m)
                        <option value="{{ $m }}" @selected(old('payment_method', $transaction->payment_method) === $m)>{{ strtoupper($m) }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label class="mb-1 block text-xs font-semibold text-slate-600">Keterangan</label>
            <textarea name="description" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('description', $transaction->description) }}</textarea>
        </div>

        <div>
            <label class="mb-1 block text-xs font-semibold text-slate-600">Alasan Perubahan (Untuk Audit Log)</label>
            <input type="text" name="edit_reason" placeholder="Contoh: Koreksi nominal sesuai nota"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div>
            <label class="mb-1 block text-xs font-semibold text-slate-600">Tambah Bukti Transaksi Baru (Opsional)</label>
            <input type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.pdf" class="w-full text-xs">
        </div>

        <div class="flex justify-between pt-3">
            <a href="{{ route('transactions.show', $transaction) }}" class="text-sm font-semibold text-slate-500">Batal</a>
            <button type="submit" class="rounded-xl bg-[#1E90FF] px-5 py-2.5 text-sm font-bold text-white hover:bg-[#1677D9]">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>
@endsection
