<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    protected $fillable = [
        'code',
        'name',
        'type',
        'bank_name',
        'account_number',
        'account_holder',
        'unit_id',
        'chart_of_account_id',
        'opening_balance',
        'minimum_balance',
        'is_active',
        'is_demo',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'minimum_balance' => 'decimal:2',
            'is_active' => 'boolean',
            'is_demo' => 'boolean',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function chartOfAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'account_id');
    }

    public function incomingTransfers(): HasMany
    {
        return $this->hasMany(Transaction::class, 'destination_account_id');
    }

    public function reconciliations(): HasMany
    {
        return $this->hasMany(AccountReconciliation::class);
    }

    /**
     * Compute real-time balance from opening_balance + approved inflows - approved outflows.
     * Transfers reduce source account_id and add to destination_account_id.
     */
    public function getCurrentBalanceAttribute(): float
    {
        $inflow = (float) $this->transactions()
            ->where('status', 'approved')
            ->where('type', 'income')
            ->sum('amount');

        $transferIn = (float) $this->incomingTransfers()
            ->where('status', 'approved')
            ->where('type', 'transfer')
            ->sum('amount');

        $outflow = (float) $this->transactions()
            ->where('status', 'approved')
            ->whereIn('type', ['expense', 'transfer'])
            ->sum('amount');

        return round((float) $this->opening_balance + $inflow + $transferIn - $outflow, 2);
    }
}
