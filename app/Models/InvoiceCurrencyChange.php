<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceCurrencyChange extends Model
{
    protected $fillable = [
        'invoice_id', 'from_currency', 'to_currency', 'from_rate', 'to_rate',
        'converted_amounts', 'old_total', 'new_total', 'reason', 'changed_by',
    ];

    protected $casts = [
        'converted_amounts' => 'boolean',
        'from_rate'         => 'decimal:4',
        'to_rate'           => 'decimal:4',
        'old_total'         => 'decimal:2',
        'new_total'         => 'decimal:2',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
