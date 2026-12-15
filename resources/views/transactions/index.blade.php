@extends('layouts.app')

@section('title', 'Daftar Transaksi')
@section('page_title', 'Transaksi Keuangan')
@section('page_subtitle', 'Catat dan pantau seluruh uang masuk, uang keluar, serta perpindahan kas')

@section('content')
@php
    use App\Support\FinanceFormat;
    $user = auth()->user();
@endphp

<!-- Action Bar -->
<div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    @if($user->hasPermission('transactions.create'))
        <div class="flex flex-wrap gap-2.5">
            <a href="{{ route('transactions.create', ['type' => 'income']) }}"
               class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-emerald-700">
                + Tambah Pemasukan
            </a>
            <a href="{{ route('transactions.create', ['type' => 'expense']) }}"
               class="rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-rose-700">
                - Tambah Pengeluaran
            </a>
        </div>
    @endif

    @if($user->hasPermission('reports.export'))
        <div class="flex gap-2">
            <a href="{{ route('transactions.export.excel', request()->query()) }}"
               class="rounded-lg border border-emerald-600 bg-white px-3.5 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">
                Export Excel
            </a>
            <a href="{{ route('transactions.export.pdf', request()->query()) }}"
               class="rounded-lg border border-rose-600 bg-white px-3.5 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50">
                Export PDF
            </a>
        </div>
    @endif
</div>

<!-- Filter Bar -->
<form method="GET" action="{{ route('transactions.index') }}" class="mb-5 grid grid-cols-1 gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-7">
    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nomor / keterangan..."
           class="rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-[#1E90FF] focus:outline-none lg:col-span-2">

    <select name="type" class="rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-[#1E90FF] focus:outline-none">
        <option value="">Semua Jenis</option>
        <option value="income" @selected(request('type') === 'income')>Uang Masuk (Pemasukan)</option>
        <option value="expense" @selected(request('type') === 'expense')>Uang Keluar (Pengeluaran)</option>
        <option value="transfer" @selected(request('type') === 'transfer')>Transfer Antar Akun</option>
    </select>

    <select name="unit_id" class="rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-[#1E90FF] focus:outline-none">
        <option value="">Semua Unit Usaha</option>
        @foreach($units as $u)
            <option value="{{ $u->id }}" @selected(request('unit_id') == $u->id)>{{ $u->name }}</option>
        @endforeach
    </select>

    <select name="category_id" class="rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-[#1E90FF] focus:outline-none">
        <option value="">Semua Kategori</option>
        @foreach($categories as $c)
            <option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option>
        @endforeach
    </select>

    <input type="date" name="start_date" value="{{ request('start_date') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">

    <div class="flex gap-2">
        <input type="date" name="end_date" value="{{ request('end_date') }}" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-xs">
        <button type="submit" class="rounded-lg bg-[#172B4D] px-3 py-2 text-xs font-semibold text-white hover:bg-slate-800">
            Filter
        </button>
    </div>
</form>

<!-- Table -->
<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                <tr>
                    <th class="px-4 py-3">No. Transaksi &amp; Tanggal</th>
                    <th class="px-4 py-3">Sumber / Penerima</th>
                    <th class="px-4 py-3">Kategori &amp; Unit</th>
                    <th class="px-4 py-3">Akun Kas/Bank</th>
                    <th class="px-4 py-3 text-right">Nominal</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($transactions as $tx)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3">
                            <div class="font-semibold text-[#172B4D]">{{ $tx->transaction_number }}</div>
                            <div class="text-[11px] text-slate-500">{{ FinanceFormat::date($tx->transaction_date) }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-[#172B4D]">{{ $tx->counterparty ?: '-' }}</div>
                            @if($tx->description)
                                <div class="max-w-xs truncate text-[11px] text-slate-500">{{ $tx->description }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-700">{{ $tx->category?->name ?? ($tx->type === 'transfer' ? 'Transfer Internal' : '-') }}</div>
                            <div class="text-[11px] text-slate-400">{{ $tx->unit?->name ?? 'Umum BUMK' }}</div>
                        </td>
                        <td class="px-4 py-3 text-slate-600">
                            {{ $tx->account?->name }}
                            @if($tx->destinationAccount)
                                &rarr; {{ $tx->destinationAccount->name }}
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right font-bold tabular-nums {{ $tx->type === 'income' ? 'text-emerald-600' : ($tx->type === 'expense' ? 'text-rose-600' : 'text-slate-700') }}">
                            {{ $tx->type === 'income' ? '+' : ($tx->type === 'expense' ? '-' : '') }}{{ FinanceFormat::idr($tx->amount) }}
                        </td>
                        <td class="px-4 py-3">
                            @php
                                $badge = match($tx->status) {
                                    'approved' => 'bg-emerald-100 text-emerald-700',
                                    'pending' => 'bg-amber-100 text-amber-800',
                                    'rejected' => 'bg-rose-100 text-rose-700',
                                    'cancelled' => 'bg-slate-200 text-slate-600',
                                    default => 'bg-slate-100 text-slate-700',
                                };
                                $label = match($tx->status) {
                                    'approved' => 'Disetujui',
                                    'pending' => 'Menunggu',
                                    'rejected' => 'Ditolak',
                                    'cancelled' => 'Dibatalkan',
                                    default => $tx->status,
                                };
                            @endphp
                            <span class="rounded-full px-2.5 py-0.5 text-[10px] font-semibold {{ $badge }}">{{ $label }}</span>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <a href="{{ route('transactions.show', $tx) }}" class="font-semibold text-[#1E90FF] hover:underline">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-slate-400">Tidak ada transaksi yang sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="border-t border-slate-200 px-4 py-3">
        {{ $transactions->links() }}
    </div>
</div>
@endsection
