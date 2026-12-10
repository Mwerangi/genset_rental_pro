<?php

namespace App\Models;

use App\Exceptions\PeriodClosedException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountingPeriod extends Model
{
    protected $fillable = [
        'fiscal_year_id', 'name', 'number', 'start_date', 'end_date', 'status',
        'closed_at', 'closed_by', 'reopened_at', 'reopened_by', 'reopen_reason',
    ];

    protected $casts = [
        'start_date'  => 'date',
        'end_date'    => 'date',
        'closed_at'   => 'datetime',
        'reopened_at' => 'datetime',
    ];

    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(FiscalYear::class);
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }

    private static int $bypass = 0;

    /**
     * Run internal system postings (year-end close/reopen) that must land in locked periods.
     */
    public static function withoutLock(callable $callback): mixed
    {
        static::$bypass++;
        try {
            return $callback();
        } finally {
            static::$bypass--;
        }
    }

    public static function forDate(\DateTimeInterface|string|null $date): ?self
    {
        $d = \Carbon\Carbon::parse($date ?? now())->toDateString();

        return static::whereDate('start_date', '<=', $d)->whereDate('end_date', '>=', $d)->first();
    }

    /**
     * Dates outside every defined period are unrestricted; a date inside a
     * closed period is rejected.
     */
    public static function assertOpen(\DateTimeInterface|string|null $date): void
    {
        if (static::$bypass > 0) return;

        $period = static::forDate($date);

        if ($period && $period->isClosed()) {
            throw new PeriodClosedException(
                "The accounting period {$period->name} is closed. Entries dated "
                . \Carbon\Carbon::parse($date ?? now())->format('d M Y')
                . ' cannot be created, posted or deleted. Reopen the period or use a date in an open period.'
            );
        }
    }

    /**
     * Posted journal activity within the period (for the periods overview).
     */
    public function postedTotals(): array
    {
        $row = JournalEntryLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
            ->where('journal_entries.status', 'posted')
            ->whereDate('journal_entries.entry_date', '>=', $this->start_date->toDateString())
            ->whereDate('journal_entries.entry_date', '<=', $this->end_date->toDateString())
            ->selectRaw('COUNT(DISTINCT journal_entries.id) as entries, COALESCE(SUM(journal_entry_lines.debit),0) as debit')
            ->first();

        return ['entries' => (int) $row->entries, 'debit' => (float) $row->debit];
    }

    public function draftCount(): int
    {
        return JournalEntry::where('status', 'draft')
            ->whereDate('entry_date', '>=', $this->start_date->toDateString())
            ->whereDate('entry_date', '<=', $this->end_date->toDateString())
            ->count();
    }
}
