<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CapitalRecord extends Model
{
    protected $fillable = [
        'record_date',
        'type',
        'source',
        'amount',
        'unit_id',
        'account_id',
        'notes',
        'created_by',
        'is_demo',
    ];

    protected function casts(): array
    {
        return [
            'record_date' => 'date',
            'amount' => 'decimal:2',
            'is_demo' => 'boolean',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
