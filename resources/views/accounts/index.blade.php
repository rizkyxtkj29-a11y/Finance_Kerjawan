@extends('layouts.app')

@section('title', 'Kas & Rekening Bank')
@section('page_title', 'Manajemen Kas & Rekening Bank')
@section('page_subtitle', 'Saldo dihitung otomatis dari Saldo Awal + Uang Masuk - Uang Keluar yang disetujui')

@section('content')
@php
    use App\Support\FinanceFormat;
    $user = auth()->user();
@endphp

<!-- Total Consolidated Balance -->
<div class="mb-6 rounded-2xl bg-[#172B4D] p-6 text-white shadow-sm">
    <div class="text-xs font-semibold uppercase tracking-wider text-slate-300">Total Saldo Kas Tunai &amp; Rekening Bank</div>
    <div class="mt-2 text-3xl font-bold tabular-nums">{{ FinanceFormat::idr($totalBalance) }}</div>
    <p class="mt-1 text-xs text-slate-300">Transfer antar rekening internal tidak mengubah total saldo konsolidasi maupun pendapatan/pengeluaran BUMKalurahan.</p>
</div>

<!-- Accounts Cards -->
<div class="mb-8 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
    @foreach($accounts as $acc)
        @php $bal = $acc->current_balance; $isLow = $bal < (float) $acc->minimum_balance; @endphp
        <div class="rounded-2xl border {{ $isLow ? 'border-rose-300 bg-rose-50/30' : 'border-slate-200 bg-white' }} p-5 shadow-xs">
            <div class="flex items-start justify-between">
                <div>
                    <span class="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-bold uppercase text-slate-600">
                        {{ $acc->type === 'cash' ? 'Kas Tunai' : 'Rekening Bank' }}
                    </span>
                    <h3 class="mt-1.5 text-base font-bold text-[#172B4D]">{{ $acc->name }}</h3>
                    @if($acc->bank_name || $acc->account_number)
                        <p class="text-xs text-slate-500">{{ $acc->bank_name }} {{ $acc->account_number }}</p>
                    @endif
                </div>
                <span class="text-[11px] font-mono text-slate-400">{{ $acc->code }}</span>
            </div>

            <div class="mt-4">
                <div class="text-xs text-slate-500">Saldo Saat Ini</div>
                <div class="text-2xl font-bold tabular-nums {{ $isLow ? 'text-rose-600' : 'text-[#1E90FF]' }}">
                    {{ FinanceFormat::idr($bal) }}
                </div>
                <div class="mt-1 text-[11px] text-slate-500">
                    Saldo Awal: {{ FinanceFormat::idr($acc->opening_balance) }} &bull; Min: {{ FinanceFormat::idr($acc->minimum_balance) }}
                </div>
            </div>

            @if($user->hasPermission('accounts.reconcile'))
                <details class="mt-4 border-t border-slate-100 pt-3 text-xs">
                    <summary class="cursor-pointer font-semibold text-[#1E90FF]">Rekonsiliasi / Sesuaikan Saldo Awal</summary>
                    <form method="POST" action="{{ route('accounts.reconcile', $acc) }}" class="mt-3 space-y-2">
                        @csrf
                        <div class="font-semibold text-[#172B4D]">Rekonsiliasi Saldo Fisik / Rekening Koran</div>
                        <input type="date" name="reconciled_date" value="{{ now()->toDateString() }}" required class="w-full rounded border border-slate-300 px-2.5 py-1.5">
                        <input type="number" name="physical_balance" step="1" value="{{ (int) $bal }}" required placeholder="Saldo fisik / bank (Rp)" class="w-full rounded border border-slate-300 px-2.5 py-1.5">
                        <input type="text" name="notes" placeholder="Catatan rekonsiliasi" class="w-full rounded border border-slate-300 px-2.5 py-1.5">
                        <button type="submit" class="w-full rounded bg-[#172B4D] py-1.5 font-bold text-white">Simpan Rekonsiliasi</button>
                    </form>

                    @if($user->hasPermission('accounts.manage'))
                        <form method="POST" action="{{ route('accounts.opening-balance', $acc) }}" class="mt-4 space-y-2 border-t border-slate-100 pt-3">
                            @csrf
                            <div class="font-semibold text-amber-800">Koreksi Saldo Awal (Tercatat Audit)</div>
                            <input type="number" name="opening_balance" value="{{ (int) $acc->opening_balance }}" required class="w-full rounded border border-slate-300 px-2.5 py-1.5">
                            <input type="number" name="minimum_balance" value="{{ (int) $acc->minimum_balance }}" required class="w-full rounded border border-slate-300 px-2.5 py-1.5">
                            <input type="text" name="reason" required minlength="5" placeholder="Alasan perubahan saldo awal" class="w-full rounded border border-slate-300 px-2.5 py-1.5">
                            <button type="submit" class="w-full rounded bg-amber-600 py-1.5 font-bold text-white">Perbarui Saldo Awal</button>
                        </form>
                    @endif
                </details>
            @endif
        </div>
    @endforeach
</div>

@if($user->hasPermission('accounts.manage'))
<div class="mb-8 grid grid-cols-1 gap-6 lg:grid-cols-2">
    <!-- Transfer Antar Rekening -->
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <h2 class="text-sm font-bold text-[#172B4D]">Transfer Antar Rekening / Kas ke Bank</h2>
        <p class="mt-0.5 text-xs text-slate-500">Memindahkan dana antar akun kas/bank tanpa memengaruhi laporan laba rugi.</p>

        <form method="POST" action="{{ route('accounts.transfer') }}" class="mt-4 space-y-3 text-xs">
            @csrf
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block font-semibold text-slate-600">Tanggal Transfer</label>
                    <input type="date" name="transaction_date" value="{{ now()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div x-data="rupiahInput('')">
                    <label class="mb-1 block font-semibold text-slate-600">Nominal Transfer (Rp)</label>
                    <input type="text" x-model="display" @input="onInput" required placeholder="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-bold tabular-nums">
                    <input type="hidden" name="amount" x-model="raw">
                </div>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block font-semibold text-slate-600">Dari Akun (Asal)</label>
                    <select name="account_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-slate-600">Ke Akun (Tujuan)</label>
                    <select name="destination_account_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="mb-1 block font-semibold text-slate-600">Keterangan</label>
                <input type="text" name="description" placeholder="Contoh: Setoran tunai ke Bank BPD DIY" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="w-full rounded-xl bg-[#1E90FF] py-2.5 text-sm font-bold text-white hover:bg-[#1677D9]">
                Proses Transfer Dana
            </button>
        </form>
    </div>

    <!-- Tambah Akun Kas / Bank Baru -->
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <h2 class="text-sm font-bold text-[#172B4D]">Tambah Akun Kas / Rekening Bank Baru</h2>
        <form method="POST" action="{{ route('accounts.store') }}" class="mt-4 space-y-3 text-xs">
            @csrf
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block font-semibold text-slate-600">Kode Akun *</label>
                    <input type="text" name="code" required placeholder="BANK-02 / KAS-02" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-slate-600">Jenis *</label>
                    <select name="type" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="cash">Kas Tunai</option>
                        <option value="bank">Rekening Bank</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="mb-1 block font-semibold text-slate-600">Nama Akun *</label>
                <input type="text" name="name" required placeholder="Contoh: Bank BRI - Unit Wisata" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block font-semibold text-slate-600">Nama Bank (Jika Bank)</label>
                    <input type="text" name="bank_name" placeholder="BRI / BPD DIY / Mandiri" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-slate-600">Nomor Rekening</label>
                    <input type="text" name="account_number" placeholder="000-000-000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div x-data="rupiahInput('0')">
                    <label class="mb-1 block font-semibold text-slate-600">Saldo Awal (Rp)</label>
                    <input type="text" x-model="display" @input="onInput" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm tabular-nums">
                    <input type="hidden" name="opening_balance" x-model="raw">
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-slate-600">Unit Usaha Terkait</label>
                    <select name="unit_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Umum BUMKalurahan</option>
                        @foreach($units as $u)
                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <button type="submit" class="w-full rounded-xl bg-[#172B4D] py-2.5 text-sm font-bold text-white hover:bg-slate-800">
                + Simpan Akun Baru
            </button>
        </form>
    </div>
</div>
@endif

<!-- Riwayat Mutasi -->
<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
    <div class="border-b border-slate-200 px-5 py-3.5">
        <h3 class="text-sm font-bold text-[#172B4D]">Riwayat Mutasi Kas &amp; Bank Terbaru</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                <tr>
                    <th class="px-4 py-2.5">Tanggal</th>
                    <th class="px-4 py-2.5">Akun</th>
                    <th class="px-4 py-2.5">Jenis</th>
                    <th class="px-4 py-2.5">Keterangan</th>
                    <th class="px-4 py-2.5 text-right">Nominal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($recentMutations as $m)
                    <tr>
                        <td class="px-4 py-2.5">{{ FinanceFormat::date($m->transaction_date) }}</td>
                        <td class="px-4 py-2.5 font-medium">
                            {{ $m->account?->name }}
                            @if($m->destinationAccount) &rarr; {{ $m->destinationAccount->name }} @endif
                        </td>
                        <td class="px-4 py-2.5 uppercase">{{ $m->type }}</td>
                        <td class="px-4 py-2.5">{{ $m->counterparty ?: $m->description }}</td>
                        <td class="px-4 py-2.5 text-right font-bold tabular-nums {{ $m->type === 'income' ? 'text-emerald-600' : ($m->type === 'expense' ? 'text-rose-600' : 'text-[#172B4D]') }}">
                            {{ FinanceFormat::idr($m->amount) }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
