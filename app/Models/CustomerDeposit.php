<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerDeposit extends Model
{
    protected $fillable = [
        'deposit_number', 'client_id', 'bank_account_id', 'amount', 'amount_applied', 'amount_refunded',
        'received_date', 'payment_method', 'reference', 'status', 'journal_entry_id', 'credit_note_id', 'created_by', 'notes',
    ];

    protected $casts = [
        'amount'          => 'decimal:2',
        'amount_applied'  => 'decimal:2',
        'amount_refunded' => 'decimal:2',
        'received_date'   => 'date',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($d) {
            if (empty($d->deposit_number)) {
                $d->deposit_number = static::generateNumber();
            }
        });
    }

    public static function generateNumber(): string
    {
        $prefix = 'DEP-' . date('Y') . '-';
        $last = static::where('deposit_number', 'like', $prefix . '%')->orderBy('deposit_number', 'desc')->first();
        $n = $last ? ((int) substr($last->deposit_number, -4)) + 1 : 1;
        return $prefix . str_pad($n, 4, '0', STR_PAD_LEFT);
    }

    /** Unused portion still held as a liability. */
    public function getBalanceAttribute(): float
    {
        return round((float) $this->amount - (float) $this->amount_applied - (float) $this->amount_refunded, 2);
    }

    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function bankAccount(): BelongsTo { return $this->belongsTo(BankAccount::class); }
    public function journalEntry(): BelongsTo { return $this->belongsTo(JournalEntry::class); }
    public function createdBy(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function applications(): HasMany { return $this->hasMany(CustomerDepositApplication::class); }
}
