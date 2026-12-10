<?php

namespace App\Services;

use App\Models\AccountTransfer;
use App\Models\BankAccount;
use App\Models\BankTransaction;
use App\Models\Expense;
use App\Models\CustomerDeposit;
use App\Models\BankTransactionAllocation;
use App\Models\InvoicePayment;
use App\Models\SupplierPayment;
use Illuminate\Support\Facades\DB;

/**
 * Bank reconciliation statement.
 *
 *   GL = Matched + BookOnly      (items in the books the bank hasn't matched)
 *   Bank = Matched + BankOnly    (bank lines not matched to the books)
 *   => Bank + BookOnly - BankOnly = GL
 */
class BankReconciliationReportService
{
    public function build(BankAccount $bank, string $asOf, ?float $statementBalance): array
    {
        $gl = $this->glBalance($bank, $asOf);

        $matched = fn (string $class) => BankTransaction::whereHas('bankStatement', fn ($q) => $q->where('bank_account_id', $bank->id))
            ->where('reconciled_payment_type', $class)->pluck('reconciled_payment_id')->all();

        // In the books, not yet matched to a bank line
        $bookOnly = collect();

        foreach (InvoicePayment::where('bank_account_id', $bank->id)->where('is_reversed', false)->whereNotNull('journal_entry_id')
            ->whereDate('payment_date', '<=', $asOf)->whereNotIn('id', $matched(InvoicePayment::class))->get() as $p) {
            $bookOnly->push(['kind' => 'Deposit in transit', 'date' => $p->payment_date, 'ref' => $p->receipt_number, 'desc' => 'Customer payment ' . $p->reference, 'amount' => (float) $p->amount]);
        }
        $splitDeposits = BankTransactionAllocation::whereNotNull('customer_deposit_id')->pluck('customer_deposit_id')->all();
        foreach (CustomerDeposit::where('bank_account_id', $bank->id)->where('status', '!=', 'voided')->whereNotNull('journal_entry_id')
            ->whereDate('received_date', '<=', $asOf)->whereNotIn('id', array_merge($matched(CustomerDeposit::class), $splitDeposits))->get() as $d) {
            $bookOnly->push(['kind' => 'Deposit in transit', 'date' => $d->received_date, 'ref' => $d->deposit_number, 'desc' => 'Customer deposit ' . $d->reference, 'amount' => (float) $d->amount]);
        }
        foreach (Expense::where('bank_account_id', $bank->id)->whereNotNull('journal_entry_id')->whereDate('expense_date', '<=', $asOf)
            ->whereColumn('amount_reconciled', '<', 'total_amount')->get() as $e) {
            $bookOnly->push(['kind' => 'Outstanding payment', 'date' => $e->expense_date, 'ref' => $e->expense_number, 'desc' => $e->description, 'amount' => -((float) $e->total_amount - (float) $e->amount_reconciled)]);
        }
        foreach (SupplierPayment::where('bank_account_id', $bank->id)->whereNotNull('journal_entry_id')->whereDate('payment_date', '<=', $asOf)
            ->whereNotIn('id', $matched(SupplierPayment::class))->get() as $p) {
            $bookOnly->push(['kind' => 'Outstanding payment', 'date' => $p->payment_date, 'ref' => $p->payment_number, 'desc' => 'Supplier payment', 'amount' => -(float) $p->amount]);
        }
        $matchedTransfers = $matched(AccountTransfer::class);
        foreach (AccountTransfer::whereNull('reversed_at')->whereNull('reversal_of_transfer_id')->whereDate('transfer_date', '<=', $asOf)
            ->whereNotIn('id', $matchedTransfers)
            ->where(fn ($q) => $q->where('from_bank_account_id', $bank->id)->orWhere('to_bank_account_id', $bank->id))->get() as $t) {
            $out = $t->from_bank_account_id === $bank->id;
            $bookOnly->push(['kind' => $out ? 'Outstanding payment' : 'Deposit in transit', 'date' => $t->transfer_date, 'ref' => $t->reference, 'desc' => 'Transfer ' . ($out ? 'out' : 'in'), 'amount' => $out ? -(float) $t->amount : (float) ($t->to_amount ?? $t->amount)]);
        }

        // On the bank statement, not yet matched/booked
        $bankOnly = BankTransaction::with('bankStatement')
            ->whereHas('bankStatement', fn ($q) => $q->where('bank_account_id', $bank->id))
            ->where('status', 'pending')->whereDate('transaction_date', '<=', $asOf)->orderBy('transaction_date')->get()
            ->map(fn ($t) => ['kind' => $t->type === 'credit' ? 'Credit not yet in books' : 'Debit not yet in books', 'date' => $t->transaction_date, 'ref' => $t->reference, 'desc' => $t->description, 'amount' => $t->type === 'credit' ? (float) $t->amount : -(float) $t->amount, 'id' => $t->id, 'statement_id' => $t->bank_statement_id]);

        $bookOnlyTotal = round($bookOnly->sum('amount'), 2);
        $bankOnlyTotal = round($bankOnly->sum('amount'), 2);
        $expectedBank  = round($gl - $bookOnlyTotal + $bankOnlyTotal, 2);

        $adjusted   = $statementBalance === null ? null : round($statementBalance + $bookOnlyTotal - $bankOnlyTotal, 2);
        $difference = $adjusted === null ? null : round($adjusted - $gl, 2);

        return [
            'gl_balance'        => $gl,
            'book_only'         => $bookOnly->sortBy('date')->values(),
            'bank_only'         => $bankOnly,
            'book_only_total'   => $bookOnlyTotal,
            'bank_only_total'   => $bankOnlyTotal,
            'expected_bank'     => $expectedBank,
            'statement_balance' => $statementBalance,
            'adjusted'          => $adjusted,
            'difference'        => $difference,
        ];
    }

    private function glBalance(BankAccount $bank, string $asOf): float
    {
        if (! $bank->account_id) return 0.0;

        $r = DB::table('journal_entry_lines as l')
            ->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->where('e.status', 'posted')->where('l.account_id', $bank->account_id)
            ->whereDate('e.entry_date', '<=', $asOf)
            ->selectRaw('COALESCE(SUM(l.debit),0) d, COALESCE(SUM(l.credit),0) c')->first();

        return round((float) $r->d - (float) $r->c, 2);
    }
}
