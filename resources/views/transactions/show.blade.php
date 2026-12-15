@extends('layouts.app')

@section('title', 'Detail Transaksi ' . $transaction->transaction_number)
@section('page_title', 'Detail Transaksi')
@section('page_subtitle', $transaction->transaction_number)

@section('content')
@php
    use App\Support\FinanceFormat;
    $user = auth()->user();
@endphp

<div class="mx-auto max-w-4xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('transactions.index') }}" class="text-sm font-semibold text-slate-600 hover:text-[#172B4D]">&larr; Kembali ke Daftar</a>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('transactions.receipt', $transaction) }}" target="_blank"
               class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                Cetak Bukti (PDF)
            </a>

            @if($transaction->status !== 'cancelled' && $user->hasPermission('transactions.edit'))
                <a href="{{ route('transactions.edit', $transaction) }}"
                   class="rounded-lg bg-[#1E90FF] px-4 py-2 text-xs font-semibold text-white hover:bg-[#1677D9]">
                    Edit Transaksi
                </a>
            @endif
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <div class="flex flex-col justify-between gap-4 border-b border-slate-100 pb-5 sm:flex-row sm:items-center">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">
                    {{ $transaction->type === 'income' ? 'Uang Masuk (Pemasukan)' : ($transaction->type === 'expense' ? 'Uang Keluar (Pengeluaran)' : 'Transfer Antar Rekening') }}
                </div>
                <div class="mt-1 text-3xl font-bold tabular-nums {{ $transaction->type === 'income' ? 'text-emerald-600' : ($transaction->type === 'expense' ? 'text-rose-600' : 'text-[#172B4D]') }}">
                    {{ FinanceFormat::idr($transaction->amount) }}
                </div>
            </div>

            <div class="text-left sm:text-right">
                <div class="font-mono text-sm font-bold text-[#172B4D]">{{ $transaction->transaction_number }}</div>
                <div class="mt-1 text-xs text-slate-500">Tanggal: {{ FinanceFormat::date($transaction->transaction_date) }}</div>
                <div class="mt-2">
                    <span class="rounded-full px-3 py-1 text-xs font-bold
                        {{ $transaction->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : ($transaction->status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                        {{ strtoupper($transaction->status) }}
                    </span>
                </div>
            </div>
        </div>

        <dl class="mt-5 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-xs text-slate-500">Sumber / Penerima</dt>
                <dd class="font-semibold text-[#172B4D]">{{ $transaction->counterparty ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-slate-500">Kategori</dt>
                <dd class="font-semibold text-[#172B4D]">{{ $transaction->category?->name ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-slate-500">Unit Usaha</dt>
                <dd class="font-semibold text-[#172B4D]">{{ $transaction->unit?->name ?? 'Umum BUMKalurahan' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-slate-500">Akun Kas / Bank</dt>
                <dd class="font-semibold text-[#172B4D]">
                    {{ $transaction->account?->name }}
                    @if($transaction->destinationAccount)
                        &rarr; {{ $transaction->destinationAccount->name }}
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs text-slate-500">Metode Pembayaran</dt>
                <dd class="font-semibold uppercase text-[#172B4D]">{{ $transaction->payment_method }}</dd>
            </div>
            <div>
                <dt class="text-xs text-slate-500">Dicatat Oleh</dt>
                <dd class="font-semibold text-[#172B4D]">{{ $transaction->creator?->name }} ({{ FinanceFormat::dateTime($transaction->created_at) }})</dd>
            </div>
            @if($transaction->approver)
                <div>
                    <dt class="text-xs text-slate-500">Disetujui Oleh</dt>
                    <dd class="font-semibold text-emerald-700">{{ $transaction->approver->name }} ({{ FinanceFormat::dateTime($transaction->approved_at) }})</dd>
                </div>
            @endif
            @if($transaction->cancellation_reason)
                <div class="sm:col-span-2 rounded-xl bg-rose-50 p-3 text-rose-800">
                    <dt class="text-xs font-bold">Catatan Pembatalan / Penolakan</dt>
                    <dd class="mt-1 text-sm">{{ $transaction->cancellation_reason }}</dd>
                </div>
            @endif
            <div class="sm:col-span-2">
                <dt class="text-xs text-slate-500">Keterangan</dt>
                <dd class="mt-1 text-slate-700">{{ $transaction->description ?: '-' }}</dd>
            </div>
        </dl>

        <!-- Attachments -->
        <div class="mt-6 border-t border-slate-100 pt-5">
            <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Bukti Transaksi</h3>
            @if($transaction->attachments->isNotEmpty())
                <ul class="mt-2 space-y-2">
                    @foreach($transaction->attachments as $att)
                        <li class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2 text-xs">
                            <span class="font-medium text-[#172B4D]">{{ $att->file_name }}</span>
                            <a href="{{ asset('storage/' . $att->file_path) }}" target="_blank" class="font-semibold text-[#1E90FF] hover:underline">
                                Lihat / Unduh
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-2 text-xs text-slate-400">Tidak ada lampiran bukti transaksi.</p>
            @endif
        </div>
    </div>

    <!-- Approval Actions if Pending -->
    @if($transaction->status === 'pending' && $user->hasPermission('transactions.approve'))
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5">
            <h3 class="text-sm font-bold text-amber-900">Tindakan Persetujuan Transaksi</h3>
            <div class="mt-3 flex flex-col gap-3 sm:flex-row">
                <form method="POST" action="{{ route('approvals.approve', $transaction) }}" class="flex-1">
                    @csrf
                    <input type="text" name="notes" placeholder="Catatan persetujuan (opsional)"
                           class="mb-2 w-full rounded-lg border border-amber-300 bg-white px-3 py-2 text-xs">
                    <button type="submit" class="w-full rounded-lg bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700">
                        Setujui Transaksi
                    </button>
                </form>

                <form method="POST" action="{{ route('approvals.reject', $transaction) }}" class="flex-1">
                    @csrf
                    <input type="text" name="reason" required placeholder="Alasan penolakan (wajib diisi)"
                           class="mb-2 w-full rounded-lg border border-rose-300 bg-white px-3 py-2 text-xs">
                    <button type="submit" class="w-full rounded-lg bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700">
                        Tolak Transaksi
                    </button>
                </form>
            </div>
        </div>
    @endif

    <!-- Cancellation / Reversal Mechanism -->
    @if($transaction->status !== 'cancelled' && $user->hasPermission('transactions.cancel'))
        <div class="rounded-2xl border border-rose-200 bg-white p-5">
            <h3 class="text-sm font-bold text-rose-700">Pembatalan Transaksi (Reversal Audit)</h3>
            <p class="mt-1 text-xs text-slate-500">
                Transaksi yang sudah tercatat tidak dihapus permanen demi transparansi audit. Pembatalan akan membuat catatan pembalikan dan mengeluarkan nominal dari laporan.
            </p>
            <form method="POST" action="{{ route('transactions.cancel', $transaction) }}"
                  onsubmit="return confirm('Yakin ingin membatalkan transaksi ini? Tindakan ini tercatat di Audit Log.')"
                  class="mt-3 flex flex-col gap-2 sm:flex-row">
                @csrf
                <input type="text" name="reason" required minlength="5"
                       placeholder="Tuliskan alasan pembatalan transaksi..."
                       class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-rose-500 focus:outline-none">
                <button type="submit" class="rounded-lg bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700">
                    Batalkan Transaksi
                </button>
            </form>
        </div>
    @endif
</div>
@endsection
