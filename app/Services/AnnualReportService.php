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
                $this->balanceSheet($from, $to, $opening),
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

    private function priorRange(string $from, string $to): array
    {
        return [Carbon::parse($from)->subYear()->toDateString(), Carbon::parse($to)->subYear()->toDateString()];
    }

    private function periodLabel(string $from, string $to): string
    {
        return Carbon::parse($from)->format('d M Y') . ' – ' . Carbon::parse($to)->format('d M Y');
    }

    private function incomeData(string $from, string $to): array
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

        $map = fn ($rows) => $rows->mapWithKeys(fn ($r) => [$r->code => ['name' => $r->name, 'net' => round((float) $r->net, 2)]])->all();

        return [
            'revenue' => $map((clone $base)->where('a.type', 'revenue')->selectRaw('a.code, a.name, SUM(l.credit) - SUM(l.debit) AS net')->get()),
            'expenses' => $map((clone $base)->where('a.type', 'expense')->selectRaw('a.code, a.name, SUM(l.debit) - SUM(l.credit) AS net')->get()),
        ];
    }

    private function incomeStatement(string $from, string $to): array
    {
        [$pf, $pt] = $this->priorRange($from, $to);
        $cur = $this->incomeData($from, $to);
        $prev = $this->incomeData($pf, $pt);

        $sum = fn ($a) => round(array_sum(array_column($a, 'net')), 2);
        $rev = $sum($cur['revenue']);
        $exp = $sum($cur['expenses']);
        $net = round($rev - $exp, 2);
        $prevRev = $sum($prev['revenue']);
        $prevExp = $sum($prev['expenses']);

        $dr = fn (string $scope) => [
            ['s' => $scope, 'f' => $from, 't' => $to, 'm' => 'period'],
            ['s' => $scope, 'f' => $pf, 't' => $pt, 'm' => 'period'],
        ];

        $rows = [];
        foreach (['revenue' => 'Revenue', 'expenses' => 'Expenses'] as $k => $heading) {
            $rows[] = ['label' => $heading, 'values' => [null, null], 'type' => 'section'];
            $codes = collect(array_keys($cur[$k]))->merge(array_keys($prev[$k]))->unique()->sort()->values();
            foreach ($codes as $code) {
                $name = ($cur[$k][$code] ?? $prev[$k][$code])['name'];
                $rows[] = ['label' => "{$code}  {$name}", 'values' => [$cur[$k][$code]['net'] ?? 0.0, $prev[$k][$code]['net'] ?? 0.0], 'type' => 'line', 'drill' => $dr("account:{$code}")];
            }
            $rows[] = ['label' => 'Total ' . strtolower($heading), 'values' => $k === 'revenue' ? [$rev, $prevRev] : [$exp, $prevExp], 'type' => 'subtotal', 'drill' => $dr($k === 'revenue' ? 'type:revenue' : 'type:expense')];
        }
        $rows[] = ['label' => 'Net profit / (loss)', 'values' => [$net, round($prevRev - $prevExp, 2)], 'type' => 'total', 'drill' => $dr('profit')];

        return [
            'key' => 'income', 'title' => 'Income Statement (Profit & Loss)',
            'subtitle' => $this->range($from, $to) . ' (compared with the same period one year earlier)',
            'columns' => [$this->periodLabel($from, $to), $this->periodLabel($pf, $pt)],
            'rows' => $rows, 'check' => null,
            'totals' => ['revenue' => $rev, 'expenses' => $exp, 'net' => $net],
        ];
    }

    private function balanceSheet(string $from, string $to, string $opening): array
    {
        $end = $this->bsBalances($to);
        $start = $this->bsBalances($opening);

        $priorFrom = min(Carbon::parse($from)->subYear()->toDateString(), $opening);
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
                    'drill' => [
                        ['s' => "account:{$code}", 'f' => $from, 't' => $to, 'm' => 'balance'],
                        ['s' => "account:{$code}", 'f' => $priorFrom, 't' => $opening, 'm' => 'balance'],
                    ],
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

    private function cashFlowRows(array $cf): array
    {
        $rows = [];
        $add = function ($label, $val = null, $type = 'line') use (&$rows) {
            $rows[] = ['label' => $label, 'value' => $val, 'type' => $type];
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

        return $rows;
    }

    private function cashFlowStatement(string $from, string $to): array
    {
        [$pf, $pt] = $this->priorRange($from, $to);
        $cf = $this->cashFlow->build($from, $to);
        $cur = $this->cashFlowRows($cf);
        $prev = $this->cashFlowRows($this->cashFlow->build($pf, $pt));

        // Line items differ between years, so merge by label and keep section order.
        $rows = [];
        $prevByLabel = [];
        foreach ($prev as $r) $prevByLabel[$r['type'] . '|' . $r['label']] = $r['value'];

        $curKeys = [];
        foreach ($cur as $r) {
            $key = $r['type'] . '|' . $r['label'];
            $curKeys[$key] = true;
            $rows[] = ['label' => $r['label'], 'values' => [$r['value'], $r['type'] === 'section' ? null : ($prevByLabel[$key] ?? 0.0)], 'type' => $r['type']];
        }
        // Prior-only lines are inserted just before the subtotal that closes their section.
        foreach ($prev as $r) {
            $key = $r['type'] . '|' . $r['label'];
            if (isset($curKeys[$key]) || $r['type'] !== 'line') continue;
            if (in_array($r['label'], ['Net profit / (loss)', 'Cash at beginning of period'], true)) continue;
            $pos = $this->sectionEnd($rows, $prev, $r);
            array_splice($rows, $pos, 0, [['label' => $r['label'], 'values' => [0.0, $r['value']], 'type' => 'line']]);
        }

        return [
            'key' => 'cashflow', 'title' => 'Cash Flow Statement',
            'subtitle' => $this->range($from, $to) . ' (compared with the same period one year earlier)',
            'columns' => [$this->periodLabel($from, $to), $this->periodLabel($pf, $pt)],
            'rows' => $rows,
            'check' => ['ok' => $cf['reconciled'], 'message' => $cf['reconciled']
                ? 'Reconciled: opening cash plus net change equals closing cash.'
                : 'Does not reconcile to cash balances; check entries in the period.'],
        ];
    }

    /** Index in $rows of the subtotal closing the section that $item belongs to in $prev. */
    private function sectionEnd(array $rows, array $prev, array $item): int
    {
        $section = null;
        foreach ($prev as $r) {
            if ($r['type'] === 'section') $section = $r['label'];
            if ($r === $item) break;
        }
        $closing = ['Operating activities' => 'Net cash from operating activities', 'Investing activities' => 'Net cash from investing activities', 'Financing activities' => 'Net cash from financing activities'][$section] ?? null;
        foreach ($rows as $i => $r) {
            if ($r['label'] === $closing) return $i;
        }

        return count($rows);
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
