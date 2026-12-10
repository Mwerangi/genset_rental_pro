<?php

namespace App\Services;

use App\Exceptions\PeriodClosedException;
use App\Models\JournalEntry;
use App\Models\RecurringRun;
use App\Models\RecurringTemplate;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Posts due recurring entries, accruals and prepayment amortisation, then the
 * auto-reversals of accruals (dated the day after the accrual date).
 */
class RecurringEntryService
{
    /** @return array{posted:int, reversed:int, errors:string[]} */
    public function runDue(Carbon $upTo, ?int $userId = null): array
    {
        $posted = $reversed = 0;
        $errors = [];

        $templates = RecurringTemplate::where('is_active', true)->whereDate('next_run_date', '<=', $upTo->toDateString())->orderBy('next_run_date')->get();
        foreach ($templates as $t) {
            while ($t->is_active && ! $t->isFinished() && $t->next_run_date->lte($upTo)) {
                try {
                    $this->post($t, $userId);
                    $posted++;
                } catch (PeriodClosedException $e) {
                    $errors[] = "{$t->name} ({$t->next_run_date->format('d M Y')}): " . $e->getMessage();
                    break;
                } catch (\RuntimeException $e) {
                    $errors[] = "{$t->name}: " . $e->getMessage();
                    break;
                }
                $t->refresh();
            }
        }

        $due = RecurringRun::with(['journalEntry', 'template'])
            ->whereNull('reversal_entry_id')->whereNotNull('reversal_date')
            ->whereDate('reversal_date', '<=', $upTo->toDateString())->orderBy('reversal_date')->get();
        foreach ($due as $run) {
            try {
                $this->reverse($run, $userId);
                $reversed++;
            } catch (PeriodClosedException $e) {
                $errors[] = "Reversal of {$run->journalEntry?->entry_number} ({$run->reversal_date->format('d M Y')}): " . $e->getMessage();
            }
        }

        return compact('posted', 'reversed', 'errors');
    }

    private function post(RecurringTemplate $t, ?int $userId): void
    {
        $date  = $t->next_run_date->copy();
        $lines = $t->lines;

        if ($t->kind === 'prepayment') {
            $amount = $t->runs_remaining === 1
                ? round((float) $t->total_amount - (float) $t->amortized, 2)
                : round((float) $t->total_amount / max(1, $t->runs_remaining + $this->runsDone($t)), 2);
            $lines = array_map(fn ($l) => [
                'account_code' => $l['account_code'],
                'debit'        => ($l['debit'] ?? 0) > 0 ? $amount : 0,
                'credit'       => ($l['credit'] ?? 0) > 0 ? $amount : 0,
                'description'  => $l['description'] ?? null,
            ], $lines);
        }

        DB::transaction(function () use ($t, $date, $lines, $userId) {
            $je = app(JournalEntryService::class)->createAndPost(
                $t->name . ' — ' . $date->format('M Y'), 'recurring', $t->id, $lines, $date->toDateString(), $userId
            );
            if (! $je) {
                throw new \RuntimeException('Unbalanced lines or a missing/inactive account.');
            }

            RecurringRun::create([
                'recurring_template_id' => $t->id,
                'run_date'              => $date,
                'journal_entry_id'      => $je->id,
                'reversal_date'         => $t->auto_reverse ? $date->copy()->addDay() : null,
            ]);

            $t->amortized     = round((float) $t->amortized + (float) collect($lines)->sum('debit'), 2);
            $t->last_run_date = $date;
            $t->next_run_date = $t->advance();
            if ($t->runs_remaining !== null) $t->runs_remaining--;
            if ($t->isFinished()) $t->is_active = false;
            $t->save();
        });
    }

    private function runsDone(RecurringTemplate $t): int
    {
        return $t->runs()->count();
    }

    private function reverse(RecurringRun $run, ?int $userId): void
    {
        $orig  = $run->journalEntry;
        $lines = $orig->lines->map(fn ($l) => [
            'account_code' => $l->account->code,
            'debit'        => (float) $l->credit,
            'credit'       => (float) $l->debit,
            'description'  => $l->description,
        ])->all();

        DB::transaction(function () use ($run, $orig, $lines, $userId) {
            $rev = app(JournalEntryService::class)->createAndPost(
                'Auto-reversal of ' . $orig->entry_number, 'recurring', $run->recurring_template_id, $lines,
                $run->reversal_date->toDateString(), $userId
            );
            if (! $rev) throw new \RuntimeException('Could not post reversal.');

            $orig->forceFill(['is_reversed' => true, 'reversed_by_id' => $rev->id])->save();
            $run->update(['reversal_entry_id' => $rev->id]);
        });
    }
}
