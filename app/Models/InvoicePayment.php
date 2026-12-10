<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoicePayment extends Model
{
    protected $fillable = [
        'invoice_id',
        'payment_date',
        'amount',
        'payment_currency',
        'amount_received',
        'payment_exchange_rate',
        'amount_tzs',
        'payment_method',
        'reference',
        'notes',
        'recorded_by',
        'is_reversed',
        'reversal_note',
        'reversed_at',
        'bank_account_id',
        'receipt_number',
        'journal_entry_id',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount'       => 'decimal:2',
        'amount_received'       => 'decimal:2',
        'payment_exchange_rate' => 'decimal:4',
        'amount_tzs'            => 'decimal:2',
        'is_reversed'  => 'boolean',
        'reversed_at'  => 'datetime',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    /** True when the customer paid in a different currency than the invoice. */
    public function isCrossCurrency(): bool
    {
        return $this->amount_received !== null && $this->payment_currency !== null
            && $this->payment_currency !== $this->invoice?->currency;
    }

    /** What actually landed in the bank account (in the bank account's currency). */
    public function getBankAmountAttribute(): float
    {
        return (float) ($this->amount_received ?? $this->amount);
    }

    public function getMethodLabelAttribute(): string
    {
        return match ($this->payment_method) {
            'cash'          => 'Cash',
            'mpesa'         => 'M-Pesa',
            'bank_transfer' => 'Bank Transfer',
            'cheque'        => 'Cheque',
            'other'         => 'Other',
            default         => ucfirst($this->payment_method),
        };
    }
}
