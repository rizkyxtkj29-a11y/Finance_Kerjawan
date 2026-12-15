@extends('layouts.app')

@section('title', 'Dashboard Utama')
@section('page_title', 'Dashboard Keuangan')
@section('page_subtitle', 'Ringkasan kondisi keuangan BUMKalurahan Triharjo — ' . $period['label'])

@section('content')
@php
    use App\Support\FinanceFormat;
    $user = auth()->user();
    $totalExpenseDisplay = $statement['cogs'] + $statement['total_expenses'];
    $isProfit = $statement['net_profit'] >= 0;
@endphp

<!-- Quick Actions & Period Filter -->
<div class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
    @if($user->hasPermission('transactions.create'))
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('transactions.create', ['type' => 'income']) }}"
               class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700">
                <span>+ Tambah Pemasukan</span>
            </a>
            <a href="{{ route('transactions.create', ['type' => 'expense']) }}"
               class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700">
                <span>- Tambah Pengeluaran</span>
            </a>
        </div>
    @endif

    <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-center gap-2">
        @foreach(['today' => 'Hari Ini', 'week' => 'Minggu Ini', 'month' => 'Bulan Ini', 'year' => 'Tahun Ini'] as $key => $label)
            <button type="submit" name="period" value="{{ $key }}"
                    class="rounded-lg px-3 py-2 text-xs font-semibold transition {{ $period['preset'] === $key ? 'bg-[#172B4D] text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                {{ $label }}
            </button>
        @endforeach

        <div class="flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1">
            <input type="date" name="start_date" value="{{ request('start_date', $period['start']->toDateString()) }}"
                   class="text-xs text-slate-700 focus:outline-none">
            <span class="text-xs text-slate-400">s/d</span>
            <input type="date" name="end_date" value="{{ request('end_date', $period['end']->toDateString()) }}"
                   class="text-xs text-slate-700 focus:outline-none">
            <button type="submit" name="period" value="custom"
                    class="rounded bg-[#1E90FF] px-2.5 py-1 text-xs font-semibold text-white hover:bg-[#1677D9]">
                Terapkan
            </button>
        </div>
    </form>
</div>

<!-- Alerts -->
@if($lowCashAccounts->isNotEmpty())
    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900">
        <div class="font-bold">Peringatan Saldo Kas/Bank Rendah</div>
        <ul class="mt-1 list-disc pl-5 text-xs">
            @foreach($lowCashAccounts as $acc)
                <li>
                    <strong>{{ $acc->name }}</strong>: Saldo saat ini {{ FinanceFormat::idr($acc->current_balance) }}
                    (di bawah batas minimum {{ FinanceFormat::idr($acc->minimum_balance) }}).
                </li>
            @endforeach
        </ul>
    </div>
@endif

@if($pendingTransactions->isNotEmpty())
    <div class="mb-6 flex flex-col justify-between gap-2 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 sm:flex-row sm:items-center">
        <div>
            <span class="font-bold">{{ $pendingTransactions->count() }} transaksi menunggu persetujuan.</span>
            <span class="text-xs">Transaksi belum masuk ke saldo maupun laporan sebelum disetujui.</span>
        </div>
        @if($user->hasPermission('transactions.approve'))
            <a href="{{ route('approvals.index') }}"
               class="inline-flex rounded-lg bg-amber-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-amber-700">
                Tinjau Sekarang
            </a>
        @endif
    </div>
@endif

<!-- 5 Summary Cards -->
<div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Pemasukan</div>
        <div class="mt-2 text-2xl font-bold text-emerald-600 tabular-nums">{{ FinanceFormat::idr($statement['revenue']) }}</div>
        <div class="mt-1 text-xs text-slate-500">Uang masuk disetujui</div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Pengeluaran</div>
        <div class="mt-2 text-2xl font-bold text-rose-600 tabular-nums">{{ FinanceFormat::idr($totalExpenseDisplay) }}</div>
        <div class="mt-1 text-xs text-slate-500">
            HPP &amp; beban operasional
            @if($statement['asset_purchase'] > 0)
                (+{{ FinanceFormat::idr($statement['asset_purchase']) }} aset)
            @endif
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Laba / Rugi Bersih</div>
        <div class="mt-2 text-2xl font-bold tabular-nums {{ $isProfit ? 'text-emerald-600' : 'text-rose-600' }}">
            {{ FinanceFormat::idr($statement['net_profit']) }}
        </div>
        <div class="mt-1 text-xs font-medium {{ $isProfit ? 'text-emerald-700' : 'text-rose-700' }}">
            {{ $isProfit ? 'Kondisi Untung' : 'Kondisi Rugi' }}
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Saldo Kas &amp; Bank</div>
        <div class="mt-2 text-2xl font-bold text-[#172B4D] tabular-nums">{{ FinanceFormat::idr($totalCashBank) }}</div>
        <div class="mt-1 text-xs text-slate-500">Seluruh kas tunai &amp; rekening</div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
        <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Jumlah Transaksi</div>
        <div class="mt-2 text-2xl font-bold text-[#1E90FF] tabular-nums">{{ number_format($transactionCount, 0, ',', '.') }}</div>
        <div class="mt-1 text-xs text-slate-500">Pada periode terpilih</div>
    </div>
</div>

<!-- Charts Row -->
<div class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-2">
        <div class="mb-4 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-[#172B4D]">Pemasukan &amp; Pengeluaran per Bulan</h2>
                <p class="text-xs text-slate-500">Perbandingan 6 bulan terakhir</p>
            </div>
        </div>
        <div class="h-64">
            <canvas id="incomeExpenseChart"></canvas>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
        <div class="mb-4">
            <h2 class="text-sm font-bold text-[#172B4D]">Kontribusi Pendapatan Unit Usaha</h2>
            <p class="text-xs text-slate-500">Proporsi pemasukan periode ini</p>
        </div>
        <div class="h-64">
            <canvas id="unitContributionChart"></canvas>
        </div>
    </div>
</div>

<div class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-2">
        <div class="mb-4">
            <h2 class="text-sm font-bold text-[#172B4D]">Perkembangan Laba / Rugi Bersih</h2>
            <p class="text-xs text-slate-500">Tren keuntungan BUMKalurahan 6 bulan terakhir</p>
        </div>
        <div class="h-56">
            <canvas id="profitTrendChart"></canvas>
        </div>
    </div>

    <!-- Top Income & Top Expense -->
    <div class="flex flex-col gap-4">
        <div class="flex-1 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pemasukan Terbesar</div>
            @if($largestIncome)
                <div class="mt-2 text-lg font-bold text-emerald-600 tabular-nums">{{ FinanceFormat::idr($largestIncome->amount) }}</div>
                <div class="mt-1 text-sm font-medium text-[#172B4D]">{{ $largestIncome->counterparty ?: $largestIncome->category?->name }}</div>
                <div class="mt-1 text-xs text-slate-500">
                    {{ FinanceFormat::date($largestIncome->transaction_date) }} &bull; {{ $largestIncome->unit?->name ?? 'Umum' }}
                </div>
            @else
                <div class="mt-2 text-sm text-slate-400">Belum ada pemasukan pada periode ini.</div>
            @endif
        </div>

        <div class="flex-1 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pengeluaran Terbesar</div>
            @if($largestExpense)
                <div class="mt-2 text-lg font-bold text-rose-600 tabular-nums">{{ FinanceFormat::idr($largestExpense->amount) }}</div>
                <div class="mt-1 text-sm font-medium text-[#172B4D]">{{ $largestExpense->counterparty ?: $largestExpense->category?->name }}</div>
                <div class="mt-1 text-xs text-slate-500">
                    {{ FinanceFormat::date($largestExpense->transaction_date) }} &bull; {{ $largestExpense->unit?->name ?? 'Umum' }}
                </div>
            @else
                <div class="mt-2 text-sm text-slate-400">Belum ada pengeluaran pada periode ini.</div>
            @endif
        </div>
    </div>
</div>

<!-- Unit Performance & Recent Transactions -->
<div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-sm font-bold text-[#172B4D]">Ringkasan Performa Unit Usaha</h2>
            <a href="{{ route('units.index') }}" class="text-xs font-semibold text-[#1E90FF] hover:underline">Lihat Semua</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 text-slate-500">
                    <tr>
                        <th class="py-2 pr-3">Unit Usaha</th>
                        <th class="py-2 pr-3 text-right">Pemasukan</th>
                        <th class="py-2 pr-3 text-right">Pengeluaran</th>
                        <th class="py-2 text-right">Laba / Rugi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($unitPerformance as $row)
                        <tr>
                            <td class="py-2.5 pr-3">
                                <a href="{{ route('units.show', $row['unit']) }}" class="font-semibold text-[#172B4D] hover:text-[#1E90FF]">
                                    {{ $row['unit']->name }}
                                </a>
                                <div class="text-[11px] text-slate-400">Kontribusi {{ $row['contribution_percent'] }}%</div>
                            </td>
                            <td class="py-2.5 pr-3 text-right font-medium text-emerald-600 tabular-nums">
                                {{ FinanceFormat::idr($row['income']) }}
                            </td>
                            <td class="py-2.5 pr-3 text-right font-medium text-rose-600 tabular-nums">
                                {{ FinanceFormat::idr($row['expense']) }}
                            </td>
                            <td class="py-2.5 text-right font-bold tabular-nums {{ $row['net_profit'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ FinanceFormat::idr($row['net_profit']) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-4 text-center text-slate-400">Belum ada unit usaha.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-sm font-bold text-[#172B4D]">Transaksi Terbaru</h2>
            <a href="{{ route('transactions.index') }}" class="text-xs font-semibold text-[#1E90FF] hover:underline">Lihat Semua</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 text-slate-500">
                    <tr>
                        <th class="py-2 pr-3">Tanggal</th>
                        <th class="py-2 pr-3">Keterangan</th>
                        <th class="py-2 pr-3">Status</th>
                        <th class="py-2 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentTransactions as $tx)
                        <tr>
                            <td class="py-2.5 pr-3 whitespace-nowrap text-slate-500">
                                {{ FinanceFormat::date($tx->transaction_date) }}
                            </td>
                            <td class="py-2.5 pr-3">
                                <a href="{{ route('transactions.show', $tx) }}" class="font-semibold text-[#172B4D] hover:text-[#1E90FF]">
                                    {{ $tx->counterparty ?: ($tx->category?->name ?? $tx->transaction_number) }}
                                </a>
                                <div class="text-[11px] text-slate-400">{{ $tx->unit?->name ?? $tx->account?->name }}</div>
                            </td>
                            <td class="py-2.5 pr-3">
                                @php
                                    $badge = match($tx->status) {
                                        'approved' => 'bg-emerald-100 text-emerald-700',
                                        'pending' => 'bg-amber-100 text-amber-800',
                                        'rejected' => 'bg-rose-100 text-rose-700',
                                        'cancelled' => 'bg-slate-200 text-slate-600',
                                        default => 'bg-slate-100 text-slate-700',
                                    };
                                    $statusLabel = match($tx->status) {
                                        'approved' => 'Disetujui',
                                        'pending' => 'Menunggu',
                                        'rejected' => 'Ditolak',
                                        'cancelled' => 'Dibatalkan',
                                        default => $tx->status,
                                    };
                                @endphp
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $badge }}">{{ $statusLabel }}</span>
                            </td>
                            <td class="py-2.5 text-right font-bold tabular-nums {{ $tx->type === 'income' ? 'text-emerald-600' : ($tx->type === 'expense' ? 'text-rose-600' : 'text-slate-600') }}">
                                {{ $tx->type === 'income' ? '+' : ($tx->type === 'expense' ? '-' : '') }}{{ FinanceFormat::idr($tx->amount) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-4 text-center text-slate-400">Belum ada transaksi tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const monthly = @json($monthlyTrend);
    const units = @json($unitPerformance->map(fn($r) => ['name' => $r['unit']->name, 'income' => $r['income']]));

    const formatIdr = (val) => 'Rp ' + new Intl.NumberFormat('id-ID').format(val);

    new Chart(document.getElementById('incomeExpenseChart'), {
        type: 'bar',
        data: {
            labels: monthly.labels,
            datasets: [
                {
                    label: 'Pemasukan',
                    data: monthly.income,
                    backgroundColor: '#10B981',
                    borderRadius: 6,
                },
                {
                    label: 'Pengeluaran',
                    data: monthly.expense,
                    backgroundColor: '#EF4444',
                    borderRadius: 6,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { tooltip: { callbacks: { label: (ctx) => `${ctx.dataset.label}: ${formatIdr(ctx.raw)}` } } },
            scales: { y: { ticks: { callback: (v) => formatIdr(v) } } }
        }
    });

    new Chart(document.getElementById('profitTrendChart'), {
        type: 'line',
        data: {
            labels: monthly.labels,
            datasets: [{
                label: 'Laba / Rugi Bersih',
                data: monthly.profit,
                borderColor: '#1E90FF',
                backgroundColor: 'rgba(30, 144, 255, 0.14)',
                fill: true,
                tension: 0.35,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { tooltip: { callbacks: { label: (ctx) => `${ctx.dataset.label}: ${formatIdr(ctx.raw)}` } } },
            scales: { y: { ticks: { callback: (v) => formatIdr(v) } } }
        }
    });

    new Chart(document.getElementById('unitContributionChart'), {
        type: 'doughnut',
        data: {
            labels: units.map(u => u.name),
            datasets: [{
                data: units.map(u => u.income),
                backgroundColor: ['#1E90FF', '#EB6081', '#172B4D', '#10B981', '#F59E0B'],
                borderWidth: 0,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' },
                tooltip: { callbacks: { label: (ctx) => `${ctx.label}: ${formatIdr(ctx.raw)}` } }
            }
        }
    });
});
</script>
@endpush
