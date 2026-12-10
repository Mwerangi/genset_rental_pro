<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Bundles the four annual financial statements for a date range into one generic structure.
 * Each statement: key, title, columns[], rows[] (label, values[], type) and an optional check.
 * Row types: section, line, subtotal, total, note.
 */
class AnnualReportService
{
    public function __construct(
        private CashFlowService $cashFlow,
        private EquityStatementService $equity,
    ) {}

    public function build(string $from, string $to): array
    {
        $profit = $this->incomeStatement($from, $to);
        $opening = Carbon::parse($from)->subDay()->toDateString();

        return [
            'from' => $from,
            'to' => $to,
            'statements' => [
                $profit,
                $this->balanceSheet($to, $opening),
                $this->cashFlowStatement($from, $to),
                $this->equityStatement($from, $to),
            ],
            'summary' => [
                'Total revenue' => $profit['totals']['revenue'],
                'Total expenses' => $profit['totals']['expenses'],
                'Net profit / (loss)' => $profit['totals']['net'],
            ],
        ];
    }

    private function incomeStatement(string $from, string $to): array
    {
        $base = DB::table('journal_entry_lines as l')
            ->join('journal_entries as je', 'je.id', '=', 'l.journal_entry_id')
            ->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->where('je.status', 'posted')
            ->where(fn ($q) => $q->whereNull('je.source_type')->orWhere('je.source_type', '!=', 'year_end_close'))
            ->whereDate('je.entry_date', '>=', $from)
            ->whereDate('je.entry_date', '<=', $to)
            ->groupBy('a.id', 'a.code', 'a.name')
            ->orderBy('a.code');

        $revenue = (clone $base)->where('a.type', 'revenue')
            ->selectRaw('a.code, a.name, SUM(l.credit) - SUM(l.debit) AS net')->get();
        $expenses = (clone $base)->where('a.type', 'expense')
            ->selectRaw('a.code, a.name, SUM(l.debit) - SUM(l.credit) AS net')->get();

        $rev = round($revenue->sum('net'), 2);
        $exp = round($expenses->sum('net'), 2);
        $net = round($rev - $exp, 2);

        $rows = [['label' => 'Revenue', 'values' => [null], 'type' => 'section']];
        foreach ($revenue as $r) {
            $rows[] = ['label' => "{$r->code}  {$r->name}", 'values' => [(float) $r->net], 'type' => 'line'];
        }
        $rows[] = ['label' => 'Total revenue', 'values' => [$rev], 'type' => 'subtotal'];
        $rows[] = ['label' => 'Expenses', 'values' => [null], 'type' => 'section'];
        foreach ($expenses as $r) {
            $rows[] = ['label' => "{$r->code}  {$r->name}", 'values' => [(float) $r->net], 'type' => 'line'];
        }
        $rows[] = ['label' => 'Total expenses', 'values' => [$exp], 'type' => 'subtotal'];
        $rows[] = ['label' => 'Net profit / (loss)', 'values' => [$net], 'type' => 'total'];

        return [
            'key' => 'income', 'title' => 'Income Statement (Profit & Loss)',
            'subtitle' => $this->range($from, $to),
            'columns' => ['Amount (TZS)'], 'rows' => $rows, 'check' => null,
            'totals' => ['revenue' => $rev, 'expenses' => $exp, 'net' => $net],
        ];
    }

    private function balanceSheet(string $to, string $opening): array
    {
        $end = $this->bsBalances($to);
        $start = $this->bsBalances($opening);

        $rows = [];
        $totals = ['end' => [], 'start' => []];
        $groups = ['asset' => 'Assets', 'liability' => 'Liabilities', 'equity' => 'Equity'];

        foreach ($groups as $type => $heading) {
            $rows[] = ['label' => $heading, 'values' => [null, null], 'type' => 'section'];
            $codes = collect(array_keys($end[$type] ?? []))->merge(array_keys($start[$type] ?? []))->unique()->sort()->values();
            foreach ($codes as $code) {
                $e = $end[$type][$code] ?? null;
                $s = $start[$type][$code] ?? null;
                $rows[] = [
                    'label' => "{$code}  " . ($e['name'] ?? $s['name']),
                    'values' => [$e['balance'] ?? 0.0, $s['balance'] ?? 0.0],
                    'type' => 'line',
                ];
            }
            if ($type === 'equity') {
                $rows[] = ['label' => 'Retained earnings (current & prior profit)', 'values' => [$end['re'], $start['re']], 'type' => 'line'];
            }
            $te = round(array_sum(array_column($end[$type] ?? [], 'balance')) + ($type === 'equity' ? $end['re'] : 0), 2);
            $ts = round(array_sum(array_column($start[$type] ?? [], 'balance')) + ($type === 'equity' ? $start['re'] : 0), 2);
            $totals['end'][$type] = $te;
            $totals['start'][$type] = $ts;
            $rows[] = ['label' => "Total {$heading}", 'values' => [$te, $ts], 'type' => 'subtotal'];
        }

        $le = round($totals['end']['liability'] + $totals['end']['equity'], 2);
        $ls = round($totals['start']['liability'] + $totals['start']['equity'], 2);
        $rows[] = ['label' => 'Total Liabilities & Equity', 'values' => [$le, $ls], 'type' => 'total'];

        $balanced = abs($totals['end']['asset'] - $le) < 0.01;

        return [
            'key' => 'balance', 'title' => 'Balance Sheet',
            'subtitle' => 'As at ' . Carbon::parse($to)->format('d M Y') . ' (comparative: ' . Carbon::parse($opening)->format('d M Y') . ')',
            'columns' => [Carbon::parse($to)->format('d M Y'), Carbon::parse($opening)->format('d M Y')],
            'rows' => $rows,
            'check' => ['ok' => $balanced, 'message' => $balanced
                ? 'Balanced: total assets equal total liabilities and equity.'
                : 'Not balanced: assets and liabilities + equity differ by ' . number_format(abs($totals['end']['asset'] - $le), 2) . '.'],
        ];
    }

    /** Balances (natural sign) per account at a date, plus retained earnings from revenue/expense. */
    private function bsBalances(string $asAt): array
    {
        $rows = DB::table('journal_entry_lines as l')
            ->join('journal_entries as je', 'je.id', '=', 'l.journal_entry_id')
            ->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->where('je.status', 'posted')
            ->whereDate('je.entry_date', '<=', $asAt)
            ->whereIn('a.type', ['asset', 'liability', 'equity', 'revenue', 'expense'])
            ->groupBy('a.code', 'a.name', 'a.type', 'a.normal_balance')
            ->selectRaw('a.code, a.name, a.type, a.normal_balance, SUM(l.debit) AS d, SUM(l.credit) AS c')
            ->get();

        $out = ['asset' => [], 'liability' => [], 'equity' => [], 're' => 0.0];
        foreach ($rows as $r) {
            if ($r->type === 'revenue') { $out['re'] += $r->c - $r->d; continue; }
            if ($r->type === 'expense') { $out['re'] -= $r->d - $r->c; continue; }
            $bal = round($r->normal_balance === 'debit' ? $r->d - $r->c : $r->c - $r->d, 2);
            if ($bal == 0.0) continue;
            $out[$r->type][$r->code] = ['name' => $r->name, 'balance' => $bal];
        }
        $out['re'] = round($out['re'], 2);

        return $out;
    }

    private function cashFlowStatement(string $from, string $to): array
    {
        $cf = $this->cashFlow->build($from, $to);
        $rows = [];
        $add = function ($label, $val = null, $type = 'line') use (&$rows) {
            $rows[] = ['label' => $label, 'values' => [$val], 'type' => $type];
        };

        $add('Operating activities', null, 'section');
        $add('Net profit / (loss)', $cf['net_profit']);
        foreach ($cf['depreciation'] as $i) $add('Add back: ' . $i['name'], $i['amount']);
        foreach ($cf['working_capital'] as $i) $add($i['name'], $i['amount']);
        $add('Net cash from operating activities', $cf['operating'], 'subtotal');
        $add('Investing activities', null, 'section');
        foreach ($cf['investing_items'] as $i) $add($i['name'], $i['amount']);
        $add('Net cash from investing activities', $cf['investing'], 'subtotal');
        $add('Financing activities', null, 'section');
        foreach ($cf['financing_items'] as $i) $add($i['name'], $i['amount']);
        $add('Net cash from financing activities', $cf['financing'], 'subtotal');
        $add('Net increase / (decrease) in cash', $cf['net_change'], 'subtotal');
        $add('Cash at beginning of period', $cf['opening_cash']);
        $add('Cash at end of period', $cf['closing_cash'], 'total');

        return [
            'key' => 'cashflow', 'title' => 'Cash Flow Statement',
            'subtitle' => $this->range($from, $to),
            'columns' => ['Amount (TZS)'], 'rows' => $rows,
            'check' => ['ok' => $cf['reconciled'], 'message' => $cf['reconciled']
                ? 'Reconciled: opening cash plus net change equals closing cash.'
                : 'Does not reconcile to cash balances; check entries in the period.'],
        ];
    }

    private function equityStatement(string $from, string $to): array
    {
        $eq = $this->equity->build($from, $to);
        $rows = [];
        foreach ($eq['rows'] as $r) {
            $rows[] = [
                'label' => $r['label'],
                'values' => [$r['capital'], $r['drawings'], $r['re'], round($r['capital'] + $r['drawings'] + $r['re'], 2)],
                'type' => ! empty($r['strong']) ? 'subtotal' : 'line',
            ];
        }

        return [
            'key' => 'equity', 'title' => 'Statement of Changes in Equity',
            'subtitle' => $this->range($from, $to),
            'columns' => ["Owner's Capital", 'Drawings', 'Retained Earnings', 'Total Equity'],
            'rows' => $rows,
            'check' => ['ok' => $eq['reconciled'], 'message' => $eq['reconciled']
                ? 'Reconciles to the ledger.' : 'Does not reconcile to the ledger.'],
        ];
    }

    private function range(string $from, string $to): string
    {
        return 'For the period ' . Carbon::parse($from)->format('d M Y') . ' to ' . Carbon::parse($to)->format('d M Y');
    }
}
