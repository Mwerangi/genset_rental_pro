<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DebitNote extends Model
{
    protected $fillable = [
        'dn_number', 'invoice_id', 'client_id', 'reason',
        'amount', 'vat_amount', 'total_amount', 'status',
        'issued_date', 'journal_entry_id', 'issued_by', 'notes',
    ];

    protected $casts = [
        'amount'       => 'decimal:2',
        'vat_amount'   => 'decimal:2',
        'total_amount' => 'decimal:2',
        'issued_date'  => 'date',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($dn) {
            if (empty($dn->dn_number)) {
                $dn->dn_number = static::generateNumber();
            }
            if (empty($dn->total_amount)) {
                $dn->total_amount = (float) $dn->amount + (float) ($dn->vat_amount ?? 0);
            }
        });
    }

    public static function generateNumber(): string
    {
        $prefix = 'DN-' . date('Y') . '-';
        $last = static::where('dn_number', 'like', $prefix . '%')->orderBy('dn_number', 'desc')->first();
        $n = $last ? ((int) substr($last->dn_number, -4)) + 1 : 1;
        return $prefix . str_pad($n, 4, '0', STR_PAD_LEFT);
    }

    public function invoice(): BelongsTo { return $this->belongsTo(Invoice::class); }
    public function client(): BelongsTo { return $this->belongsTo(Client::class); }
    public function journalEntry(): BelongsTo { return $this->belongsTo(JournalEntry::class); }
    public function issuedBy(): BelongsTo { return $this->belongsTo(User::class, 'issued_by'); }
}
