<?php

namespace App\Services;

use App\Models\Account;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The journal lines behind a figure on a financial statement.
 *
 * Scopes: "account:{code}", "type:revenue", "type:expense", "profit" (revenue and expenses together).
 * Modes:  "period"  – only entries inside the range (income statement figures)
 *         "balance" – brought-forward balance before the range plus the range entries (balance sheet figures)
 */
class LedgerDrilldownService
{
    public function drill(string $scope, string $from, string $to, string $mode = 'period'): array
    {
        $account = null;
        $types = null;
        $title = '';

        if (str_starts_with($scope, 'account:')) {
            $account = Account::where('code', substr($scope, 8))->firstOrFail();
            $title = "{$account->code}  {$account->name}";
        } elseif (str_starts_with($scope, 'type:') && in_array(substr($scope, 5), ['revenue', 'expense'], true)) {
            $types = [substr($scope, 5)];
            $title = 'All ' . $types[0] . ' accounts';
        } elseif ($scope === 'profit') {
            $types = ['revenue', 'expense'];
            $title = 'Revenue and expenses (net profit)';
        } else {
            abort(404);
        }

        $base = fn () => DB::table('journal_entry_lines as l')
            ->join('journal_entries as je', 'je.id', '=', 'l.journal_entry_id')
            ->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->where('je.status', 'posted')
            ->when($account, fn ($q) => $q->where('a.id', $account->id))
            ->when($types, fn ($q) => $q->whereIn('a.type', $types));

        // The income statement never counts year-end closing entries
        $excludeClose = $mode === 'period' || $types !== null;
        if ($excludeClose) {
            $filter = fn ($q) => $q->where(fn ($w) => $w->whereNull('je.source_type')->orWhere('je.source_type', '!=', 'year_end_close'));
        } else {
            $filter = fn ($q) => $q;
        }

        $naturalDebit = $account ? $account->normal_balance === 'debit' : null;
        $sign = fn (float $d, float $c) => match (true) {
            $account !== null => $naturalDebit ? $d - $c : $c - $d,
            $scope === 'type:expense' => $d - $c,
            default => $c - $d, // revenue and profit are credit-positive
        };

        $opening = 0.0;
        if ($mode === 'balance' && $account) {
            $b = $filter($base())->whereDate('je.entry_date', '<', $from)->selectRaw('COALESCE(SUM(l.debit),0) d, COALESCE(SUM(l.credit),0) c')->first();
            $opening = round($sign((float) $b->d, (float) $b->c), 2);
        }

        $lines = $filter($base())
            ->whereDate('je.entry_date', '>=', $from)->whereDate('je.entry_date', '<=', $to)
            ->orderBy('je.entry_date')->orderBy('je.id')->orderBy('l.id')
            ->select('je.id as je_id', 'je.entry_number', 'je.entry_date', 'je.description as je_desc', 'je.source_type', 'je.is_reversed',
                'l.description as line_desc', 'l.debit', 'l.credit', 'a.code', 'a.name as account_name')
            ->get();

        $running = $opening;
        $debit = $credit = 0.0;
        $rows = [];
        foreach ($lines as $l) {
            $d = round((float) $l->debit, 2);
            $c = round((float) $l->credit, 2);
            $debit += $d;
            $credit += $c;
            $running += $sign($d, $c);
            $rows[] = [
                'date' => Carbon::parse($l->entry_date)->format('d M Y'),
                'entry' => $l->entry_number,
                'entry_id' => $l->je_id,
                'description' => trim($l->line_desc ?: $l->je_desc),
                'source' => $l->source_type ? str_replace('_', ' ', $l->source_type) : 'manual',
                'account' => $account ? null : "{$l->code} {$l->account_name}",
                'debit' => $d,
                'credit' => $c,
                'balance' => $account ? round($running, 2) : null,
            ];
        }

        $debit = round($debit, 2);
        $credit = round($credit, 2);
        $closing = round($opening + $sign($debit, $credit), 2);

        return [
            'scope' => $scope, 'title' => $title, 'mode' => $mode, 'from' => $from, 'to' => $to,
            'subtitle' => $mode === 'balance'
                ? 'Balance at ' . Carbon::parse($to)->format('d M Y') . ' = balance brought forward + entries from ' . Carbon::parse($from)->format('d M Y')
                : 'Entries from ' . Carbon::parse($from)->format('d M Y') . ' to ' . Carbon::parse($to)->format('d M Y'),
            'single' => $account !== null,
            'opening' => $mode === 'balance' && $account ? $opening : null,
            'rows' => $rows, 'debit' => $debit, 'credit' => $credit, 'closing' => $closing,
        ];
    }

    /** One drill per ledger account appearing in the income statement and balance sheet, for the exports. */
    public function appendix(array $report): array
    {
        $out = [];
        foreach ($report['statements'] as $st) {
            if (! in_array($st['key'], ['income', 'balance'], true)) {
                continue;
            }
            foreach ($st['rows'] as $r) {
                $d = $r['drill'][0] ?? null;
                if ($d && str_starts_with($d['s'], 'account:') && $r['type'] === 'line') {
                    $out[$st['key'] . $d['s']] = $this->drill($d['s'], $d['f'], $d['t'], $d['m']);
                }
            }
        }

        return array_values($out);
    }
}
