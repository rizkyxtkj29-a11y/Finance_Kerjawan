<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Approval;
use App\Models\Category;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\TransactionAttachment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransactionService
{
    public function generateNumber(string $type): string
    {
        $prefix = Setting::getValue('transaction_prefix', 'FKJ');
        $typeCode = match ($type) {
            'income' => 'IN',
            'expense' => 'OUT',
            'transfer' => 'TRF',
            'reversal' => 'REV',
            default => 'TRX',
        };

        $ym = now()->format('Ym');
        $base = "{$prefix}-{$typeCode}-{$ym}-";

        $last = Transaction::withTrashed()
            ->where('transaction_number', 'like', "{$base}%")
            ->orderByDesc('id')
            ->value('transaction_number');

        $seq = 1;
        if ($last && preg_match('/(\d+)$/', $last, $m)) {
            $seq = ((int) $m[1]) + 1;
        }

        return $base . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $attachments
     */
    public function create(array $data, User $user, array $attachments = []): Transaction
    {
        return DB::transaction(function () use ($data, $user, $attachments) {
            if (! empty($data['idempotency_key'])) {
                $existing = Transaction::where('idempotency_key', $data['idempotency_key'])->first();
                if ($existing) {
                    return $existing;
                }
            }

            $type = $data['type'];
            $amount = round((float) $data['amount'], 2);

            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Nominal transaksi harus lebih dari 0.']);
            }

            if ($type === 'transfer') {
                if (empty($data['destination_account_id']) || (int) $data['destination_account_id'] === (int) $data['account_id']) {
                    throw ValidationException::withMessages(['destination_account_id' => 'Rekening tujuan harus berbeda dengan rekening asal.']);
                }
            }

            if ($user->isPengelolaUnit() && ! $user->canAccessUnit($data['unit_id'] ?? null)) {
                throw ValidationException::withMessages(['unit_id' => 'Anda hanya dapat mencatat transaksi untuk unit usaha Anda sendiri.']);
            }

            $approvalRequired = Setting::getValue('approval_required', '1') === '1';
            $needsApproval = $approvalRequired && ! $user->isDirektur();
            $status = $needsApproval ? 'pending' : 'approved';

            $tx = Transaction::create([
                'transaction_number' => $this->generateNumber($type),
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'type' => $type,
                'transaction_date' => $data['transaction_date'],
                'unit_id' => $type === 'transfer' ? null : ($data['unit_id'] ?? null),
                'account_id' => $data['account_id'],
                'destination_account_id' => $type === 'transfer' ? $data['destination_account_id'] : null,
                'category_id' => $type === 'transfer' ? null : ($data['category_id'] ?? null),
                'counterparty' => $data['counterparty'] ?? null,
                'amount' => $amount,
                'payment_method' => $data['payment_method'] ?? 'tunai',
                'description' => $data['description'] ?? null,
                'status' => $status,
                'created_by' => $user->id,
                'approved_by' => $status === 'approved' ? $user->id : null,
                'approved_at' => $status === 'approved' ? now() : null,
                'is_demo' => false,
            ]);

            foreach ($attachments as $file) {
                $this->storeAttachment($tx, $file, $user);
            }

            if ($needsApproval) {
                Approval::create([
                    'transaction_id' => $tx->id,
                    'status' => 'pending',
                ]);
            } else {
                $this->createJournalForTransaction($tx, $user);
            }

            AuditService::log(
                'transaction_created',
                $tx,
                null,
                $tx->only(['transaction_number', 'type', 'amount', 'status', 'account_id', 'unit_id']),
                'Pencatatan transaksi baru',
                $user->id
            );

            return $tx;
        });
    }

    public function update(Transaction $tx, array $data, User $user, array $attachments = []): Transaction
    {
        return DB::transaction(function () use ($tx, $data, $user, $attachments) {
            $locked = Transaction::lockForUpdate()->findOrFail($tx->id);

            if ($locked->status === 'cancelled') {
                throw ValidationException::withMessages(['status' => 'Transaksi yang sudah dibatalkan tidak dapat diubah.']);
            }

            if ($locked->status === 'approved' && ! $user->isDirektur() && ! $user->hasRole('bendahara')) {
                throw ValidationException::withMessages(['status' => 'Transaksi yang sudah disetujui hanya dapat diubah oleh Direktur atau Bendahara.']);
            }

            $old = $locked->only(['transaction_date', 'unit_id', 'account_id', 'category_id', 'counterparty', 'amount', 'payment_method', 'description']);

            $locked->update([
                'transaction_date' => $data['transaction_date'] ?? $locked->transaction_date,
                'unit_id' => array_key_exists('unit_id', $data) ? $data['unit_id'] : $locked->unit_id,
                'account_id' => $data['account_id'] ?? $locked->account_id,
                'category_id' => array_key_exists('category_id', $data) ? $data['category_id'] : $locked->category_id,
                'counterparty' => $data['counterparty'] ?? $locked->counterparty,
                'amount' => isset($data['amount']) ? round((float) $data['amount'], 2) : $locked->amount,
                'payment_method' => $data['payment_method'] ?? $locked->payment_method,
                'description' => $data['description'] ?? $locked->description,
                'updated_by' => $user->id,
            ]);

            foreach ($attachments as $file) {
                $this->storeAttachment($locked, $file, $user);
            }

            AuditService::log(
                'transaction_updated',
                $locked,
                $old,
                $locked->only(array_keys($old)),
                $data['edit_reason'] ?? 'Perubahan data transaksi',
                $user->id
            );

            return $locked->fresh();
        });
    }

    public function approve(Transaction $tx, User $reviewer, ?string $notes = null): Transaction
    {
        return DB::transaction(function () use ($tx, $reviewer, $notes) {
            $locked = Transaction::lockForUpdate()->findOrFail($tx->id);

            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['status' => 'Hanya transaksi berstatus menunggu persetujuan yang dapat disetujui.']);
            }

            if ($reviewer->hasRole('admin_keuangan') && $locked->created_by === $reviewer->id) {
                throw ValidationException::withMessages(['status' => 'Admin Keuangan tidak dapat menyetujui transaksi yang dibuatnya sendiri.']);
            }

            $old = ['status' => $locked->status];

            $locked->update([
                'status' => 'approved',
                'approved_by' => $reviewer->id,
                'approved_at' => now(),
            ]);

            Approval::updateOrCreate(
                ['transaction_id' => $locked->id],
                [
                    'reviewer_id' => $reviewer->id,
                    'status' => 'approved',
                    'notes' => $notes,
                    'reviewed_at' => now(),
                ]
            );

            $this->createJournalForTransaction($locked, $reviewer);

            AuditService::log(
                'transaction_approved',
                $locked,
                $old,
                ['status' => 'approved', 'approved_by' => $reviewer->id],
                $notes ?: 'Transaksi disetujui',
                $reviewer->id
            );

            return $locked->fresh();
        });
    }

    public function reject(Transaction $tx, User $reviewer, string $reason): Transaction
    {
        return DB::transaction(function () use ($tx, $reviewer, $reason) {
            $locked = Transaction::lockForUpdate()->findOrFail($tx->id);

            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['status' => 'Hanya transaksi berstatus menunggu persetujuan yang dapat ditolak.']);
            }

            $old = ['status' => $locked->status];

            $locked->update([
                'status' => 'rejected',
                'cancellation_reason' => $reason,
            ]);

            Approval::updateOrCreate(
                ['transaction_id' => $locked->id],
                [
                    'reviewer_id' => $reviewer->id,
                    'status' => 'rejected',
                    'notes' => $reason,
                    'reviewed_at' => now(),
                ]
            );

            AuditService::log(
                'transaction_rejected',
                $locked,
                $old,
                ['status' => 'rejected'],
                $reason,
                $reviewer->id
            );

            return $locked->fresh();
        });
    }

    public function cancel(Transaction $tx, User $user, string $reason): Transaction
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan pembatalan wajib diisi.']);
        }

        return DB::transaction(function () use ($tx, $user, $reason) {
            $locked = Transaction::lockForUpdate()->findOrFail($tx->id);

            if ($locked->status === 'cancelled') {
                throw ValidationException::withMessages(['status' => 'Transaksi sudah dibatalkan sebelumnya.']);
            }

            $old = ['status' => $locked->status];

            $locked->update([
                'status' => 'cancelled',
                'cancellation_reason' => $reason,
                'cancelled_by' => $user->id,
                'cancelled_at' => now(),
            ]);

            // Create reversing journal entry if original transaction had a journal entry
            $origEntry = $locked->journalEntries()->with('lines')->first();
            if ($origEntry) {
                $revEntry = JournalEntry::create([
                    'transaction_id' => $locked->id,
                    'entry_number' => 'JRN-REV-' . $locked->id . '-' . now()->format('His'),
                    'entry_date' => now()->toDateString(),
                    'description' => "Jurnal balik pembatalan {$locked->transaction_number}: {$reason}",
                    'created_by' => $user->id,
                    'is_demo' => $locked->is_demo,
                ]);

                foreach ($origEntry->lines as $line) {
                    JournalLine::create([
                        'journal_entry_id' => $revEntry->id,
                        'chart_of_account_id' => $line->chart_of_account_id,
                        'debit' => $line->credit,
                        'credit' => $line->debit,
                        'memo' => "Pembalikan {$locked->transaction_number}",
                    ]);
                }
            }

            AuditService::log(
                'transaction_cancelled',
                $locked,
                $old,
                ['status' => 'cancelled', 'cancellation_reason' => $reason],
                $reason,
                $user->id
            );

            return $locked->fresh();
        });
    }

    public function storeAttachment(Transaction $tx, UploadedFile $file, User $user): TransactionAttachment
    {
        $path = $file->store('attachments/' . now()->format('Y/m'), 'public');

        return TransactionAttachment::create([
            'transaction_id' => $tx->id,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize() ?? 0,
            'uploaded_by' => $user->id,
        ]);
    }

    protected function createJournalForTransaction(Transaction $tx, User $user): void
    {
        $accountCoaId = $tx->account?->chart_of_account_id
            ?? ChartOfAccount::where('code', $tx->account?->type === 'bank' ? '1102' : '1101')->value('id');

        if (! $accountCoaId) {
            return;
        }

        $entry = JournalEntry::create([
            'transaction_id' => $tx->id,
            'entry_number' => 'JRN-' . $tx->transaction_number,
            'entry_date' => $tx->transaction_date->toDateString(),
            'description' => $tx->description ?: ($tx->counterparty ?: $tx->transaction_number),
            'created_by' => $user->id,
            'is_demo' => $tx->is_demo,
        ]);

        if ($tx->type === 'income') {
            $revCoaId = $tx->category?->chart_of_account_id ?? ChartOfAccount::where('code', '4199')->value('id');
            if ($revCoaId) {
                JournalLine::create(['journal_entry_id' => $entry->id, 'chart_of_account_id' => $accountCoaId, 'debit' => $tx->amount, 'credit' => 0]);
                JournalLine::create(['journal_entry_id' => $entry->id, 'chart_of_account_id' => $revCoaId, 'debit' => 0, 'credit' => $tx->amount]);
            }
        } elseif ($tx->type === 'expense') {
            $expCoaId = $tx->category?->chart_of_account_id ?? ChartOfAccount::where('code', '6299')->value('id');
            if ($expCoaId) {
                JournalLine::create(['journal_entry_id' => $entry->id, 'chart_of_account_id' => $expCoaId, 'debit' => $tx->amount, 'credit' => 0]);
                JournalLine::create(['journal_entry_id' => $entry->id, 'chart_of_account_id' => $accountCoaId, 'debit' => 0, 'credit' => $tx->amount]);
            }
        } elseif ($tx->type === 'transfer' && $tx->destinationAccount) {
            $destCoaId = $tx->destinationAccount->chart_of_account_id
                ?? ChartOfAccount::where('code', $tx->destinationAccount->type === 'bank' ? '1102' : '1101')->value('id');
            if ($destCoaId) {
                JournalLine::create(['journal_entry_id' => $entry->id, 'chart_of_account_id' => $destCoaId, 'debit' => $tx->amount, 'credit' => 0]);
                JournalLine::create(['journal_entry_id' => $entry->id, 'chart_of_account_id' => $accountCoaId, 'debit' => 0, 'credit' => $tx->amount]);
            }
        }
    }
}
