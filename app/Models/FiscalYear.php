<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FiscalYear extends Model
{
    protected $fillable = [
        'name', 'start_date', 'end_date', 'status', 'closed_at', 'closed_by',
        'closing_entry_id', 'net_profit', 'reopened_at',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date'   => 'date',
        'closed_at'  => 'datetime',
    ];

    public function periods(): HasMany
    {
        return $this->hasMany(AccountingPeriod::class)->orderBy('number');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }

    /**
     * Create a fiscal year with one period per calendar month.
     */
    public static function createWithPeriods(string $name, \DateTimeInterface|string $start, \DateTimeInterface|string $end): self
    {
        $start = \Carbon\Carbon::parse($start)->startOfDay();
        $end   = \Carbon\Carbon::parse($end)->endOfDay();

        return \DB::transaction(function () use ($name, $start, $end) {
            $year = static::create([
                'name'       => $name,
                'start_date' => $start->toDateString(),
                'end_date'   => $end->toDateString(),
            ]);

            $cursor = $start->copy();
            $n = 1;
            while ($cursor->lte($end)) {
                $periodEnd = $cursor->copy()->endOfMonth();
                if ($periodEnd->gt($end)) $periodEnd = $end->copy();

                $year->periods()->create([
                    'name'       => $cursor->format('M Y'),
                    'number'     => $n++,
                    'start_date' => $cursor->toDateString(),
                    'end_date'   => $periodEnd->toDateString(),
                ]);

                $cursor = $periodEnd->copy()->addDay()->startOfDay();
            }

            return $year;
        });
    }
}
