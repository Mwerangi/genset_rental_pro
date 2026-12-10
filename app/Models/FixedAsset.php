<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class FixedAsset extends Model
{
    public const CATEGORIES = [
        'generator_fleet' => ['Generator Fleet', '1210'],
        'vehicle'         => ['Vehicle', '1220'],
    ];

    protected $fillable = [
        'asset_number', 'name', 'category', 'asset_account_code', 'acquisition_date', 'depreciation_start_date',
        'cost', 'salvage_value', 'useful_life_months', 'accumulated_depreciation', 'status', 'notes',
    ];

    protected $casts = [
        'acquisition_date'         => 'date',
        'depreciation_start_date'  => 'date',
        'cost'                     => 'decimal:2',
        'salvage_value'            => 'decimal:2',
        'accumulated_depreciation' => 'decimal:2',
    ];

    public function entries()
    {
        return $this->hasMany(DepreciationEntry::class)->orderBy('period_end');
    }

    public static function nextNumber(): string
    {
        return 'FA-' . str_pad((string) ((static::max('id') ?? 0) + 1), 4, '0', STR_PAD_LEFT);
    }

    public function getDepreciableAmountAttribute(): float
    {
        return max(0, (float) $this->cost - (float) $this->salvage_value);
    }

    public function getMonthlyDepreciationAttribute(): float
    {
        return round($this->depreciable_amount / max(1, $this->useful_life_months), 2);
    }

    public function getNetBookValueAttribute(): float
    {
        return (float) $this->cost - (float) $this->accumulated_depreciation;
    }

    public function getRemainingDepreciableAttribute(): float
    {
        return max(0, round($this->depreciable_amount - (float) $this->accumulated_depreciation, 2));
    }

    /** Straight-line charge for the month ending $periodEnd (final month takes the rounding remainder). */
    public function chargeFor(Carbon $periodEnd): float
    {
        if ($this->status !== 'active' || $periodEnd->lt($this->depreciation_start_date)) {
            return 0.0;
        }

        return min($this->monthly_depreciation, $this->remaining_depreciable);
    }

    /** Month-end dates still to be depreciated up to and including $upTo. */
    public function pendingMonths(Carbon $upTo): array
    {
        if ($this->status !== 'active') return [];

        $done   = $this->entries()->pluck('period_end')->map(fn ($d) => $d->toDateString())->all();
        $cursor = $this->depreciation_start_date->copy()->endOfMonth();
        $months = [];
        while ($cursor->lte($upTo)) {
            if (! in_array($cursor->toDateString(), $done, true)) $months[] = $cursor->copy();
            $cursor->addMonthNoOverflow()->endOfMonth();
        }

        return $months;
    }

    /** Remaining schedule (projection) from the first undepreciated month. */
    public function projectedSchedule(): array
    {
        $rows      = [];
        $remaining = $this->remaining_depreciable;
        $acc       = (float) $this->accumulated_depreciation;
        $cursor    = $this->depreciation_start_date->copy()->endOfMonth();
        $done      = $this->entries()->pluck('period_end')->map(fn ($d) => $d->toDateString())->all();

        while ($remaining > 0.004 && count($rows) < 600) {
            if (! in_array($cursor->toDateString(), $done, true)) {
                $amt        = min($this->monthly_depreciation, $remaining);
                $remaining  = round($remaining - $amt, 2);
                $acc       += $amt;
                $rows[]     = ['period_end' => $cursor->copy(), 'amount' => $amt, 'accumulated' => $acc, 'nbv' => (float) $this->cost - $acc];
            }
            $cursor->addMonthNoOverflow()->endOfMonth();
        }

        return $rows;
    }
}
