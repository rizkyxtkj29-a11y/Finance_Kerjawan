@extends('layouts.app')

@section('title', 'Persetujuan Transaksi')
@section('page_title', 'Persetujuan Transaksi')
@section('page_subtitle', 'Periksa dan putuskan transaksi yang diajukan oleh Admin atau Pengelola Unit')

@section('content')
@php use App\Support\FinanceFormat; @endphp

<div class="mb-8 space-y-4">
    <h2 class="text-sm font-bold text-[#172B4D]">Menunggu Persetujuan ({{ $pending->count() }})</h2>

    @forelse($pending as $tx)
        <div class="rounded-2xl border border-amber-200 bg-white p-5 shadow-xs">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="font-mono text-xs font-bold text-[#1E90FF]">{{ $tx->transaction_number }}</span>
                        <span class="rounded bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">MENUNGGU</span>
                    </div>
                    <div class="mt-1 text-base font-bold text-[#172B4D]">{{ $tx->counterparty ?: $tx->category?->name }}</div>
                    <div class="mt-0.5 text-xs text-slate-500">
                        Tanggal: {{ FinanceFormat::date($tx->transaction_date) }} &bull;
                        Unit: {{ $tx->unit?->name ?? 'Umum' }} &bull;
                        Akun: {{ $tx->account?->name }} &bull;
                        Pengaju: <strong>{{ $tx->creator?->name }}</strong>
                    </div>
                    @if($tx->description)
                        <p class="mt-1 text-xs text-slate-600">{{ $tx->description }}</p>
                    @endif
                </div>

                <div class="text-left sm:text-right">
                    <div class="text-xl font-bold tabular-nums {{ $tx->type === 'income' ? 'text-emerald-600' : 'text-rose-600' }}">
                        {{ FinanceFormat::idr($tx->amount) }}
                    </div>
                    <a href="{{ route('transactions.show', $tx) }}" class="text-xs font-semibold text-[#1E90FF] hover:underline">Lihat Bukti &amp; Detail</a>
                </div>
            </div>

            <div class="mt-4 flex flex-col gap-3 border-t border-slate-100 pt-4 sm:flex-row">
                <form method="POST" action="{{ route('approvals.approve', $tx) }}" class="flex flex-1 gap-2">
                    @csrf
                    <input type="text" name="notes" placeholder="Catatan persetujuan (opsional)" class="flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                    <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-1.5 text-xs font-bold text-white hover:bg-emerald-700">Setujui</button>
                </form>
                <form method="POST" action="{{ route('approvals.reject', $tx) }}" class="flex flex-1 gap-2">
                    @csrf
                    <input type="text" name="reason" required placeholder="Alasan penolakan (wajib)" class="flex-1 rounded-lg border border-rose-300 px-3 py-1.5 text-xs">
                    <button type="submit" class="rounded-lg bg-rose-600 px-4 py-1.5 text-xs font-bold text-white hover:bg-rose-700">Tolak</button>
                </form>
            </div>
        </div>
    @empty
        <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
            Tidak ada transaksi yang menunggu persetujuan saat ini.
        </div>
    @endforelse
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
    <div class="border-b border-slate-200 px-5 py-3.5">
        <h3 class="text-sm font-bold text-[#172B4D]">Riwayat Keputusan Persetujuan Terbaru</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                <tr>
                    <th class="px-4 py-2.5">Nomor</th>
                    <th class="px-4 py-2.5">Keterangan</th>
                    <th class="px-4 py-2.5 text-right">Nominal</th>
                    <th class="px-4 py-2.5">Status</th>
                    <th class="px-4 py-2.5">Pemeriksa</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($history as $h)
                    <tr>
                        <td class="px-4 py-2.5 font-mono">{{ $h->transaction_number }}</td>
                        <td class="px-4 py-2.5">{{ $h->counterparty ?: '-' }}</td>
                        <td class="px-4 py-2.5 text-right font-bold tabular-nums">{{ FinanceFormat::idr($h->amount) }}</td>
                        <td class="px-4 py-2.5 uppercase font-semibold">{{ $h->status }}</td>
                        <td class="px-4 py-2.5">{{ $h->approver?->name ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
