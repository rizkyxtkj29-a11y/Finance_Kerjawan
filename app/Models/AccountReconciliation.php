<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountReconciliation extends Model
{
    protected $fillable = [
        'account_id',
        'reconciled_date',
        'system_balance',
        'physical_balance',
        'difference',
        'notes',
        'reconciled_by',
    ];

    protected function casts(): array
    {
        return [
            'reconciled_date' => 'date',
            'system_balance' => 'decimal:2',
            'physical_balance' => 'decimal:2',
            'difference' => 'decimal:2',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function reconciler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reconciled_by');
    }
}
