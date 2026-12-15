<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Asset extends Model
{
    protected $fillable = [
        'code',
        'name',
        'category',
        'purchase_date',
        'acquisition_cost',
        'useful_life_years',
        'salvage_value',
        'depreciation_method',
        'location',
        'unit_id',
        'condition',
        'ownership_status',
        'document_path',
        'transaction_id',
        'is_demo',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'acquisition_cost' => 'decimal:2',
            'salvage_value' => 'decimal:2',
            'is_demo' => 'boolean',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function getAnnualDepreciationAttribute(): float
    {
        if ($this->depreciation_method === 'none' || $this->useful_life_years <= 0) {
            return 0.0;
        }

        $depreciable = max(0, (float) $this->acquisition_cost - (float) $this->salvage_value);

        return round($depreciable / $this->useful_life_years, 2);
    }

    public function getAccumulatedDepreciationAttribute(): float
    {
        if ($this->depreciation_method === 'none' || $this->useful_life_years <= 0) {
            return 0.0;
        }

        $yearsElapsed = min($this->useful_life_years, max(0, $this->purchase_date->diffInYears(now())));

        return round($this->annual_depreciation * $yearsElapsed, 2);
    }

    public function getBookValueAttribute(): float
    {
        return round(max((float) $this->salvage_value, (float) $this->acquisition_cost - $this->accumulated_depreciation), 2);
    }
}
