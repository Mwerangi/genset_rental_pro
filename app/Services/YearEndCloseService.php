<?php

namespace App\Services;

use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use Illuminate\Support\Facades\DB;

/**
 * Year-end closing: zeroes every revenue and expense account into
 * Retained Earnings (3200) with one posted entry dated on the last day of the year.
 */
class YearEndCloseService
{
    public const SOURCE = 'year_end_close';
    public const RETAINED_EARNINGS = '3200';

    /**
     * @return array{rows: \Illuminate\Support\Collection, revenue: float, expenses: float, net_profit: float}
     */
    public function preview(FiscalYear $year): array
    {
        $rows = DB::table('journal_entry_lines as l')
            ->join('journal_entries as je', 'je.id', '=', 'l.journal_entry_id')
            ->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->where('je.status', 'posted')
            ->where(fn ($q) => $q->whereNull('je.source_type')->orWhere('je.source_type', '!=', self::SOURCE))
            ->whereDate('je.entry_date', '>=', $year->start_date->toDateString())
            ->whereDate('je.entry_date', '<=', $year->end_date->toDateString())
            ->whereIn('a.type', ['revenue', 'expense'])
            ->groupBy('a.id', 'a.code', 'a.name', 'a.type')
            ->selectRaw('a.id, a.code, a.name, a.type, SUM(l.debit) as total_debit, SUM(l.credit) as total_credit')
            ->orderBy('a.code')
            ->get()
            ->map(function ($r) {
                // positive balance = credit side for revenue, debit side for expense
                $r->net = $r->type === 'revenue'
                    ? round($r->total_credit - $r->total_debit, 2)
                    : round($r->total_debit - $r->total_credit, 2);
                return $r;
            })
            ->filter(fn ($r) => $r->net != 0)
            ->values();

        $revenue  = (float) $rows->where('type', 'revenue')->sum('net');
        $expenses = (float) $rows->where('type', 'expense')->sum('net');

        return ['rows' => $rows, 'revenue' => $revenue, 'expenses' => $expenses, 'net_profit' => round($revenue - $expenses, 2)];
    }

    /** Reasons the year cannot be closed yet (empty = ready). */
    public function blockers(FiscalYear $year): array
    {
        $blockers = [];

        if ($year->isClosed()) {
            return ['This fiscal year is already closed.'];
        }
        if ($year->end_date->isFuture()) {
            $blockers[] = 'The fiscal year has not ended yet (ends ' . $year->end_date->format('d M Y') . ').';
        }

        $earlier = FiscalYear::where('status', 'open')->where('end_date', '<', $year->start_date)->orderBy('start_date')->first();
        if ($earlier) {
            $blockers[] = "Close {$earlier->name} first.";
        }

        $drafts = JournalEntry::where('status', 'draft')
            ->whereDate('entry_date', '>=', $year->start_date->toDateString())
            ->whereDate('entry_date', '<=', $year->end_date->toDateString())
            ->count();
        if ($drafts > 0) {
            $blockers[] = "{$drafts} draft journal " . ($drafts === 1 ? 'entry' : 'entries') . ' in the year must be posted or deleted.';
        }

        if (! Account::where('code', self::RETAINED_EARNINGS)->where('is_active', true)->exists()) {
            $blockers[] = 'Retained Earnings account (' . self::RETAINED_EARNINGS . ') is missing.';
        }

        return $blockers;
    }

    public function close(FiscalYear $year, ?int $userId = null): FiscalYear
    {
        $blockers = $this->blockers($year);
        if ($blockers) {
            throw new \RuntimeException(implode(' ', $blockers));
        }

        return DB::transaction(function () use ($year, $userId) {
            $p = $this->preview($year);
            $retained = Account::where('code', self::RETAINED_EARNINGS)->firstOrFail();
            $entryId = null;

            if ($p['rows']->isNotEmpty()) {
                $entry = AccountingPeriod::withoutLock(function () use ($year, $p, $retained, $userId) {
                    $je = JournalEntry::create([
                        'entry_date'  => $year->end_date->toDateString(),
                        'description' => "Year-end closing entries — {$year->name}",
                        'source_type' => self::SOURCE,
                        'source_id'   => $year->id,
                        'status'      => 'draft',
                        'created_by'  => $userId,
                    ]);

                    foreach ($p['rows'] as $r) {
                        // Revenue closes with a debit, expense with a credit
                        $closeWithDebit = $r->type === 'revenue' ? $r->net > 0 : $r->net < 0;
                        $amount = abs($r->net);
                        $je->lines()->create([
                            'account_id'  => $r->id,
                            'description' => "Close {$r->code} {$r->name}",
                            'debit'       => $closeWithDebit ? $amount : 0,
                            'credit'      => $closeWithDebit ? 0 : $amount,
                        ]);
                    }

                    $je->lines()->create([
                        'account_id'  => $retained->id,
                        'description' => ($p['net_profit'] >= 0 ? 'Net profit' : 'Net loss') . " for {$year->name}",
                        'debit'       => $p['net_profit'] < 0 ? abs($p['net_profit']) : 0,
                        'credit'      => $p['net_profit'] > 0 ? $p['net_profit'] : 0,
                    ]);

                    $je->post();
                    return $je;
                });
                $entryId = $entry->id;
            }

            $now = now();
            $year->periods()->where('status', 'open')->update(['status' => 'closed', 'closed_at' => $now, 'closed_by' => $userId]);
            $year->update([
                'status'           => 'closed',
                'closed_at'        => $now,
                'closed_by'        => $userId,
                'closing_entry_id' => $entryId,
                'net_profit'       => $p['net_profit'],
            ]);

            return $year->fresh();
        });
    }

    public function reopen(FiscalYear $year, ?int $userId = null): FiscalYear
    {
        if (! $year->isClosed()) {
            throw new \RuntimeException('This fiscal year is not closed.');
        }
        if (FiscalYear::where('status', 'closed')->where('start_date', '>', $year->end_date)->exists()) {
            throw new \RuntimeException('A later fiscal year is closed. Reopen the newest closed year first.');
        }

        return DB::transaction(function () use ($year, $userId) {
            $closing = $year->closing_entry_id ? JournalEntry::with('lines')->find($year->closing_entry_id) : null;

            if ($closing && ! $closing->is_reversed) {
                AccountingPeriod::withoutLock(function () use ($closing, $year, $userId) {
                    $rev = JournalEntry::create([
                        'entry_date'  => $year->end_date->toDateString(),
                        'description' => "Reversal of {$closing->entry_number}: fiscal year {$year->name} reopened",
                        'source_type' => self::SOURCE,
                        'source_id'   => $year->id,
                        'status'      => 'draft',
                        'created_by'  => $userId,
                    ]);
                    foreach ($closing->lines as $line) {
                        $rev->lines()->create([
                            'account_id'  => $line->account_id,
                            'description' => $line->description,
                            'debit'       => $line->credit,
                            'credit'      => $line->debit,
                        ]);
                    }
                    $rev->post();
                    $closing->update(['is_reversed' => true, 'reversed_by_id' => $rev->id]);
                });
            }

            $year->update([
                'status' => 'open', 'closed_at' => null, 'closed_by' => null,
                'closing_entry_id' => null, 'net_profit' => null, 'reopened_at' => now(),
            ]);

            return $year->fresh();
        });
    }
}
