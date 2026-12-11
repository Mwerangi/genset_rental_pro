<?php

namespace App\Services;

use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\CustomerDeposit;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\SupplierPayment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Date-range listing reports (expenses, bank statement with allocations, sales).
 * Every report returns the same shape so the HTML, PDF and Excel outputs share one renderer:
 *   title, subtitle, columns[{label, num}], rows[][], totals[]|null, summaries[{title, columns, rows, totals}]
 * Numeric cells are floats (columns flagged `num`); everything else is text.
 */
class ListingReportService
{
    public const REPORTS = [
        'expenses'       => 'Expenses Report',
        'bank-statement' => 'Bank Statement Report',
        'sales'          => 'Sales Report',
    ];

    public function build(string $key, string $from, string $to, array $filters = []): array
    {
        return match ($key) {
            'expenses'       => $this->expenses($from, $to, $filters),
            'bank-statement' => $this->bankStatement($from, $to, $filters),
            'sales'          => $this->sales($from, $to, $filters),
        };
    }

    // ─── Expenses ─────────────────────────────────────────────────────

    private function ledgerLabel(Expense $e, string $fallback = '—'): string
    {
        return $e->account ? $e->account->code . ' ' . $e->account->name : ($e->category?->name ?? $fallback);
    }

    private function expenses(string $from, string $to, array $f): array
    {
        $query = Expense::with(['account', 'category', 'supplier', 'bankAccount'])
            ->whereBetween('expense_date', [$from, $to])
            ->orderBy('expense_date')->orderBy('id');
        if (($f['status'] ?? 'approved_posted') === 'approved_posted') {
            $query->whereIn('status', ['approved', 'posted']);
        }
        if (! empty($f['account_id'])) {
            $query->where('account_id', $f['account_id']);
        }
        $expenses = $query->get();

        $rows = $expenses->map(fn ($e) => [
            $e->expense_date?->format('d M Y'), $e->expense_number, $e->description,
            $this->ledgerLabel($e), $e->supplier?->name ?? '—', $e->bankAccount?->name ?? '—',
            $e->reference ?? '', (float) $e->amount, (float) $e->vat_amount, (float) $e->total_amount, ucfirst($e->status),
        ])->all();

        $sum = fn (Collection $c) => [(float) $c->sum('amount'), (float) $c->sum('vat_amount'), (float) $c->sum('total_amount')];

        $byCategory = $expenses->groupBy(fn ($e) => $this->ledgerLabel($e, 'Unassigned'))->sortKeys()
            ->map(fn ($g, $name) => array_merge([$name, (float) $g->count()], $sum($g)))->values()->all();
        $byMonth = $expenses->groupBy(fn ($e) => $e->expense_date->format('Y-m'))->sortKeys()
            ->map(fn ($g, $m) => array_merge([Carbon::parse($m . '-01')->format('M Y'), (float) $g->count()], $sum($g)))->values()->all();

        $sumCols = [['label' => 'Entries', 'num' => true, 'int' => true], ['label' => 'Amount', 'num' => true], ['label' => 'VAT', 'num' => true], ['label' => 'Total', 'num' => true]];
        $total = array_merge([(float) $expenses->count()], $sum($expenses));

        return [
            'key' => 'expenses', 'title' => 'Expenses Report',
            'subtitle' => $this->period($from, $to) . (($f['status'] ?? 'approved_posted') === 'all' ? ' · all statuses' : ' · approved & posted'),
            'currency' => 'TZS',
            'columns' => [
                ['label' => 'Date'], ['label' => 'Expense #'], ['label' => 'Description'], ['label' => 'Ledger Account'], ['label' => 'Supplier'],
                ['label' => 'Paid From'], ['label' => 'Reference'], ['label' => 'Amount', 'num' => true], ['label' => 'VAT', 'num' => true],
                ['label' => 'Total', 'num' => true], ['label' => 'Status'],
            ],
            'rows' => $rows,
            'totals' => ['TOTAL', '', '', '', '', '', '', ...$sum($expenses), ''],
            'kpis' => ['Entries' => (string) $expenses->count(), 'Total expenses' => 'TZS ' . number_format($expenses->sum('total_amount'), 2)],
            'summaries' => [
                ['title' => 'By ledger account', 'columns' => array_merge([['label' => 'Ledger Account']], $sumCols), 'rows' => $byCategory, 'totals' => array_merge(['TOTAL'], $total)],
                ['title' => 'By month', 'columns' => array_merge([['label' => 'Month']], $sumCols), 'rows' => $byMonth, 'totals' => array_merge(['TOTAL'], $total)],
            ],
        ];
    }

    // ─── Bank statement with allocations ──────────────────────────────

    private function bankStatement(string $from, string $to, array $f): array
    {
        $bank = ! empty($f['bank_account_id']) ? BankAccount::find($f['bank_account_id']) : null;

        $txs = BankTransaction::with(['bankStatement.bankAccount', 'contraAccount', 'allocations.expense', 'allocations.invoicePayment.invoice.client', 'allocations.customerDeposit'])
            ->whereBetween('transaction_date', [$from, $to])
            ->when($bank, fn ($q) => $q->whereHas('bankStatement', fn ($s) => $s->where('bank_account_id', $bank->id)))
            ->orderBy('transaction_date')->orderBy('id')->get();

        $txs->loadMorph('reconciledPaymentModel', [
            InvoicePayment::class  => ['invoice.client'],
            SupplierPayment::class => ['supplier'],
            Expense::class         => [],
            CustomerDeposit::class => [],
        ]);

        $rows = [];
        $detail = [];
        $byKind = [];
        foreach ($txs as $t) {
            [$kind, $text, $parts] = $this->describeAllocation($t);
            $in  = $t->type === 'credit' ? (float) $t->amount : 0.0;
            $out = $t->type === 'debit' ? (float) $t->amount : 0.0;
            $account = $t->bankStatement?->bankAccount;

            $rows[] = [
                $t->transaction_date->format('d M Y'), $account?->name ?? '—', $account?->currency ?? 'TZS',
                $t->bankStatement?->reference ?? '', $t->description, $t->reference ?? '', $in, $out, ucfirst($t->status), $text,
            ];
            foreach ($parts as $p) {
                $detail[] = [$t->transaction_date->format('d M Y'), $account?->name ?? '—', $t->description, $p[0], $p[1], $p[2]];
            }
            $b = $byKind[$kind] ?? ['count' => 0, 'in' => 0.0, 'out' => 0.0];
            $byKind[$kind] = ['count' => $b['count'] + 1, 'in' => $b['in'] + $in, 'out' => $b['out'] + $out];
        }
        ksort($byKind);

        $byAccount = $txs->groupBy(fn ($t) => $t->bankStatement?->bank_account_id)->map(function ($g) {
            $acc = $g->first()->bankStatement?->bankAccount;

            return [$acc?->name ?? '—', $acc?->currency ?? 'TZS', (float) $g->count(),
                (float) $g->where('type', 'credit')->sum('amount'), (float) $g->where('type', 'debit')->sum('amount')];
        })->values()->all();

        $currencies = collect($byAccount)->pluck(1)->unique();
        $singleCurrency = $currencies->count() <= 1;
        $in  = (float) $txs->where('type', 'credit')->sum('amount');
        $out = (float) $txs->where('type', 'debit')->sum('amount');
        $alloc = $txs->filter(fn ($t) => ! in_array($this->describeAllocation($t)[0], ['Unallocated', 'Ignored']))->count();

        return [
            'key' => 'bank-statement', 'title' => 'Bank Statement Report',
            'subtitle' => ($bank ? $bank->name . ' (' . ($bank->currency ?: 'TZS') . ')' : 'All bank accounts') . ' · ' . $this->period($from, $to),
            'currency' => $singleCurrency ? ($currencies->first() ?? 'TZS') : null,
            'landscape' => true,
            'columns' => [
                ['label' => 'Date'], ['label' => 'Bank Account'], ['label' => 'Cur'], ['label' => 'Statement'], ['label' => 'Description'], ['label' => 'Reference'],
                ['label' => 'Money In', 'num' => true], ['label' => 'Money Out', 'num' => true], ['label' => 'Status'], ['label' => 'Allocated To'],
            ],
            'rows' => $rows,
            'totals' => $singleCurrency ? ['TOTAL', '', '', '', '', '', $in, $out, '', 'Net ' . number_format($in - $out, 2)] : null,
            'kpis' => [
                'Transactions' => (string) $txs->count(), 'Allocated' => $alloc . ' of ' . $txs->count(),
                'Money in' => $singleCurrency ? number_format($in, 2) : 'mixed currencies', 'Money out' => $singleCurrency ? number_format($out, 2) : 'mixed currencies',
            ],
            'summaries' => [
                ['title' => 'By bank account', 'columns' => [['label' => 'Account'], ['label' => 'Cur'], ['label' => 'Lines', 'num' => true, 'int' => true], ['label' => 'Money In', 'num' => true], ['label' => 'Money Out', 'num' => true]], 'rows' => $byAccount, 'totals' => null],
                ['title' => 'By allocation', 'columns' => [['label' => 'Allocated as'], ['label' => 'Lines', 'num' => true, 'int' => true], ['label' => 'Money In', 'num' => true], ['label' => 'Money Out', 'num' => true]],
                    'rows' => collect($byKind)->map(fn ($v, $k) => [$k, (float) $v['count'], $v['in'], $v['out']])->values()->all(), 'totals' => null],
                ['title' => 'Allocation detail', 'columns' => [['label' => 'Date'], ['label' => 'Bank Account'], ['label' => 'Bank line'], ['label' => 'Type'], ['label' => 'Allocated to'], ['label' => 'Amount', 'num' => true]], 'rows' => $detail, 'totals' => null],
            ],
        ];
    }

    /** @return array{0:string,1:string,2:array} [kind, summary text, allocation parts [type, label, amount]] */
    private function describeAllocation(BankTransaction $t): array
    {
        if ($t->allocations->isNotEmpty()) {
            $parts = $t->allocations->map(function ($a) {
                if ($a->expense) {
                    return ['Expense', trim($a->expense->expense_number . ' ' . $a->expense->description), (float) $a->amount];
                }
                if ($a->invoicePayment) {
                    return ['Customer payment', trim(($a->invoicePayment->invoice?->invoice_number ?? '') . ' ' . ($a->invoicePayment->invoice?->client?->display_name ?? '')), (float) $a->amount];
                }

                return ['Customer deposit', $a->customerDeposit?->deposit_number ?? 'Deposit', (float) $a->amount];
            })->all();

            return ['Split allocation', collect($parts)->map(fn ($p) => $p[1] . ' (' . number_format($p[2], 2) . ')')->implode('; '), $parts];
        }

        $model = $t->reconciledPaymentModel;
        if ($model instanceof InvoicePayment) {
            $label = trim(($model->invoice?->invoice_number ?? '') . ' ' . ($model->invoice?->client?->display_name ?? '') . ' ' . ($model->receipt_number ?? ''));

            return ['Customer payment', 'Customer payment: ' . $label, [['Customer payment', $label, (float) $t->amount]]];
        }
        if ($model instanceof SupplierPayment) {
            $label = trim($model->payment_number . ' ' . ($model->supplier?->name ?? ''));

            return ['Supplier payment', 'Supplier payment: ' . $label, [['Supplier payment', $label, (float) $t->amount]]];
        }
        if ($model instanceof Expense) {
            $label = trim($model->expense_number . ' ' . $model->description);

            return ['Expense', 'Expense: ' . $label, [['Expense', $label, (float) $t->amount]]];
        }
        if ($model instanceof CustomerDeposit) {
            return ['Customer deposit', 'Customer deposit: ' . $model->deposit_number, [['Customer deposit', $model->deposit_number, (float) $t->amount]]];
        }
        if ($t->reconciled_payment_type) {
            return ['Account transfer', 'Account transfer', [['Account transfer', '', (float) $t->amount]]];
        }
        if ($t->contraAccount) {
            $label = $t->contraAccount->code . ' ' . $t->contraAccount->name;

            return ['Direct posting', 'Posted to ' . $label, [['Direct posting', $label, (float) $t->amount]]];
        }

        return $t->status === 'ignored' ? ['Ignored', 'Ignored', []] : ['Unallocated', 'Unallocated', []];
    }

    // ─── Sales ────────────────────────────────────────────────────────

    private function sales(string $from, string $to, array $f): array
    {
        $invoices = Invoice::with(['client', 'booking', 'payments'])
            ->where('invoice_type', '!=', 'proforma')
            ->whereNotIn('status', ['draft', 'void', 'declined', 'expired'])
            ->whereBetween('issue_date', [$from, $to])
            ->orderBy('issue_date')->orderBy('id')->get();

        $calc = function (Invoice $i) {
            $rate = (float) ($i->exchange_rate_to_tzs ?: 1);
            $net  = ((float) $i->subtotal - (float) $i->discount_amount) * $rate;
            $vat  = (float) $i->vat_amount * $rate;
            $paid = (float) $i->payments->where('is_reversed', false)
                ->sum(fn ($p) => $p->amount_tzs !== null ? (float) $p->amount_tzs : (float) $p->amount * $rate);
            $totalTzs = $net + $vat;

            return ['rate' => $rate, 'net' => $net, 'vat' => $vat, 'total' => $totalTzs, 'paid' => $paid, 'due' => max(0, $totalTzs - $paid)];
        };

        $rows = [];
        $agg = collect();
        foreach ($invoices as $i) {
            $c = $calc($i);
            $agg->push([$i, $c]);
            $rows[] = [
                $i->issue_date->format('d M Y'), $i->invoice_number, $i->client?->display_name ?? '—', $i->booking?->booking_number ?? '—',
                $i->parent_invoice_id ? 'Extra charge' : 'Invoice', $i->currency, $c['rate'], (float) $i->total_amount,
                $c['net'], $c['vat'], $c['total'], $c['paid'], $c['due'], $i->status_label,
            ];
        }
        $col = fn (string $k) => (float) $agg->sum(fn ($x) => $x[1][$k]);
        $totals = ['TOTAL', '', '', '', '', '', '', '', $col('net'), $col('vat'), $col('total'), $col('paid'), $col('due'), ''];

        $sumCols = [['label' => 'Invoices', 'num' => true, 'int' => true], ['label' => 'Net Sales', 'num' => true], ['label' => 'VAT', 'num' => true], ['label' => 'Total', 'num' => true], ['label' => 'Collected', 'num' => true], ['label' => 'Outstanding', 'num' => true]];
        $group = fn (Collection $g) => [(float) $g->count(), (float) $g->sum(fn ($x) => $x[1]['net']), (float) $g->sum(fn ($x) => $x[1]['vat']), (float) $g->sum(fn ($x) => $x[1]['total']), (float) $g->sum(fn ($x) => $x[1]['paid']), (float) $g->sum(fn ($x) => $x[1]['due'])];

        $byMonth = $agg->groupBy(fn ($x) => $x[0]->issue_date->format('Y-m'))->sortKeys()
            ->map(fn ($g, $m) => array_merge([Carbon::parse($m . '-01')->format('M Y')], $group($g)))->values()->all();
        $byClient = $agg->groupBy(fn ($x) => $x[0]->client?->display_name ?? '—')
            ->map(fn ($g, $n) => array_merge([$n], $group($g)))->sortByDesc(fn ($r) => $r[4])->values()->all();
        $grand = array_merge(['TOTAL'], $group($agg));

        return [
            'key' => 'sales', 'title' => 'Sales Report',
            'subtitle' => $this->period($from, $to) . ' · all amounts in TZS unless stated · excludes draft, void and declined invoices',
            'currency' => 'TZS', 'landscape' => true,
            'columns' => [
                ['label' => 'Date'], ['label' => 'Invoice #'], ['label' => 'Client'], ['label' => 'Booking'], ['label' => 'Type'], ['label' => 'Cur'],
                ['label' => 'Rate', 'num' => true], ['label' => 'Invoice Total (orig. cur.)', 'num' => true], ['label' => 'Net Sales TZS', 'num' => true], ['label' => 'VAT TZS', 'num' => true],
                ['label' => 'Total TZS', 'num' => true], ['label' => 'Collected TZS', 'num' => true], ['label' => 'Outstanding TZS', 'num' => true], ['label' => 'Status'],
            ],
            'rows' => $rows, 'totals' => $totals,
            'kpis' => ['Invoices' => (string) $invoices->count(), 'Net sales' => 'TZS ' . number_format($col('net'), 2), 'Collected' => 'TZS ' . number_format($col('paid'), 2), 'Outstanding' => 'TZS ' . number_format($col('due'), 2)],
            'summaries' => [
                ['title' => 'By month', 'columns' => array_merge([['label' => 'Month']], $sumCols), 'rows' => $byMonth, 'totals' => $grand],
                ['title' => 'By client', 'columns' => array_merge([['label' => 'Client']], $sumCols), 'rows' => $byClient, 'totals' => $grand],
            ],
        ];
    }

    private function period(string $from, string $to): string
    {
        return Carbon::parse($from)->format('d M Y') . ' to ' . Carbon::parse($to)->format('d M Y');
    }
}
