<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One slice of a bank transaction assigned to one expense or customer payment (split reconciliation). */
class BankTransactionAllocation extends Model
{
    protected $fillable = ['bank_transaction_id', 'expense_id', 'invoice_payment_id', 'customer_deposit_id', 'amount'];

    protected $casts = ['amount' => 'decimal:2'];

    public function bankTransaction()
    {
        return $this->belongsTo(BankTransaction::class);
    }

    public function invoicePayment()
    {
        return $this->belongsTo(InvoicePayment::class);
    }

    public function customerDeposit()
    {
        return $this->belongsTo(CustomerDeposit::class);
    }

    public function expense()
    {
        return $this->belongsTo(Expense::class);
    }
}
