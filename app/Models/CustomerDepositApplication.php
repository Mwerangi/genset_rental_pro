<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerDepositApplication extends Model
{
    protected $fillable = [
        'customer_deposit_id', 'type', 'invoice_id', 'bank_account_id',
        'amount', 'applied_date', 'journal_entry_id', 'created_by',
    ];

    protected $casts = ['amount' => 'decimal:2', 'applied_date' => 'date'];

    public function deposit(): BelongsTo { return $this->belongsTo(CustomerDeposit::class, 'customer_deposit_id'); }
    public function invoice(): BelongsTo { return $this->belongsTo(Invoice::class); }
    public function bankAccount(): BelongsTo { return $this->belongsTo(BankAccount::class); }
    public function journalEntry(): BelongsTo { return $this->belongsTo(JournalEntry::class); }
}
