@extends('layouts.app')

@section('title', 'Laporan Keuangan')
@section('page_title', 'Laporan Keuangan BUMKalurahan')
@section('page_subtitle', 'Siap cetak, unduh PDF, dan ekspor Excel untuk rapat pengurus (' . $period['label'] . ')')

@section('content')
@php
    use App\Support\FinanceFormat;
    $user = auth()->user();
@endphp

<!-- Filter & Export Bar -->
<div class="no-print mb-6 flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-4 lg:flex-row lg:items-center lg:justify-between">
    <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap items-center gap-2 text-xs">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <select name="period" class="rounded-lg border border-slate-300 px-3 py-2">
            <option value="today" @selected($period['preset'] === 'today')>Hari Ini</option>
            <option value="week" @selected($period['preset'] === 'week')>Minggu Ini</option>
            <option value="month" @selected($period['preset'] === 'month')>Bulan Ini</option>
            <option value="year" @selected($period['preset'] === 'year')>Tahun Ini</option>
            <option value="custom" @selected($period['preset'] === 'custom')>Rentang Khusus</option>
        </select>
        <input type="date" name="start_date" value="{{ request('start_date', $period['start']->toDateString()) }}" class="rounded-lg border border-slate-300 px-2.5 py-2">
        <input type="date" name="end_date" value="{{ request('end_date', $period['end']->toDateString()) }}" class="rounded-lg border border-slate-300 px-2.5 py-2">

        <select name="unit_id" class="rounded-lg border border-slate-300 px-3 py-2">
            @if(!$user->isPengelolaUnit())
                <option value="">Konsolidasi Seluruh Unit</option>
            @endif
            @foreach($units as $u)
                <option value="{{ $u->id }}" @selected($unitId == $u->id)>{{ $u->name }}</option>
            @endforeach
        </select>

        <button type="submit" class="rounded-lg bg-[#172B4D] px-4 py-2 font-semibold text-white hover:bg-slate-800">
            Tampilkan
        </button>
    </form>

    <div class="flex flex-wrap gap-2">
        <button onclick="window.print()" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
            Cetak
        </button>
        @if($user->hasPermission('reports.export'))
            <a href="{{ route('reports.export.pdf', request()->query()) }}"
               class="rounded-lg border border-rose-600 bg-white px-3.5 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50">
                Unduh PDF
            </a>
            <a href="{{ route('reports.export.excel', request()->query()) }}"
               class="rounded-lg border border-emerald-600 bg-white px-3.5 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">
                Ekspor Excel
            </a>
        @endif
    </div>
</div>

<!-- Tabs -->
<div class="no-print mb-6 flex flex-wrap gap-2 border-b border-slate-200 pb-3 text-xs font-semibold">
    @foreach([
        'profit_loss' => 'Laba Rugi',
        'cash_flow' => 'Arus Kas',
        'transactions' => 'Laporan Transaksi',
        'units' => 'Per Unit Usaha',
        'annual' => 'Laporan Tahunan',
    ] as $key => $label)
        <a href="{{ route('reports.index', array_merge(request()->query(), ['tab' => $key])) }}"
           class="rounded-lg px-4 py-2 transition {{ $tab === $key ? 'bg-[#1E90FF] text-white' : 'bg-white text-slate-600 hover:bg-slate-100' }}">
            {{ $label }}
        </a>
    @endforeach
</div>

<!-- TAB: LABA RUGI -->
@if($tab === 'profit_loss')
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <div class="mb-5 border-b border-slate-200 pb-4">
            <h2 class="text-lg font-bold text-[#172B4D]">Laporan Laba Rugi</h2>
            <p class="text-xs text-slate-500">Periode: {{ FinanceFormat::date($period['start']) }} s/d {{ FinanceFormat::date($period['end']) }}</p>
        </div>

        <div class="space-y-3 text-sm">
            <div class="font-bold text-[#172B4D]">A. Pendapatan Usaha</div>
            @forelse($statement['revenue_by_category'] as $cat => $val)
                <div class="flex justify-between pl-4 text-slate-600">
                    <span>{{ $cat }}</span>
                    <span class="tabular-nums">{{ FinanceFormat::idr($val) }}</span>
                </div>
            @empty
                <div class="pl-4 text-xs text-slate-400">Tidak ada pendapatan pada periode ini.</div>
            @endforelse
            <div class="flex justify-between border-t border-slate-100 pt-2 font-bold text-emerald-700">
                <span>Total Pendapatan</span>
                <span class="tabular-nums">{{ FinanceFormat::idr($statement['revenue']) }}</span>
            </div>

            <div class="pt-3 flex justify-between text-slate-700">
                <span>Harga Pokok Penjualan (HPP / Pembelian Barang)</span>
                <span class="tabular-nums text-rose-600">({{ FinanceFormat::idr($statement['cogs']) }})</span>
            </div>

            <div class="flex justify-between rounded-lg bg-slate-50 px-3 py-2 font-bold text-[#172B4D]">
                <span>Laba Kotor (Pendapatan - HPP)</span>
                <span class="tabular-nums">{{ FinanceFormat::idr($statement['gross_profit']) }}</span>
            </div>

            <div class="pt-3 font-bold text-[#172B4D]">B. Beban Operasional &amp; Lainnya</div>
            @forelse($statement['expense_by_category'] as $cat => $val)
                <div class="flex justify-between pl-4 text-slate-600">
                    <span>{{ $cat }}</span>
                    <span class="tabular-nums">{{ FinanceFormat::idr($val) }}</span>
                </div>
            @empty
                <div class="pl-4 text-xs text-slate-400">Tidak ada beban operasional pada periode ini.</div>
            @endforelse
            <div class="flex justify-between border-t border-slate-100 pt-2 font-semibold text-rose-700">
                <span>Total Beban</span>
                <span class="tabular-nums">({{ FinanceFormat::idr($statement['total_expenses']) }})</span>
            </div>

            <div class="mt-4 flex justify-between rounded-xl px-4 py-3 text-base font-bold {{ $statement['net_profit'] >= 0 ? 'bg-emerald-50 text-emerald-800' : 'bg-rose-50 text-rose-800' }}">
                <span>Laba / Rugi Bersih</span>
                <span class="tabular-nums">{{ FinanceFormat::idr($statement['net_profit']) }}</span>
            </div>

            @if($statement['asset_purchase'] > 0)
                <div class="mt-3 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-600">
                    Catatan Akuntansi: Terdapat belanja pembelian aset sebesar <strong>{{ FinanceFormat::idr($statement['asset_purchase']) }}</strong> pada periode ini yang dicatat sebagai Aset (tidak dibebankan langsung ke Laba Rugi).
                </div>
            @endif
        </div>
    </div>
@endif

<!-- TAB: ARUS KAS -->
@if($tab === 'cash_flow')
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <div class="mb-5 border-b border-slate-200 pb-4">
            <h2 class="text-lg font-bold text-[#172B4D]">Laporan Arus Kas</h2>
            <p class="text-xs text-slate-500">Periode: {{ FinanceFormat::date($period['start']) }} s/d {{ FinanceFormat::date($period['end']) }}</p>
        </div>

        <div class="space-y-3 text-sm">
            <div class="flex justify-between py-1">
                <span class="text-slate-600">Saldo Awal Periode</span>
                <span class="font-semibold tabular-nums">{{ FinanceFormat::idr($cashFlow['opening_balance']) }}</span>
            </div>
            <div class="flex justify-between py-1">
                <span class="text-slate-600">Total Kas Masuk</span>
                <span class="font-semibold text-emerald-600 tabular-nums">+ {{ FinanceFormat::idr($cashFlow['cash_in']) }}</span>
            </div>
            <div class="flex justify-between py-1">
                <span class="text-slate-600">Total Kas Keluar</span>
                <span class="font-semibold text-rose-600 tabular-nums">- {{ FinanceFormat::idr($cashFlow['cash_out']) }}</span>
            </div>
            <div class="flex justify-between border-t border-slate-200 pt-2 font-bold">
                <span>Arus Kas Bersih</span>
                <span class="tabular-nums {{ $cashFlow['net_cash_flow'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                    {{ FinanceFormat::idr($cashFlow['net_cash_flow']) }}
                </span>
            </div>
            <div class="flex justify-between rounded-xl bg-[#172B4D] px-4 py-3 text-base font-bold text-white">
                <span>Saldo Kas &amp; Bank Akhir Periode</span>
                <span class="tabular-nums">{{ FinanceFormat::idr($cashFlow['ending_balance']) }}</span>
            </div>
        </div>
    </div>
@endif

<!-- TAB: TRANSAKSI -->
@if($tab === 'transactions')
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-base font-bold text-[#172B4D]">Laporan Rincian Transaksi Disetujui</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-4 py-2.5">Tanggal</th>
                        <th class="px-4 py-2.5">No. Transaksi</th>
                        <th class="px-4 py-2.5">Kategori</th>
                        <th class="px-4 py-2.5">Unit Usaha</th>
                        <th class="px-4 py-2.5">Akun</th>
                        <th class="px-4 py-2.5 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($txList as $t)
                        <tr>
                            <td class="px-4 py-2.5">{{ FinanceFormat::date($t->transaction_date) }}</td>
                            <td class="px-4 py-2.5 font-mono">{{ $t->transaction_number }}</td>
                            <td class="px-4 py-2.5">{{ $t->category?->name ?? ucfirst($t->type) }}</td>
                            <td class="px-4 py-2.5">{{ $t->unit?->name ?? 'Umum' }}</td>
                            <td class="px-4 py-2.5">{{ $t->account?->name }}</td>
                            <td class="px-4 py-2.5 text-right font-bold tabular-nums {{ $t->type === 'income' ? 'text-emerald-600' : ($t->type === 'expense' ? 'text-rose-600' : 'text-slate-700') }}">
                                {{ FinanceFormat::idr($t->amount) }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-slate-400">Tidak ada transaksi disetujui pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif

<!-- TAB: PER UNIT USAHA -->
@if($tab === 'units')
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-base font-bold text-[#172B4D]">Perbandingan Kinerja per Unit Usaha</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Unit Usaha</th>
                        <th class="px-4 py-3 text-right">Pendapatan</th>
                        <th class="px-4 py-3 text-right">Pengeluaran</th>
                        <th class="px-4 py-3 text-right">Laba / Rugi</th>
                        <th class="px-4 py-3 text-right">Kontribusi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($unitPerformance as $row)
                        <tr>
                            <td class="px-4 py-3 font-semibold text-[#172B4D]">{{ $row['unit']->name }}</td>
                            <td class="px-4 py-3 text-right text-emerald-600 tabular-nums">{{ FinanceFormat::idr($row['income']) }}</td>
                            <td class="px-4 py-3 text-right text-rose-600 tabular-nums">{{ FinanceFormat::idr($row['expense']) }}</td>
                            <td class="px-4 py-3 text-right font-bold tabular-nums {{ $row['net_profit'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ FinanceFormat::idr($row['net_profit']) }}
                            </td>
                            <td class="px-4 py-3 text-right font-semibold text-[#1E90FF]">{{ $row['contribution_percent'] }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

<!-- TAB: TAHUNAN -->
@if($tab === 'annual')
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="border-b border-slate-200 px-5 py-4 flex items-center justify-between">
            <h2 class="text-base font-bold text-[#172B4D]">Laporan Tahunan BUMKalurahan ({{ $year }})</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Bulan</th>
                        <th class="px-4 py-3 text-right">Pendapatan</th>
                        <th class="px-4 py-3 text-right">Pengeluaran</th>
                        <th class="px-4 py-3 text-right">Laba / Rugi</th>
                        <th class="px-4 py-3 text-right">Saldo Akhir Bulan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($annualMonthly as $m)
                        <tr>
                            <td class="px-4 py-2.5 font-semibold text-[#172B4D]">{{ $m['month'] }}</td>
                            <td class="px-4 py-2.5 text-right text-emerald-600 tabular-nums">{{ FinanceFormat::idr($m['income']) }}</td>
                            <td class="px-4 py-2.5 text-right text-rose-600 tabular-nums">{{ FinanceFormat::idr($m['expense']) }}</td>
                            <td class="px-4 py-2.5 text-right font-bold tabular-nums {{ $m['net_profit'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ FinanceFormat::idr($m['net_profit']) }}
                            </td>
                            <td class="px-4 py-2.5 text-right font-semibold text-[#172B4D] tabular-nums">{{ FinanceFormat::idr($m['ending_balance']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
