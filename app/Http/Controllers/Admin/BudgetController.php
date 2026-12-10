<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Budget;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BudgetController extends Controller
{
    private function accounts()
    {
        return Account::whereIn('type', ['revenue', 'expense'])->where('is_active', true)
            ->whereNotIn('code', ['4000', '5000', '5100', '5200', '5300'])->orderBy('code')->get();
    }

    /** Budget vs actual per account for months $m1..$m2 of $year. */
    public function index(Request $request)
    {
        $year = (int) $request->get('year', now()->year);
        $m1   = max(1, min(12, (int) $request->get('from_month', 1)));
        $m2   = max($m1, min(12, (int) $request->get('to_month', now()->month)));

        $budgets = Budget::where('year', $year)->whereBetween('month', [$m1, $m2])
            ->selectRaw('account_id, SUM(amount) AS total')->groupBy('account_id')->pluck('total', 'account_id');

        $actuals = DB::table('journal_entry_lines as l')
            ->join('journal_entries as je', 'je.id', '=', 'l.journal_entry_id')
            ->where('je.status', 'posted')
            ->where(fn ($q) => $q->whereNull('je.source_type')->orWhere('je.source_type', '!=', 'year_end_close'))
            ->whereDate('je.entry_date', '>=', sprintf('%04d-%02d-01', $year, $m1))
            ->whereDate('je.entry_date', '<=', date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $year, $m2))))
            ->groupBy('l.account_id')
            ->selectRaw('l.account_id, SUM(l.debit) AS dr, SUM(l.credit) AS cr')->get()->keyBy('account_id');

        $rows = ['revenue' => [], 'expense' => []];
        foreach ($this->accounts() as $a) {
            $budget = (float) ($budgets[$a->id] ?? 0);
            $act    = $actuals->get($a->id);
            $actual = $act ? ($a->type === 'revenue' ? $act->cr - $act->dr : $act->dr - $act->cr) : 0.0;
            if ($budget == 0.0 && round($actual, 2) == 0.0) continue;

            $variance = $a->type === 'revenue' ? $actual - $budget : $budget - $actual; // positive = favourable
            $rows[$a->type][] = [
                'account' => $a, 'budget' => $budget, 'actual' => round($actual, 2),
                'variance' => round($variance, 2), 'pct' => $budget != 0.0 ? round($actual / $budget * 100, 1) : null,
            ];
        }

        $sum = fn ($t, $k) => round(array_sum(array_column($rows[$t], $k)), 2);
        $totals = [
            'revenue' => ['budget' => $sum('revenue', 'budget'), 'actual' => $sum('revenue', 'actual')],
            'expense' => ['budget' => $sum('expense', 'budget'), 'actual' => $sum('expense', 'actual')],
        ];
        $totals['profit'] = [
            'budget' => $totals['revenue']['budget'] - $totals['expense']['budget'],
            'actual' => $totals['revenue']['actual'] - $totals['expense']['actual'],
        ];

        return view('admin.accounting.budgets.index', compact('rows', 'totals', 'year', 'm1', 'm2'));
    }

    public function edit(Request $request)
    {
        $year     = (int) $request->get('year', now()->year);
        $accounts = $this->accounts();
        $values   = Budget::where('year', $year)->get()->groupBy('account_id')
            ->map(fn ($g) => $g->pluck('amount', 'month'));

        return view('admin.accounting.budgets.edit', compact('year', 'accounts', 'values'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'year'            => 'required|integer|min:2000|max:2100',
            'budget'          => 'array',
            'budget.*.*'      => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($data) {
            foreach ($data['budget'] ?? [] as $accountId => $months) {
                foreach ($months as $month => $amount) {
                    if ($month < 1 || $month > 12) continue;
                    $key = ['year' => $data['year'], 'month' => (int) $month, 'account_id' => (int) $accountId];
                    if ($amount === null || $amount === '' || (float) $amount == 0.0) {
                        Budget::where($key)->delete();
                    } else {
                        Budget::updateOrCreate($key, ['amount' => $amount]);
                    }
                }
            }
        });

        return redirect()->route('admin.accounting.budgets.index', ['year' => $data['year'], 'to_month' => 12])->with('success', 'Budget saved.');
    }
}
