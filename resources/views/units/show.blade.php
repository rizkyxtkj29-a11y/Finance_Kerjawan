@extends('layouts.app')

@section('title', $unit->name)
@section('page_title', $unit->name)
@section('page_subtitle', 'Detail kinerja, perkembangan bulanan, dan daftar transaksi unit (' . $period['label'] . ')')

@section('content')
@php
    use App\Support\FinanceFormat;
    $user = auth()->user();
@endphp

<div class="mb-5 flex items-center justify-between">
    <a href="{{ route('units.index') }}" class="text-sm font-semibold text-slate-600 hover:text-[#172B4D]">&larr; Kembali ke Daftar Unit Usaha</a>
    @if($user->hasPermission('reports.view'))
        <a href="{{ route('reports.unit', ['unit_id' => $unit->id]) }}"
           class="rounded-lg bg-[#1E90FF] px-4 py-2 text-xs font-semibold text-white hover:bg-[#1677D9]">
            Buka Laporan Keuangan Unit
        </a>
    @endif
</div>

<div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="text-xs font-semibold text-slate-500">Total Pemasukan</div>
        <div class="mt-2 text-2xl font-bold text-emerald-600 tabular-nums">{{ FinanceFormat::idr($statement['revenue']) }}</div>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="text-xs font-semibold text-slate-500">Total Pengeluaran</div>
        <div class="mt-2 text-2xl font-bold text-rose-600 tabular-nums">{{ FinanceFormat::idr($statement['cogs'] + $statement['total_expenses']) }}</div>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="text-xs font-semibold text-slate-500">Laba / Rugi Bersih</div>
        <div class="mt-2 text-2xl font-bold tabular-nums {{ $statement['net_profit'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
            {{ FinanceFormat::idr($statement['net_profit']) }}
        </div>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="text-xs font-semibold text-slate-500">Saldo Kas &amp; Bank Unit</div>
        <div class="mt-2 text-2xl font-bold text-[#172B4D] tabular-nums">{{ FinanceFormat::idr($cashBalance) }}</div>
    </div>
</div>

<div class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-2">
        <h3 class="mb-3 text-sm font-bold text-[#172B4D]">Perkembangan Usaha 6 Bulan Terakhir</h3>
        <div class="h-60">
            <canvas id="unitTrendChart"></canvas>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <h3 class="mb-3 text-sm font-bold text-[#172B4D]">Informasi &amp; Pengaturan Unit</h3>
        @if($user->hasPermission('units.manage'))
            <form method="POST" action="{{ route('units.update', $unit) }}" class="space-y-3 text-xs">
                @csrf
                @method('PUT')
                <div>
                    <label class="mb-1 block font-semibold text-slate-600">Nama Unit Usaha</label>
                    <input type="text" name="name" value="{{ $unit->name }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-slate-600">Penanggung Jawab</label>
                    <input type="text" name="manager_name" value="{{ $unit->manager_name }}" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-slate-600">Deskripsi</label>
                    <textarea name="description" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2">{{ $unit->description }}</textarea>
                </div>
                <label class="flex items-center gap-2">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked($unit->is_active) class="rounded border-slate-300 text-[#1E90FF]">
                    <span>Unit Usaha Aktif</span>
                </label>
                <button type="submit" class="w-full rounded-lg bg-[#1E90FF] py-2 font-bold text-white hover:bg-[#1677D9]">
                    Simpan Perubahan Unit
                </button>
            </form>
        @else
            <dl class="space-y-2 text-xs">
                <div><dt class="text-slate-500">Kode</dt><dd class="font-semibold">{{ $unit->code }}</dd></div>
                <div><dt class="text-slate-500">Penanggung Jawab</dt><dd class="font-semibold">{{ $unit->manager_name ?: '-' }}</dd></div>
                <div><dt class="text-slate-500">Mulai Operasional</dt><dd class="font-semibold">{{ FinanceFormat::date($unit->started_at) }}</dd></div>
                <div><dt class="text-slate-500">Modal Awal</dt><dd class="font-semibold">{{ FinanceFormat::idr($unit->initial_capital) }}</dd></div>
                <div><dt class="text-slate-500">Deskripsi</dt><dd>{{ $unit->description ?: '-' }}</dd></div>
            </dl>
        @endif
    </div>
</div>

<!-- Transactions of this unit -->
<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
    <div class="border-b border-slate-200 px-5 py-3.5">
        <h3 class="text-sm font-bold text-[#172B4D]">Riwayat Transaksi {{ $unit->name }}</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                <tr>
                    <th class="px-4 py-2.5">Tanggal &amp; Nomor</th>
                    <th class="px-4 py-2.5">Kategori</th>
                    <th class="px-4 py-2.5">Keterangan</th>
                    <th class="px-4 py-2.5 text-right">Nominal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($transactions as $tx)
                    <tr>
                        <td class="px-4 py-2.5">
                            <a href="{{ route('transactions.show', $tx) }}" class="font-semibold text-[#1E90FF] hover:underline">{{ $tx->transaction_number }}</a>
                            <div class="text-[11px] text-slate-400">{{ FinanceFormat::date($tx->transaction_date) }}</div>
                        </td>
                        <td class="px-4 py-2.5">{{ $tx->category?->name ?? '-' }}</td>
                        <td class="px-4 py-2.5">{{ $tx->counterparty ?: $tx->description }}</td>
                        <td class="px-4 py-2.5 text-right font-bold tabular-nums {{ $tx->type === 'income' ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ $tx->type === 'income' ? '+' : '-' }}{{ FinanceFormat::idr($tx->amount) }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-center text-slate-400">Belum ada transaksi di unit ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="border-t border-slate-200 px-4 py-3">{{ $transactions->links() }}</div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const m = @json($monthlyTrend);
    new Chart(document.getElementById('unitTrendChart'), {
        type: 'bar',
        data: {
            labels: m.labels,
            datasets: [
                { label: 'Pemasukan', data: m.income, backgroundColor: '#10B981', borderRadius: 4 },
                { label: 'Pengeluaran', data: m.expense, backgroundColor: '#EF4444', borderRadius: 4 },
            ]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
});
</script>
@endpush
