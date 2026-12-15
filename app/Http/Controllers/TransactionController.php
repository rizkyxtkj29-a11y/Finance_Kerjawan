<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\Unit;
use App\Services\ExcelExportService;
use App\Services\FinancialReportService;
use App\Services\TransactionService;
use App\Support\FinanceFormat;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function __construct(
        private readonly TransactionService $txService,
        private readonly FinancialReportService $reports,
        private readonly ExcelExportService $excel,
    ) {
    }

    public function index(Request $request): View
    {
        $query = $this->filteredQuery($request);
        $transactions = $query->paginate(15)->withQueryString();

        $user = $request->user();
        $units = Unit::query()
            ->when($user->isPengelolaUnit(), fn ($q) => $q->where('id', $user->unit_id))
            ->orderBy('name')
            ->get();

        $categories = Category::where('is_active', true)->orderBy('type')->orderBy('name')->get();

        return view('transactions.index', [
            'transactions' => $transactions,
            'units' => $units,
            'categories' => $categories,
        ]);
    }

    public function create(Request $request): View
    {
        $type = in_array($request->query('type'), ['income', 'expense'], true)
            ? $request->query('type')
            : 'income';

        $user = $request->user();
        $units = Unit::where('is_active', true)
            ->when($user->isPengelolaUnit(), fn ($q) => $q->where('id', $user->unit_id))
            ->orderBy('name')
            ->get();

        $accounts = Account::where('is_active', true)
            ->when(! $this->reports->includeDemo(), fn ($q) => $q->where('is_demo', false))
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        $categories = Category::where('is_active', true)
            ->where('type', $type)
            ->orderBy('name')
            ->get();

        return view('transactions.create', [
            'type' => $type,
            'units' => $units,
            'accounts' => $accounts,
            'categories' => $categories,
            'previewNumber' => $this->txService->generateNumber($type),
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:income,expense'],
            'transaction_date' => ['required', 'date'],
            'unit_id' => ['nullable', 'exists:units,id'],
            'account_id' => ['required', 'exists:accounts,id'],
            'category_id' => ['required', 'exists:categories,id'],
            'counterparty' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_method' => ['required', 'in:tunai,transfer,qris,cek,lainnya'],
            'description' => ['nullable', 'string', 'max:2000'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
            'attachments.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'counterparty.required' => 'Sumber pemasukan / penerima pembayaran wajib diisi.',
            'amount.min' => 'Nominal harus lebih dari Rp 0.',
            'attachments.*.mimes' => 'Bukti transaksi harus berupa JPG, PNG, atau PDF (maks. 5 MB).',
        ]);

        $attachments = $request->file('attachments', []);
        $tx = $this->txService->create($validated, $request->user(), is_array($attachments) ? $attachments : []);

        $msg = $tx->status === 'pending'
            ? "Transaksi {$tx->transaction_number} berhasil dicatat dan sedang menunggu persetujuan Direktur."
            : "Transaksi {$tx->transaction_number} berhasil disimpan dan langsung masuk ke pembukuan.";

        return redirect()->route('transactions.show', $tx)->with('success', $msg);
    }

    public function show(Request $request, Transaction $transaction): View
    {
        $user = $request->user();
        if ($user->isPengelolaUnit() && $transaction->unit_id !== $user->unit_id) {
            abort(403, 'Anda tidak memiliki akses ke transaksi unit lain.');
        }

        $transaction->load(['unit', 'account', 'destinationAccount', 'category', 'creator', 'approver', 'canceller', 'attachments', 'approval.reviewer']);

        return view('transactions.show', ['transaction' => $transaction]);
    }

    public function edit(Request $request, Transaction $transaction): View
    {
        if ($transaction->status === 'cancelled') {
            return redirect()->route('transactions.show', $transaction)->with('error', 'Transaksi yang sudah dibatalkan tidak dapat diubah.');
        }

        $user = $request->user();
        if ($user->isPengelolaUnit() && $transaction->unit_id !== $user->unit_id) {
            abort(403);
        }

        $units = Unit::where('is_active', true)->orderBy('name')->get();
        $accounts = Account::where('is_active', true)->orderBy('name')->get();
        $categories = Category::where('is_active', true)->where('type', $transaction->type)->orderBy('name')->get();

        return view('transactions.edit', compact('transaction', 'units', 'accounts', 'categories'));
    }

    public function update(Request $request, Transaction $transaction): RedirectResponse
    {
        $validated = $request->validate([
            'transaction_date' => ['required', 'date'],
            'unit_id' => ['nullable', 'exists:units,id'],
            'account_id' => ['required', 'exists:accounts,id'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'counterparty' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_method' => ['required', 'in:tunai,transfer,qris,cek,lainnya'],
            'description' => ['nullable', 'string', 'max:2000'],
            'edit_reason' => ['nullable', 'string', 'max:500'],
            'attachments.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $attachments = $request->file('attachments', []);
        $this->txService->update($transaction, $validated, $request->user(), is_array($attachments) ? $attachments : []);

        return redirect()->route('transactions.show', $transaction)->with('success', 'Perubahan transaksi berhasil disimpan dan tercatat di Audit Log.');
    }

    public function cancel(Request $request, Transaction $transaction): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => 'Alasan pembatalan wajib diisi untuk catatan audit.',
            'reason.min' => 'Alasan pembatalan minimal 5 karakter.',
        ]);

        $this->txService->cancel($transaction, $request->user(), $validated['reason']);

        return redirect()->route('transactions.show', $transaction)->with('success', 'Transaksi berhasil dibatalkan melalui mekanisme reversal dan tercatat di Audit Log.');
    }

    public function receipt(Transaction $transaction)
    {
        $transaction->load(['unit', 'account', 'destinationAccount', 'category', 'creator', 'approver']);
        $pdf = Pdf::loadView('pdf.receipt', ['transaction' => $transaction]);

        return $pdf->stream("Bukti-{$transaction->transaction_number}.pdf");
    }

    public function exportExcel(Request $request)
    {
        $rows = $this->filteredQuery($request)->get()->map(fn (Transaction $t) => [
            $t->transaction_number,
            FinanceFormat::date($t->transaction_date),
            strtoupper($t->type),
            $t->category?->name ?? '-',
            $t->unit?->name ?? 'Umum',
            $t->account?->name ?? '-',
            $t->counterparty ?? '-',
            (float) $t->amount,
            strtoupper($t->status),
            $t->description ?? '',
        ])->all();

        return $this->excel->download(
            'transaksi-fin-kerjawan-' . now()->format('Ymd') . '.xlsx',
            ['No. Transaksi', 'Tanggal', 'Jenis', 'Kategori', 'Unit Usaha', 'Akun Kas/Bank', 'Sumber / Penerima', 'Nominal (IDR)', 'Status', 'Keterangan'],
            $rows,
            'Daftar Transaksi Keuangan BUMKalurahan Triharjo'
        );
    }

    public function exportPdf(Request $request)
    {
        $transactions = $this->filteredQuery($request)->get();
        $pdf = Pdf::loadView('pdf.transactions', ['transactions' => $transactions])->setPaper('a4', 'landscape');

        return $pdf->download('transaksi-fin-kerjawan-' . now()->format('Ymd') . '.pdf');
    }

    private function filteredQuery(Request $request)
    {
        $user = $request->user();
        $includeDemo = $this->reports->includeDemo();

        return Transaction::query()
            ->with(['unit', 'account', 'destinationAccount', 'category', 'creator'])
            ->when(! $includeDemo, fn ($q) => $q->where('is_demo', false))
            ->when($user->isPengelolaUnit(), fn ($q) => $q->where('unit_id', $user->unit_id))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = '%' . $request->query('search') . '%';
                $q->where(function ($sub) use ($s) {
                    $sub->where('transaction_number', 'like', $s)
                        ->orWhere('counterparty', 'like', $s)
                        ->orWhere('description', 'like', $s);
                });
            })
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->query('type')))
            ->when($request->filled('unit_id'), fn ($q) => $q->where('unit_id', $request->query('unit_id')))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->query('category_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('start_date'), fn ($q) => $q->whereDate('transaction_date', '>=', $request->query('start_date')))
            ->when($request->filled('end_date'), fn ($q) => $q->whereDate('transaction_date', '<=', $request->query('end_date')))
            ->orderByDesc('transaction_date')
            ->orderByDesc('id');
    }
}
