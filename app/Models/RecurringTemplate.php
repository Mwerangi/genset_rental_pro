<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class RecurringTemplate extends Model
{
    protected $fillable = [
        'name', 'kind', 'frequency', 'next_run_date', 'end_date', 'runs_remaining', 'auto_reverse',
        'lines', 'total_amount', 'amortized', 'is_active', 'last_run_date', 'notes',
    ];

    protected $casts = [
        'next_run_date' => 'date',
        'end_date'      => 'date',
        'last_run_date' => 'date',
        'lines'         => 'array',
        'auto_reverse'  => 'boolean',
        'is_active'     => 'boolean',
        'total_amount'  => 'decimal:2',
        'amortized'     => 'decimal:2',
    ];

    public const KINDS = ['recurring' => 'Recurring', 'accrual' => 'Accrual', 'prepayment' => 'Prepayment'];

    public function runs()
    {
        return $this->hasMany(RecurringRun::class)->orderByDesc('run_date');
    }

    public function isFinished(): bool
    {
        return $this->runs_remaining === 0
            || ($this->end_date && $this->next_run_date->gt($this->end_date));
    }

    public function advance(): Carbon
    {
        $d    = $this->next_run_date->copy();
        $months = ['monthly' => 1, 'quarterly' => 3, 'yearly' => 12][$this->frequency] ?? 1;
        $next = $d->copy()->addMonthsNoOverflow($months);

        return $d->isLastOfMonth() ? $next->endOfMonth() : $next;
    }

    public function monthlyAmount(): float
    {
        return (float) collect($this->lines)->sum('debit');
    }
}
