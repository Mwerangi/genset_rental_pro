<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Statement of Changes in Equity from posted journal lines.
 *
 * Columns: Owner's Capital (3100), Owner's Drawings (3300, shown negative) and
 * Retained Earnings (3200 plus revenue/expense not yet closed to it).
 * Year-end-close entries only move profit between columns' components, so they are
 * left out of the period movements; they are still part of opening/closing balances.
 */
class EquityStatementService
{
    public function build(string $from, string $to): array
    {
        $opening = $this->balances(fn ($q) => $q->whereDate('je.entry_date', '<', $from));
        $closing = $this->balances(fn ($q) => $q->whereDate('je.entry_date', '<=', $to));

        $move = $this->balances(fn ($q) => $q
            ->whereDate('je.entry_date', '>=', $from)
            ->whereDate('je.entry_date', '<=', $to)
            ->where(fn ($w) => $w->whereNull('je.source_type')->orWhere('je.source_type', '!=', 'year_end_close')));

        $netProfit = $move['profit'];

        $rows = [
            ['label' => 'Opening balance', 'capital' => $opening['capital'], 'drawings' => $opening['drawings'], 're' => $opening['re'], 'strong' => true],
            ['label' => 'Capital contributed', 'capital' => max(0, $move['capital']), 'drawings' => 0, 're' => 0],
            ['label' => 'Capital withdrawn', 'capital' => min(0, $move['capital']), 'drawings' => 0, 're' => 0],
            ['label' => 'Owner drawings', 'capital' => 0, 'drawings' => $move['drawings'], 're' => 0],
            ['label' => 'Net profit / (loss) for the period', 'capital' => 0, 'drawings' => 0, 're' => $netProfit],
            ['label' => 'Other adjustments to retained earnings', 'capital' => 0, 'drawings' => 0, 're' => round($move['re'] - $move['profit'], 2)],
        ];
        $rows = array_values(array_filter($rows, fn ($r) => ! empty($r['strong']) || $r['capital'] != 0 || $r['drawings'] != 0 || $r['re'] != 0));

        $sum = fn ($k) => round(array_sum(array_column($rows, $k)), 2);
        $rows[] = ['label' => 'Closing balance', 'capital' => $sum('capital'), 'drawings' => $sum('drawings'), 're' => $sum('re'), 'strong' => true];

        $closingTotal = round($closing['capital'] + $closing['drawings'] + $closing['re'], 2);
        $computedTotal = round($sum('capital') + $sum('drawings') + $sum('re'), 2);

        return [
            'rows'       => $rows,
            'net_profit' => $netProfit,
            'total'      => $closingTotal,
            'reconciled' => abs($closingTotal - $computedTotal) < 0.01,
        ];
    }

    /** Equity balances (credit-positive) with the filter applied to the journal query. */
    private function balances(callable $filter): array
    {
        $q = DB::table('journal_entry_lines as l')
            ->join('journal_entries as je', 'je.id', '=', 'l.journal_entry_id')
            ->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->where('je.status', 'posted')
            ->whereIn('a.type', ['equity', 'revenue', 'expense']);
        $filter($q);

        $out = ['capital' => 0.0, 'drawings' => 0.0, 're' => 0.0, 'profit' => 0.0];
        foreach ($q->groupBy('a.code', 'a.type')->selectRaw('a.code, a.type, SUM(l.credit) - SUM(l.debit) AS net')->get() as $r) {
            $net = round((float) $r->net, 2);
            if ($r->type !== 'equity') { $out['profit'] += $net; $out['re'] += $net; continue; }
            match ($r->code) {
                '3100'  => $out['capital'] += $net,
                '3300'  => $out['drawings'] += $net,
                default => $out['re'] += $net,
            };
        }

        return array_map(fn ($v) => round($v, 2), $out);
    }
}
