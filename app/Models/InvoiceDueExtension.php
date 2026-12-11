<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceDueExtension extends Model
{
    protected $fillable = ['invoice_id', 'old_due_date', 'new_due_date', 'reason', 'created_by'];

    protected $casts = ['old_due_date' => 'date', 'new_due_date' => 'date'];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
