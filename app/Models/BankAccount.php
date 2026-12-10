<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BankAccount extends Model
{
    protected $fillable = [
        'name', 'account_type', 'bank_name', 'account_number',
        'account_id', 'currency', 'current_balance', 'is_active', 'notes',
    ];

    protected $casts = [
        'current_balance' => 'decimal:2',
        'is_active'       => 'boolean',
    ];

    /**
     * Calculate the current balance from the causal cash-flow inputs.
     * The balance must be computed in the bank account's own currency, never by
     * mixing TZS and USD amounts in a single subtotal.
     */
    public static function calculateNetBalanceFromTotals(array $totals): float
    {
        $moneyIn = (float) ($totals['money_in'] ?? 0);
        $moneyOut = (float) ($totals['money_out'] ?? 0);
        $cashOut = (float) ($totals['cash_out'] ?? 0);
        $expenseOut = (float) ($totals['expense_out'] ?? 0);
        $xferIn = (float) ($totals['transfer_in'] ?? 0);
        $xferOut = (float) ($totals['transfer_out'] ?? 0);
        $statementIn = (float) ($totals['statement_in'] ?? 0);
        $statementOut = (float) ($totals['statement_out'] ?? 0);

        return round($moneyIn + $xferIn + $statementIn - $moneyOut - $cashOut - $expenseOut - $xferOut - $statementOut, 2);
    }

    /**
     * Rebuild this bank account's balance in its own native currency from all bank-linked activity.
     */
    public function computeBalanceFromLedger(): float
    {
        $moneyIn = (float) $this->invoicePayments()
            ->where('is_reversed', false)
            ->sum(\Illuminate\Support\Facades\DB::raw('COALESCE(amount_received, amount)'));

        $moneyOut = (float) $this->supplierPayments()->sum('amount');

        $cashOut = (float) $this->cashRequests()
            ->whereIn('status', ['paid', 'retired'])
            ->sum('actual_amount');

        $expenseOut = (float) $this->expenses()
            ->whereIn('status', ['approved', 'posted'])
            ->sum('total_amount');

        $directTopUps = (float) JournalEntryLine::where('account_id', $this->account_id)
            ->whereHas('journalEntry', function ($query) {
                $query->where('status', 'posted')
                    ->where('source_type', 'bank_account_topup');
            })
            ->sum('debit');

        $xferIn = (float) AccountTransfer::where('to_bank_account_id', $this->id)
            ->get()
            ->sum(fn ($transfer) => $transfer->to_currency === $this->currency ? (float) $transfer->destinationAmount() : 0);

        $xferOut = (float) AccountTransfer::where('from_bank_account_id', $this->id)
            ->get()
            ->sum(fn ($transfer) => $transfer->from_currency === $this->currency ? (float) $transfer->sourceAmount() : 0);

        $statementIn = (float) BankTransaction::whereHas('bankStatement', fn($query) => $query->where('bank_account_id', $this->id))
            ->where('status', 'posted')
            ->where('type', 'credit')
            ->sum('amount');

        $statementOut = (float) BankTransaction::whereHas('bankStatement', fn($query) => $query->where('bank_account_id', $this->id))
            ->where('status', 'posted')
            ->where('type', 'debit')
            ->sum('amount');

        return self::calculateNetBalanceFromTotals([
            'money_in' => $moneyIn + $directTopUps,
            'money_out' => $moneyOut,
            'cash_out' => $cashOut,
            'expense_out' => $expenseOut,
            'transfer_in' => $xferIn,
            'transfer_out' => $xferOut,
            'statement_in' => $statementIn,
            'statement_out' => $statementOut,
        ]);
    }

    /**
     * Keep current_balance synchronized with the posted ledger data.
     * This is the single balance-sync path for all bank accounts.
     */
    public function syncCurrentBalance(): float
    {
        $balance = $this->computeBalanceFromLedger();
        $this->updateQuietly(['current_balance' => $balance]);
        $this->current_balance = $balance;

        return $balance;
    }

    // ─── Relationships ───────────────────────────────────────────────

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function invoicePayments(): HasMany
    {
        return $this->hasMany(InvoicePayment::class);
    }

    public function supplierPayments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function cashRequests(): HasMany
    {
        return $this->hasMany(CashRequest::class);
    }

    // ─── Accessors ───────────────────────────────────────────────────

    public function getTypeLabel(): string
    {
        return match ($this->account_type) {
            'bank'         => 'Bank',
            'cash'         => 'Cash',
            'mobile_money' => 'Mobile Money',
            default        => ucfirst($this->account_type),
        };
    }

    public function getTypeBadgeStyle(): string
    {
        return match ($this->account_type) {
            'bank'         => 'background:#dbeafe;color:#1e40af;',
            'cash'         => 'background:#dcfce7;color:#166534;',
            'mobile_money' => 'background:#f3e8ff;color:#6b21a8;',
            default        => 'background:#f3f4f6;color:#374151;',
        };
    }
}
