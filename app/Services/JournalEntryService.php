<?php

namespace App\Services;

use App\Models\Account;
use App\Models\BankAccount;
use App\Models\CashRequest;
use App\Models\CreditNote;
use App\Models\CustomerDeposit;
use App\Models\DebitNote;
use App\Models\Expense;
use App\Models\FuelLog;
use App\Models\Genset;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\JournalEntry;
use App\Models\MaintenanceRecord;
use App\Models\PurchaseOrder;
use App\Models\QuotationItemType;
use App\Models\SupplierPayment;
use Illuminate\Support\Facades\DB;

/**
 * JournalEntryService
 *
 * Central accounting engine. Every financial event that touches money should
 * call a method here. Methods silently return null if system accounts don't
 * exist yet — so existing functionality never breaks before COA is seeded.
 */
class JournalEntryService
{
    // ─── Cached system account IDs ───────────────────────────────────

    private function account(string $code): ?Account
    {
        return Account::where('code', $code)->where('is_active', true)->first();
    }

    // ─── Core JE builder ─────────────────────────────────────────────

    /**
     * Create and immediately post a journal entry with multiple lines.
     *
     * $lines = [
     *   ['account_code' => '1140', 'debit' => 500, 'credit' => 0,   'description' => '...'],
     *   ['account_code' => '4100', 'debit' => 0,   'credit' => 423, 'description' => '...'],
     *   ...
     * ]
     */
    public function createAndPost(
        string $description,
        string $sourceType,
        int $sourceId,
        array $lines,
        ?string $date = null,
        ?int $userId = null,
        ?string $reference = null
    ): ?JournalEntry {
        // Resolve account IDs — if any account is missing, abort gracefully
        $resolvedLines = [];
        foreach ($lines as $line) {
            $account = $this->account($line['account_code']);
            if (!$account) return null;  // COA not set up yet — skip silently
            $resolvedLines[] = [
                'account_id'     => $account->id,
                'description'    => $line['description'] ?? null,
                'debit'          => (float) ($line['debit'] ?? 0),
                'credit'         => (float) ($line['credit'] ?? 0),
                'currency'       => $line['currency'] ?? null,
                'foreign_amount' => isset($line['foreign_amount']) ? (float) $line['foreign_amount'] : null,
            ];
        }

        // Validate balance
        $totalDebit  = array_sum(array_column($resolvedLines, 'debit'));
        $totalCredit = array_sum(array_column($resolvedLines, 'credit'));
        if (round($totalDebit, 2) !== round($totalCredit, 2)) return null;

        return DB::transaction(function () use ($description, $sourceType, $sourceId, $resolvedLines, $date, $userId, $reference) {
            $je = JournalEntry::create([
                'entry_date'  => $date ?? now()->toDateString(),
                'description' => $description,
                'source_type' => $sourceType,
                'source_id'   => $sourceId,
                'reference'   => $reference,
                'status'      => 'draft',
                'created_by'  => $userId,
            ]);

            foreach ($resolvedLines as $line) {
                $je->lines()->create($line);
            }

            $je->post();

            return $je->fresh();
        });
    }

    // ─── INVOICE — Revenue Recognition ───────────────────────────────

    /**
     * Build revenue/AR lines for an invoice, splitting by item type.
     *   genset_rental / extra_days / damage / penalty / credit → 4100
     *   delivery → 4110
     *   fuel / maintenance / other → 4120
     * If $reverse=true the debits/credits are swapped (for void reversal).
     */
    private function buildInvoiceJeLines(Invoice $invoice, bool $reverse = false): array
    {
        $invoice->loadMissing('items');

        // All JE amounts are in TZS (functional currency).
        // For USD invoices, multiply by the locked exchange rate.
        $rate  = (float) ($invoice->exchange_rate_to_tzs ?? 1.0);
        $vat   = round((float) $invoice->vat_amount  * $rate, 2);
        $total = round((float) $invoice->total_amount * $rate, 2);

        $currencyNote = $invoice->currency !== 'TZS'
            ? " [{$invoice->currency} @ {$rate}]"
            : '';

        // Classify each item type from DB so new types are picked up automatically.
        // delivery → 4110 | fuel/maintenance → 4120 | rental flag → 4100 | fallback → 4120
        $itemTypeMeta = QuotationItemType::pluck('is_rental', 'key')->toArray();

        $deliveryRevenue = 0.0;
        $otherRevenue    = 0.0;

        foreach ($invoice->items as $item) {
            $amt = round((float) $item->subtotal * $rate, 2);
            if ($item->item_type === 'delivery') {
                $deliveryRevenue += $amt;
            } elseif (!($itemTypeMeta[$item->item_type] ?? false)) {
                // Non-rental, non-delivery → other income (4120)
                $otherRevenue += $amt;
            }
            // Rental types fall through — picked up as remainder below
        }

        // Rental revenue is the remainder — guarantees the JE always balances
        $rentalRevenue = round($total - $vat - $deliveryRevenue - $otherRevenue, 2);

        $dr = $reverse ? 0 : 1;
        $cr = $reverse ? 1 : 0;

        $lines = [];
        $lines[] = ['account_code' => '1140', 'debit' => $total * $dr, 'credit' => $total * $cr,
                    'description'  => ($reverse ? 'AR reversed — ' : 'AR — ') . $invoice->invoice_number . $currencyNote];

        if ($rentalRevenue > 0.005) {
            $lines[] = ['account_code' => '4100',
                        'debit'        => round($rentalRevenue, 2) * $cr,
                        'credit'       => round($rentalRevenue, 2) * $dr,
                        'description'  => ($reverse ? 'Rental void — ' : 'Rental — ') . $invoice->invoice_number . $currencyNote];
        }
        if ($deliveryRevenue > 0.005) {
            $lines[] = ['account_code' => '4110',
                        'debit'        => round($deliveryRevenue, 2) * $cr,
                        'credit'       => round($deliveryRevenue, 2) * $dr,
                        'description'  => ($reverse ? 'Delivery void — ' : 'Delivery — ') . $invoice->invoice_number . $currencyNote];
        }
        if ($otherRevenue > 0.005) {
            $lines[] = ['account_code' => '4120',
                        'debit'        => round($otherRevenue, 2) * $cr,
                        'credit'       => round($otherRevenue, 2) * $dr,
                        'description'  => ($reverse ? 'Other void — ' : 'Other income — ') . $invoice->invoice_number . $currencyNote];
        }
        if ($vat > 0) {
            $lines[] = ['account_code' => '2120',
                        'debit'        => $vat * $cr,
                        'credit'       => $vat * $dr,
                        'description'  => ($reverse ? 'VAT reversed — ' : 'VAT — ') . $invoice->invoice_number . $currencyNote];
        }

        return $lines;
    }

    /**
     * When an invoice is marked SENT:
     *   DR 1140 Accounts Receivable   (total_amount)
     *   CR 4100 Rental Income         (rental items)
     *   CR 4110 Delivery Income       (delivery items)
     *   CR 4120 Other Income          (other items)
     *   CR 2120 VAT Payable           (vat_amount — if VAT > 0)
     */
    public function onInvoiceSent(Invoice $invoice): ?JournalEntry
    {
        return $this->createAndPost(
            "Invoice {$invoice->invoice_number} sent",
            'invoice',
            $invoice->id,
            $this->buildInvoiceJeLines($invoice, false),
            $invoice->issue_date?->toDateString(),
            $invoice->created_by
        );
    }

    /**
     * Currency change on a posted invoice: reverse the original entry using the
     * invoice's CURRENT (old) currency/rate. Call before mutating the invoice.
     */
    public function reverseInvoiceForRestatement(Invoice $invoice): ?JournalEntry
    {
        return $this->createAndPost(
            "Invoice {$invoice->invoice_number} currency change — reversal of {$invoice->currency} posting",
            'invoice',
            $invoice->id,
            $this->buildInvoiceJeLines($invoice, true),
            now()->toDateString(),
            auth()->id()
        );
    }

    /** Re-post the invoice in its new currency/rate after a currency change. */
    public function repostInvoiceAfterRestatement(Invoice $invoice): ?JournalEntry
    {
        return $this->createAndPost(
            "Invoice {$invoice->invoice_number} reposted in {$invoice->currency}",
            'invoice',
            $invoice->id,
            $this->buildInvoiceJeLines($invoice, false),
            now()->toDateString(),
            auth()->id()
        );
    }

    /** Re-post an expired invoice when it is reinstated. */
    public function onInvoiceReinstated(Invoice $invoice): ?JournalEntry
    {
        if ((float) $invoice->total_amount <= 0) return null;

        return $this->createAndPost(
            "Invoice reinstated — {$invoice->invoice_number}",
            'invoice',
            $invoice->id,
            $this->buildInvoiceJeLines($invoice, false),
            now()->toDateString(),
            auth()->id()
        );
    }

    /**
     * When a sent invoice is voided — reverses the sent JE:
     *   DR 4100/4110/4120 Revenue     (reverse)
     *   DR 2120 VAT Payable           (reverse)
     *   CR 1140 Accounts Receivable   (reverse)
     */
    public function onInvoiceVoided(Invoice $invoice, string $action = 'voided'): ?JournalEntry
    {
        if ((float) $invoice->total_amount <= 0) return null;

        return $this->createAndPost(
            "Invoice {$action} — {$invoice->invoice_number}",
            'invoice',
            $invoice->id,
            $this->buildInvoiceJeLines($invoice, true),
            now()->toDateString(),
            auth()->id()
        );
    }

    // ─── PAYMENT — Cash Receipt ───────────────────────────────────────

    /**
     * Ledger lines for a customer payment (or its reversal), all in TZS.
     * AR is cleared at the invoice's booked rate; when the customer paid in another
     * currency the difference between the TZS received and the AR cleared is booked
     * to FX Gain (4200) / FX Loss (5340).
     */
    private function paymentLines(InvoicePayment $payment, Account $bankCoa, BankAccount $bankAccount, bool $reverse): array
    {
        $invoice  = $payment->invoice;
        $rate     = $invoice ? (float) ($invoice->exchange_rate_to_tzs ?? 1.0) : 1.0;
        $arTzs    = round((float) $payment->amount * $rate, 2);
        $bankTzs  = $payment->amount_tzs !== null ? round((float) $payment->amount_tzs, 2) : $arTzs;
        $fx       = round($bankTzs - $arTzs, 2);
        $number   = $invoice->invoice_number ?? $payment->invoice_id;

        $note = ($invoice && $invoice->currency !== 'TZS') ? " [{$invoice->currency} @ {$rate}]" : '';
        if ($payment->isCrossCurrency()) {
            $note .= sprintf(' [received %s %s @ %s]', $payment->payment_currency,
                number_format((float) $payment->amount_received, 2), number_format((float) $payment->payment_exchange_rate, 4));
        }

        $bankLine = ['account_code' => $bankCoa->code, 'description' => ($reverse ? 'Payment reversed — ' . $number : 'Receipt — ' . ($payment->receipt_number ?? '')) . $note];
        if ($bankAccount->currency && $bankAccount->currency !== 'TZS') {
            $bankLine['currency']       = $bankAccount->currency;
            $bankLine['foreign_amount'] = $payment->bank_amount;
        }

        $arLine = ['account_code' => '1140', 'description' => ($reverse ? 'AR reinstated — reversal of ' . ($payment->receipt_number ?? 'payment #' . $payment->id) : 'AR settled — ' . $number) . $note];

        $lines = [
            $bankLine + ($reverse ? ['debit' => 0, 'credit' => $bankTzs] : ['debit' => $bankTzs, 'credit' => 0]),
            $arLine   + ($reverse ? ['debit' => $arTzs, 'credit' => 0]   : ['debit' => 0, 'credit' => $arTzs]),
        ];

        if ($fx != 0.0) {
            $gain = $fx > 0;
            $lines[] = [
                'account_code' => $gain ? '4200' : '5340',
                'description'  => ($gain ? 'FX gain' : 'FX loss') . ($reverse ? ' reversed — ' : ' — ') . $number,
                // gain is a credit on receipt; a reversal flips every side
                'debit'  => ($gain xor $reverse) ? 0 : abs($fx),
                'credit' => ($gain xor $reverse) ? abs($fx) : 0,
            ];
        }

        return $lines;
    }

    /**
     * When a payment is recorded against an invoice:
     *   DR bank_account COA account  (amount)
     *   CR 1140 Accounts Receivable  (amount)
     */
    public function onPaymentRecorded(InvoicePayment $payment): ?JournalEntry
    {
        $bankAccount = $payment->bankAccount;
        if (!$bankAccount || !$bankAccount->account_id) return null;

        $bankCoa = Account::find($bankAccount->account_id);
        if (!$bankCoa) return null;

        $ar = $this->account('1140');
        if (!$ar) return null;

        $lines = $this->paymentLines($payment, $bankCoa, $bankAccount, false);

        $je = $this->createAndPost(
            "Payment received on invoice " . ($payment->invoice->invoice_number ?? $payment->invoice_id),
            'payment',
            $payment->id,
            $lines,
            $payment->payment_date->toDateString(),
            $payment->recorded_by
        );

        if ($je) {
            $bankAccount->syncCurrentBalance();
        }

        return $je;
    }

    /**
     * When a payment is reversed:
     *   DR 1140 Accounts Receivable  (amount)  — reinstates the AR
     *   CR [bank COA account]        (amount)  — removes cash from bank
     *
     * Also decrements BankAccount::current_balance by the same amount that
     * was added when the payment was originally recorded.
     */
    public function onPaymentReversed(InvoicePayment $payment): ?JournalEntry
    {
        $bankAccount = $payment->bankAccount;
        if (!$bankAccount || !$bankAccount->account_id) return null;

        $bankCoa = Account::find($bankAccount->account_id);
        if (!$bankCoa) return null;

        $ar = $this->account('1140');
        if (!$ar) return null;

        $lines = $this->paymentLines($payment, $bankCoa, $bankAccount, true);

        $je = $this->createAndPost(
            "Reversal of payment on invoice " . ($payment->invoice->invoice_number ?? $payment->invoice_id),
            'payment_reversal',
            $payment->id,
            $lines,
            now()->toDateString(),
            auth()->id()
        );

        if ($je) {
            $bankAccount->syncCurrentBalance();
        }

        return $je;
    }

    // ─── HISTORICAL SALE — Cash Sale (no AR leg) ─────────────────────

    /**
     * For historical bookings where cash is received immediately — no AR step:
     *   DR [bank COA account]   (total_amount in TZS)
     *   CR 4100 Rental Income   (rental items)
     *   CR 4110 Delivery Income (delivery items, if any)
     *   CR 4120 Other Income    (other items, if any)
     *   CR 2120 VAT Payable     (vat_amount — if not zero-rated)
     */
    public function onHistoricalSale(Invoice $invoice, BankAccount $bankAccount): ?JournalEntry
    {
        if (!$bankAccount->account_id) return null;

        $bankCoa = Account::find($bankAccount->account_id);
        if (!$bankCoa) return null;

        $invoice->loadMissing('items');

        $rate  = (float) ($invoice->exchange_rate_to_tzs ?? 1.0);
        $vat   = round((float) $invoice->vat_amount  * $rate, 2);
        $total = round((float) $invoice->total_amount * $rate, 2);

        if ($total <= 0) return null;

        $currencyNote = $invoice->currency !== 'TZS'
            ? " [{$invoice->currency} @ {$rate}]"
            : '';

        $itemTypeMeta = QuotationItemType::pluck('is_rental', 'key')->toArray();

        $deliveryRevenue = 0.0;
        $otherRevenue    = 0.0;

        foreach ($invoice->items as $item) {
            $amt = round((float) $item->subtotal * $rate, 2);
            if ($item->item_type === 'delivery') {
                $deliveryRevenue += $amt;
            } elseif (!($itemTypeMeta[$item->item_type] ?? false)) {
                $otherRevenue += $amt;
            }
        }

        $rentalRevenue = round($total - $vat - $deliveryRevenue - $otherRevenue, 2);

        $lines = [];
        $lines[] = [
            'account_code' => $bankCoa->code,
            'debit'        => $total,
            'credit'       => 0,
            'description'  => 'Historical cash sale — ' . $invoice->invoice_number . $currencyNote,
        ];

        if ($rentalRevenue > 0.005) {
            $lines[] = [
                'account_code' => '4100',
                'debit'        => 0,
                'credit'       => round($rentalRevenue, 2),
                'description'  => 'Rental income — ' . $invoice->invoice_number . $currencyNote,
            ];
        }
        if ($deliveryRevenue > 0.005) {
            $lines[] = [
                'account_code' => '4110',
                'debit'        => 0,
                'credit'       => round($deliveryRevenue, 2),
                'description'  => 'Delivery income — ' . $invoice->invoice_number . $currencyNote,
            ];
        }
        if ($otherRevenue > 0.005) {
            $lines[] = [
                'account_code' => '4120',
                'debit'        => 0,
                'credit'       => round($otherRevenue, 2),
                'description'  => 'Other income — ' . $invoice->invoice_number . $currencyNote,
            ];
        }
        if ($vat > 0) {
            $lines[] = [
                'account_code' => '2120',
                'debit'        => 0,
                'credit'       => $vat,
                'description'  => 'VAT payable — ' . $invoice->invoice_number . $currencyNote,
            ];
        }

        $je = $this->createAndPost(
            "Historical sale — " . $invoice->invoice_number,
            'payment',
            $invoice->id,
            $lines,
            $invoice->issue_date?->toDateString() ?? now()->toDateString(),
            $invoice->created_by
        );

        if ($je) {
            $bankAccount->syncCurrentBalance();
        }

        return $je;
    }

    // ─── PURCHASE ORDER — Inventory Receipt ──────────────────────────

    /**
     * When a PO is marked received.
     * $receivedItems holds per-item routing: [['account_code'=>'1150','value'=>100.0], ...]
     * If an inventory category has a linked COA account (e.g. 5110 for Fuel),
     * that account is used instead of 1150 Inventory Asset.
     *
     *   DR [category COA / 1150]  (per item value)
     *   CR 2110 Accounts Payable  (total)
     */
    public function onPurchaseOrderReceived(PurchaseOrder $po, float $receivedValue = 0, array $receivedItems = []): ?JournalEntry
    {
        $total = $receivedValue > 0 ? round($receivedValue, 2) : (float) $po->total_value;
        if ($total <= 0) return null;

        $isPartial = $po->status === 'partial';
        $label     = $isPartial ? 'Stock received (partial)' : 'Stock received';

        $lines = [];

        if (!empty($receivedItems)) {
            // Group debit lines by account code
            $byAccount = [];
            foreach ($receivedItems as $ri) {
                $code = $ri['account_code'];
                $byAccount[$code] = ($byAccount[$code] ?? 0) + $ri['value'];
            }
            foreach ($byAccount as $code => $value) {
                if ($value > 0.005) {
                    $lines[] = ['account_code' => $code, 'debit' => round($value, 2), 'credit' => 0,
                                'description'  => "Stock in — {$po->po_number}"];
                }
            }
        } else {
            $lines[] = ['account_code' => '1150', 'debit' => $total, 'credit' => 0,
                        'description'  => "Inventory in — {$po->po_number}"];
        }

        // Single AP credit
        $lines[] = ['account_code' => '2110', 'debit' => 0, 'credit' => $total,
                    'description'  => 'AP — ' . ($po->supplier->name ?? $po->supplier_id)];

        return $this->createAndPost(
            "{$label} — PO {$po->po_number}",
            'purchase_order',
            $po->id,
            $lines,
            now()->toDateString(),
            auth()->id()
        );
    }

    // ─── SUPPLIER PAYMENT — AP Settlement ────────────────────────────

    /**
     * When a supplier is paid:
     *   DR 2110 Accounts Payable   (gross amount)
     *   CR bank_account COA        (net = amount - withholding_tax)
     *   CR 2130 WHT Payable        (withholding_tax — if > 0)
     */
    public function onSupplierPayment(SupplierPayment $sp): ?JournalEntry
    {
        $bankAccount = $sp->bankAccount;
        if (!$bankAccount || !$bankAccount->account_id) return null;

        $bankCoa = Account::find($bankAccount->account_id);
        if (!$bankCoa) return null;

        $gross = (float) $sp->amount;
        $wht   = (float) ($sp->withholding_tax ?? 0);
        $net   = round($gross - $wht, 2);

        $lines = [
            ['account_code' => '2110',         'debit' => $gross, 'credit' => 0,    'description' => "AP settled — {$sp->supplier->name}"],
            ['account_code' => $bankCoa->code, 'debit' => 0,      'credit' => $net, 'description' => "Bank out — {$sp->payment_number}"],
        ];
        if ($wht > 0) {
            $lines[] = ['account_code' => '2130', 'debit' => 0, 'credit' => $wht,
                        'description'  => "WHT withheld — {$sp->payment_number}"];
        }

        $je = $this->createAndPost(
            "Supplier payment — {$sp->payment_number} to {$sp->supplier->name}",
            'supplier_payment',
            $sp->id,
            $lines,
            $sp->payment_date->toDateString(),
            $sp->created_by
        );

        if ($je) {
            $bankAccount->syncCurrentBalance();
        }

        return $je;
    }

    // ─── EXPENSE — Operational Cost ──────────────────────────────────

    /**
     * When an expense is posted:
     *   DR expense_category COA account  (total_amount)
     *   CR bank_account COA              (total_amount)
     */
    public function onExpensePosted(Expense $expense): ?JournalEntry
    {
        $bankAccount = $expense->bankAccount;
        if (!$bankAccount || !$bankAccount->account_id) return null;

        $bankCoa = Account::find($bankAccount->account_id);
        if (!$bankCoa) return null;

        $expenseAccount = $expense->account ?? $expense->category?->account;
        if (!$expenseAccount) return null;

        $amount = round((float) $expense->amount, 2);
        $vat    = round((float) ($expense->vat_amount ?? 0), 2);
        $total  = round((float) $expense->total_amount, 2);

        $lines = [
            ['account_code' => $expenseAccount->code, 'debit' => $amount, 'credit' => 0,
             'description'  => $expense->description],
        ];

        if ($vat > 0 && !$expense->is_zero_rated) {
            $vatInput = $this->account('1180');
            if ($vatInput) {
                $lines[] = ['account_code' => '1180', 'debit' => $vat, 'credit' => 0,
                            'description'  => "VAT input — {$expense->expense_number}"];
            } else {
                // Fallback: fold VAT into expense line if 1180 not seeded yet
                $lines[0]['debit'] = $total;
            }
        }

        $lines[] = ['account_code' => $bankCoa->code, 'debit' => 0, 'credit' => $total,
                    'description'  => "Payment via {$bankAccount->name}"];

        $je = $this->createAndPost(
            "Expense — {$expense->expense_number}: {$expense->description}",
            'expense',
            $expense->id,
            $lines,
            $expense->expense_date->toDateString(),
            $expense->created_by
        );

        if ($je) {
            $bankAccount->syncCurrentBalance();
            $expense->update(['journal_entry_id' => $je->id, 'status' => 'posted']);
        }

        return $je;
    }

    // ─── FUEL LOG — Auto Expense + JE ────────────────────────────────

    /**
     * When a fuel log is saved (if bank_account_id is set on the log):
     *   DR 5110 Fuel Expense   (total_cost)
     *   CR bank_account COA    (total_cost)
     *
     * Also auto-creates an Expense record linked to this fuel log.
     */
    public function onFuelLogged(FuelLog $fuelLog, ?int $bankAccountId = null): ?JournalEntry
    {
        $bankAccount = $bankAccountId ? BankAccount::find($bankAccountId) : null;
        if (!$bankAccount || !$bankAccount->account_id) return null;

        $bankCoa = Account::find($bankAccount->account_id);
        if (!$bankCoa) return null;

        $total = (float) $fuelLog->total_cost;
        if ($total <= 0) return null;

        // Create the Expense record
        $fuelCat = \App\Models\ExpenseCategory::whereHas('account', fn($q) => $q->where('code', '5110'))->first();
        $expense = Expense::create([
            'expense_category_id' => $fuelCat?->id,
            'bank_account_id'     => $bankAccount->id,
            'description'         => "Fuel — {$fuelLog->genset->asset_number} — " . $fuelLog->fuelled_at->format('d M Y'),
            'amount'              => $total,
            'vat_amount'          => 0,
            'total_amount'        => $total,
            'is_zero_rated'       => true,   // Fuel is VAT-exempt
            'expense_date'        => $fuelLog->fuelled_at->toDateString(),
            'source_type'         => 'fuel_log',
            'source_id'           => $fuelLog->id,
            'status'              => 'approved',
            'created_by'          => $fuelLog->created_by,
        ]);

        return $this->onExpensePosted($expense);
    }

    // ─── MAINTENANCE — Auto Expense + JE ─────────────────────────────

    /**
     * When a maintenance record is completed with a cost:
     *   DR 5120 Maintenance Expense  (cost)
     *   CR 2110 AP                   (cost)   [if payable to supplier]
     *   — or —
     *   CR bank_account COA          (cost)   [if paid directly]
     */
    public function onMaintenanceCompleted(MaintenanceRecord $record, ?int $bankAccountId = null): ?JournalEntry
    {
        $cost = (float) $record->cost;
        if ($cost <= 0) return null;

        $maintCat = \App\Models\ExpenseCategory::whereHas('account', fn($q) => $q->where('code', '5120'))->first();

        if ($bankAccountId) {
            $bankAccount = BankAccount::find($bankAccountId);
            if (!$bankAccount || !$bankAccount->account_id) return null;
            $bankCoa = Account::find($bankAccount->account_id);
            if (!$bankCoa) return null;

            $expense = Expense::create([
                'expense_category_id' => $maintCat?->id,
                'bank_account_id'     => $bankAccount->id,
                'description'         => "Maintenance — {$record->maintenance_number}: {$record->title}",
                'amount'              => $cost,
                'total_amount'        => $cost,
                'expense_date'        => ($record->completed_date ?? now())->toDateString(),
                'source_type'         => 'maintenance',
                'source_id'           => $record->id,
                'status'              => 'approved',
                'created_by'          => auth()->id(),
            ]);

            return $this->onExpensePosted($expense);
        }

        // Post to AP (no bank account — charged to supplier)
        $maintAccount = $this->account('5120');
        if (!$maintAccount) return null;

        return $this->createAndPost(
            "Maintenance — {$record->maintenance_number}: {$record->title}",
            'expense',
            $record->id,
            [
                ['account_code' => '5120', 'debit' => $cost, 'credit' => 0,     'description' => $record->title],
                ['account_code' => '2110', 'debit' => 0,      'credit' => $cost, 'description' => 'Maintenance AP'],
            ],
            ($record->completed_date ?? now())->toDateString(),
            auth()->id()
        );
    }

    // ─── CASH REQUEST — Disbursement JE ──────────────────────────────

    /**
     * When a cash request is disbursed (paid):
     *   DR 1160 Staff Advances       (total_amount)
     *   CR [actual bank account COA] (total_amount)
     *
     * Uses the bank_account already saved on the CashRequest.
     */
    public function onCashRequestDisbursed(CashRequest $cr): ?JournalEntry
    {
        $cr->load(['bankAccount', 'items.expenseCategory.account']);
        $bankAccount = $cr->bankAccount;
        if (!$bankAccount || !$bankAccount->account_id) return null;

        $bankCoa = Account::find($bankAccount->account_id);
        if (!$bankCoa) return null;

        $lines      = [];
        $totalNet   = 0;
        $totalVat   = 0;

        foreach ($cr->items as $item) {
            $net = round((float) $item->estimated_amount, 2);
            $vat = round((float) ($item->vat_amount ?? 0), 2);
            if ($net <= 0) continue;

            $acctCode = $item->expenseCategory?->account?->code ?? '5240';
            $lines[]  = [
                'account_code' => $acctCode,
                'debit'        => $net,
                'credit'       => 0,
                'description'  => $item->description,
            ];
            $totalNet += $net;
            $totalVat += $vat;
        }

        if (empty($lines)) {
            // Fallback: single line from header category
            $acctCode = $cr->expenseCategory?->account?->code ?? '5240';
            $totalNet = round((float) $cr->amount ?: (float) $cr->total_amount, 2);
            $lines[]  = ['account_code' => $acctCode, 'debit' => $totalNet, 'credit' => 0, 'description' => $cr->purpose];
            $totalVat = round((float) $cr->vat_amount, 2);
        }

        if ($totalVat > 0) {
            $lines[] = [
                'account_code' => '1180',
                'debit'        => $totalVat,
                'credit'       => 0,
                'description'  => "VAT input — {$cr->request_number}",
            ];
        }

        $totalGross = round($totalNet + $totalVat, 2);
        $lines[]    = [
            'account_code' => $bankCoa->code,
            'debit'        => 0,
            'credit'       => $totalGross,
            'description'  => "Cash disbursed — {$cr->request_number}",
        ];

        return $this->createAndPost(
            "Cash request — {$cr->request_number}: {$cr->purpose}",
            'cash_request',
            $cr->id,
            $lines,
            $cr->expense_date?->toDateString() ?? now()->toDateString(),
            auth()->id()
        );
    }

    /**
     * When a cash request is retired (actuals submitted):
     * Posts a VARIANCE-ONLY journal entry correcting the original disbursement.
     *   - Per item: DR/CR expense account by (actual – estimated) net delta
     *   - VAT variance: DR/CR 1180 VAT Input
     *   - Offset:  DR bank (under-spent / surplus returned) or CR bank (over-spent)
     * Returns [JournalEntry|null, bool $hasVariance].
     * hasVariance=false means actual == estimated (no JE needed).
     * hasVariance=true + null JE means config error (missing bank COA).
     */
    public function onCashRequestRetired(CashRequest $cr): array
    {
        $cr->loadMissing(['items.expenseCategory.account', 'bankAccount']);

        // Compute estimated and actual gross totals first (needed to detect zero variance
        // before touching the bank account, so we can return early cleanly)
        $estimatedVat = 0;
        $actualVat    = 0;

        foreach ($cr->items as $item) {
            $estimatedVat += (float) ($item->vat_amount ?? 0);
            $actNet = (float) ($item->actual_amount ?? $item->estimated_amount);
            $actualVat += $item->is_zero_rated ? 0 : round($actNet * 0.18, 2);
        }

        $estimatedGross = round(
            $cr->items->sum(fn($i) => (float) $i->estimated_amount) + $estimatedVat, 2
        );
        $actualGross = round(
            $cr->items->sum(fn($i) => (float) ($i->actual_amount ?? $i->estimated_amount)) + $actualVat, 2
        );

        $grossVariance = round($actualGross - $estimatedGross, 2);

        if (abs($grossVariance) < 0.01) {
            return [null, false]; // No variance — nothing to post
        }

        // Variance exists — now check bank account config
        $bankAccount = $cr->bankAccount;
        if (!$bankAccount || !$bankAccount->account_id) return [null, true];

        $bankCoa = Account::find($bankAccount->account_id);
        if (!$bankCoa) return [null, true];

        $lines = [];

        // Per-item net variance
        foreach ($cr->items as $item) {
            $estNet = (float) $item->estimated_amount;
            $actNet = (float) ($item->actual_amount ?? $estNet);
            $delta  = round($actNet - $estNet, 2);

            if (abs($delta) < 0.01) continue;

            $acctCode = $item->expenseCategory?->account?->code ?? '5240';
            if ($delta > 0) {
                $lines[] = ['account_code' => $acctCode, 'debit' => $delta, 'credit' => 0, 'description' => "Over-spend: {$item->description}"];
            } else {
                $lines[] = ['account_code' => $acctCode, 'debit' => 0, 'credit' => abs($delta), 'description' => "Under-spend: {$item->description}"];
            }
        }

        // VAT variance
        $vatVariance = round($actualVat - $estimatedVat, 2);
        if (abs($vatVariance) >= 0.01) {
            if ($vatVariance > 0) {
                $lines[] = ['account_code' => '1180', 'debit' => $vatVariance, 'credit' => 0, 'description' => "VAT variance — {$cr->request_number}"];
            } else {
                $lines[] = ['account_code' => '1180', 'debit' => 0, 'credit' => abs($vatVariance), 'description' => "VAT variance — {$cr->request_number}"];
            }
        }

        // Offsetting bank entry
        if ($grossVariance > 0) {
            $lines[] = ['account_code' => $bankCoa->code, 'debit' => 0, 'credit' => $grossVariance, 'description' => "Over-spend settled — {$cr->request_number}"];
        } else {
            $lines[] = ['account_code' => $bankCoa->code, 'debit' => abs($grossVariance), 'credit' => 0, 'description' => "Surplus returned — {$cr->request_number}"];
        }

        $je = $this->createAndPost(
            "Cash request variance — {$cr->request_number}: {$cr->purpose}",
            'cash_request',
            $cr->id,
            $lines,
            now()->toDateString(),
            auth()->id()
        );

        return [$je, true];
    }

    // ─── CREDIT NOTE ─────────────────────────────────────────────────

    /**
     * When a credit note is issued:
     *   DR 4100 Revenue (or discount)   (amount)
     *   DR 2120 VAT Payable             (vat_amount)  [if any]
     *   CR 1140 Accounts Receivable     (total_amount)
     */
    public function onCreditNoteIssued(CreditNote $cn): ?JournalEntry
    {
        $amount  = (float) $cn->amount;
        $vat     = (float) $cn->vat_amount;
        $total   = (float) $cn->total_amount;

        $lines = [
            ['account_code' => '4100', 'debit' => $amount, 'credit' => 0,      'description' => "Credit note — {$cn->cn_number}"],
            ['account_code' => '1140', 'debit' => 0,        'credit' => $total, 'description' => "AR reduced — {$cn->cn_number}"],
        ];
        if ($vat > 0) {
            $lines[] = ['account_code' => '2120', 'debit' => $vat, 'credit' => 0, 'description' => "VAT reversed — {$cn->cn_number}"];
        }

        return $this->createAndPost(
            "Credit note issued — {$cn->cn_number}",
            'credit_note',
            $cn->id,
            $lines,
            $cn->issued_date->toDateString(),
            $cn->issued_by
        );
    }

    /** Credit-note value beyond what the invoice still owed becomes a customer credit: DR 1140 / CR 2150. */
    public function onCreditNoteExcess(CreditNote $cn, CustomerDeposit $dep, float $excess): ?JournalEntry
    {
        return $this->createAndPost("Credit balance from {$cn->cn_number}", 'customer_deposit', $dep->id, [
            ['account_code' => '1140', 'debit' => $excess, 'credit' => 0, 'description' => "Over-credit moved out of AR — {$cn->cn_number}"],
            ['account_code' => '2150', 'debit' => 0, 'credit' => $excess, 'description' => "Customer credit — {$cn->cn_number}"],
        ], $cn->issued_date->toDateString(), $cn->issued_by);
    }

    // ─── DEBIT NOTE ──────────────────────────────────────────────────

    /**
     * When a debit note is issued (extra charge on an invoice):
     *   DR 1140 Accounts Receivable  (total_amount)
     *   CR 4100 Revenue              (amount)
     *   CR 2120 VAT Payable          (vat_amount)  [if any]
     */
    public function onDebitNoteIssued(DebitNote $dn): ?JournalEntry
    {
        $lines = [
            ['account_code' => '1140', 'debit' => (float) $dn->total_amount, 'credit' => 0, 'description' => "AR increased — {$dn->dn_number}"],
            ['account_code' => '4100', 'debit' => 0, 'credit' => (float) $dn->amount, 'description' => "Debit note — {$dn->dn_number}"],
        ];
        if ((float) $dn->vat_amount > 0) {
            $lines[] = ['account_code' => '2120', 'debit' => 0, 'credit' => (float) $dn->vat_amount, 'description' => "VAT charged — {$dn->dn_number}"];
        }

        return $this->createAndPost("Debit note issued — {$dn->dn_number}", 'debit_note', $dn->id, $lines,
            $dn->issued_date->toDateString(), $dn->issued_by);
    }

    // ─── CUSTOMER DEPOSITS ───────────────────────────────────────────

    /** Cash received in advance: DR bank / CR 2150 Customer Deposits (liability). */
    public function onCustomerDepositReceived(CustomerDeposit $dep): ?JournalEntry
    {
        $bankCoa = Account::find($dep->bankAccount?->account_id);
        if (!$bankCoa) return null;

        $je = $this->createAndPost("Customer deposit received — {$dep->deposit_number}", 'customer_deposit', $dep->id, [
            ['account_code' => $bankCoa->code, 'debit' => (float) $dep->amount, 'credit' => 0, 'description' => "Deposit {$dep->deposit_number}"],
            ['account_code' => '2150', 'debit' => 0, 'credit' => (float) $dep->amount, 'description' => "Deposit held — {$dep->deposit_number}"],
        ], $dep->received_date->toDateString(), $dep->created_by, $dep->reference);

        if ($je) $dep->bankAccount->syncCurrentBalance();
        return $je;
    }

    /** Deposit used to pay an invoice: DR 2150 / CR 1140 Accounts Receivable. */
    public function onCustomerDepositApplied(CustomerDeposit $dep, Invoice $invoice, float $amount, string $date, ?int $userId): ?JournalEntry
    {
        return $this->createAndPost("Deposit {$dep->deposit_number} applied to {$invoice->invoice_number}", 'customer_deposit', $dep->id, [
            ['account_code' => '2150', 'debit' => $amount, 'credit' => 0, 'description' => "Deposit applied — {$dep->deposit_number}"],
            ['account_code' => '1140', 'debit' => 0, 'credit' => $amount, 'description' => "AR settled — {$invoice->invoice_number}"],
        ], $date, $userId);
    }

    /** Deposit returned to the customer: DR 2150 / CR bank. */
    public function onCustomerDepositRefunded(CustomerDeposit $dep, BankAccount $bank, float $amount, string $date, ?int $userId): ?JournalEntry
    {
        $bankCoa = Account::find($bank->account_id);
        if (!$bankCoa) return null;

        $je = $this->createAndPost("Deposit {$dep->deposit_number} refunded", 'customer_deposit', $dep->id, [
            ['account_code' => '2150', 'debit' => $amount, 'credit' => 0, 'description' => "Deposit refunded — {$dep->deposit_number}"],
            ['account_code' => $bankCoa->code, 'debit' => 0, 'credit' => $amount, 'description' => "Refund via {$bank->name}"],
        ], $date, $userId);

        if ($je) $bank->syncCurrentBalance();
        return $je;
    }

    // ─── STOCK OUT (Maintenance use) ─────────────────────────────────

    /**
     * When inventory items are used in maintenance (stock movement 'out'):
     *   DR 5130 Parts & Consumables  (total cost)
     *   CR 1150 Inventory Asset      (total cost)
     */
    public function onStockUsedForMaintenance(float $cost, int $maintenanceRecordId, ?int $userId = null): ?JournalEntry
    {
        if ($cost <= 0) return null;

        return $this->createAndPost(
            "Parts used in maintenance",
            'expense',
            $maintenanceRecordId,
            [
                ['account_code' => '5130', 'debit' => $cost, 'credit' => 0,     'description' => 'Parts consumed'],
                ['account_code' => '1150', 'debit' => 0,      'credit' => $cost, 'description' => 'Inventory reduced'],
            ],
            now()->toDateString(),
            $userId
        );
    }

    // ─── WRITE-OFF / BAD DEBT ─────────────────────────────────────────

    /**
     * When a disputed invoice is written off:
     *   DR 5320 Bad Debt Expense  (total)
     *   CR 1140 Accounts Receivable (total)
     */
    public function onInvoiceWrittenOff(Invoice $invoice): ?JournalEntry
    {
        $total = (float) ($invoice->total_amount - $invoice->amount_paid);
        if ($total <= 0) return null;

        return $this->createAndPost(
            "Write-off {$invoice->invoice_number}",
            'invoice',
            $invoice->id,
            [
                ['account_code' => '5320', 'debit' => $total, 'credit' => 0,      'description' => 'Bad debt written off'],
                ['account_code' => '1140', 'debit' => 0,       'credit' => $total, 'description' => 'AR written off'],
            ],
            now()->toDateString(),
            auth()->id()
        );
    }

    // ─── GENSET CAPITALIZATION — Fixed Asset ──────────────────────────

    /**
     * When a genset is added to the fleet with a purchase price:
     *   DR 1210 Generator Fleet — Cost  (purchase_price)
     *   CR bank_account COA             (if paid from bank account)
     *   — or —
     *   CR 2210 Loans Payable           (if financed / no bank account)
     */
    public function onGensetCapitalized(Genset $genset, ?int $bankAccountId = null): ?JournalEntry
    {
        $cost = (float) $genset->purchase_price;
        if ($cost <= 0) return null;

        $date = $genset->purchase_date?->toDateString() ?? now()->toDateString();

        if ($bankAccountId) {
            $bankAccount = BankAccount::find($bankAccountId);
            if (!$bankAccount || !$bankAccount->account_id) return null;

            $bankCoa = Account::find($bankAccount->account_id);
            if (!$bankCoa) return null;

            $je = $this->createAndPost(
                "Genset capitalized — {$genset->asset_number}",
                'genset',
                $genset->id,
                [
                    ['account_code' => '1210',         'debit' => $cost, 'credit' => 0,     'description' => "Fleet — {$genset->asset_number}: {$genset->name}"],
                    ['account_code' => $bankCoa->code, 'debit' => 0,     'credit' => $cost, 'description' => "Purchase — {$genset->asset_number}"],
                ],
                $date,
                auth()->id()
            );

            if ($je) {
                $bankAccount->syncCurrentBalance();
            }

            return $je;
        }

        // Financed — credit Loans Payable
        return $this->createAndPost(
            "Genset capitalized (financed) — {$genset->asset_number}",
            'genset',
            $genset->id,
            [
                ['account_code' => '1210', 'debit' => $cost, 'credit' => 0,     'description' => "Fleet — {$genset->asset_number}: {$genset->name}"],
                ['account_code' => '2210', 'debit' => 0,     'credit' => $cost, 'description' => "Loan for — {$genset->asset_number}"],
            ],
            $date,
            auth()->id()
        );
    }

    // ─── EXTERNAL ACCOUNT TOP-UP ─────────────────────────────────────

    /**
     * Direct external cash injection into a bank account.
     * This is not an internal transfer, so no FX conversion is applied.
     * The deposit is treated as a funding source from a liability/equity account.
     */
    public function onAccountTopUp(BankAccount $bankAccount, float $amount, string $source, ?string $date = null, ?string $description = null): ?JournalEntry
    {
        if (!$bankAccount->account_id || $amount <= 0) return null;

        $bankCoa = Account::find($bankAccount->account_id);
        if (!$bankCoa) return null;

        $fundingAccount = Account::whereIn('code', ['2210', '3100', '3110'])
            ->where('is_active', true)
            ->first()
            ?? Account::where('type', 'equity')->where('is_active', true)->first()
            ?? Account::where('type', 'liability')->where('is_active', true)->first();

        if (!$fundingAccount) return null;

        $topupDate = $date ?? now()->toDateString();
        $topupDescription = $description ?? "Account top-up via {$source}";

        return $this->createAndPost(
            $topupDescription,
            'bank_account_topup',
            (int) $bankAccount->id,
            [
                ['account_code' => $bankCoa->code, 'debit' => $amount, 'credit' => 0, 'description' => "External deposit to {$bankAccount->name} ({$source})"],
                ['account_code' => $fundingAccount->code, 'debit' => 0, 'credit' => $amount, 'description' => "Funding source — {$source}"],
            ],
            $topupDate,
            auth()->id()
        );
    }

    // ─── ACCOUNT TRANSFER ─────────────────────────────────────────────

    /**
     * Internal transfer between two bank/cash accounts.
     * DR destination COA account / CR source COA account.
     */
    public function onAccountTransfer(\App\Models\AccountTransfer $transfer): ?JournalEntry
    {
        $from = BankAccount::with('account')->find($transfer->from_bank_account_id);
        $to   = BankAccount::with('account')->find($transfer->to_bank_account_id);

        if (!$from?->account || !$to?->account) return null;

        $fromAmt = (float) $transfer->amount;
        $toAmt   = $transfer->to_amount ? (float) $transfer->to_amount : $fromAmt;
        $isFx    = $transfer->isFxTransfer();

        // JE debit/credit must always be in TZS (functional currency).
        // For FX transfers exactly one side is TZS — use that side's amount.
        // from_currency=TZS → TZS→FX: tzsAmt = fromAmt, foreignAmt = toAmt
        // to_currency=TZS   → FX→TZS: tzsAmt = toAmt,   foreignAmt = fromAmt
        if ($isFx) {
            if ($transfer->from_currency === 'TZS') {
                $tzsAmt        = $fromAmt;
                $foreignAmt    = $toAmt;
                $foreignCur    = $transfer->to_currency;
                $toIsForeign   = true;
                $fromIsForeign = false;
            } else {
                $tzsAmt        = $toAmt;
                $foreignAmt    = $fromAmt;
                $foreignCur    = $transfer->from_currency;
                $toIsForeign   = false;
                $fromIsForeign = true;
            }
        } else {
            $tzsAmt = $fromAmt;
            $foreignAmt = null;
            $foreignCur = null;
            $toIsForeign   = false;
            $fromIsForeign = false;
        }

        $rateNote = $isFx && $transfer->exchange_rate
            ? " @ {$transfer->from_currency}/{$transfer->to_currency} " . number_format((float)$transfer->exchange_rate, 4)
            : '';

        $desc = $transfer->description
            ? "Transfer: {$from->name} → {$to->name} — {$transfer->description}{$rateNote}"
            : "Transfer: {$from->name} → {$to->name}{$rateNote}";

        $fromDesc = $isFx
            ? "{$transfer->from_currency} " . number_format($fromAmt, 2)
              . " → {$transfer->to_currency} " . number_format($toAmt, 2)
              . " (Rate: " . number_format((float) $transfer->exchange_rate, 4) . ")"
            : null;

        return $this->createAndPost(
            $desc,
            'account_transfer',
            $transfer->id,
            [
                [
                    'account_code'   => $to->account->code,
                    'debit'          => $tzsAmt,
                    'credit'         => 0,
                    'description'    => "Received from {$from->name}" . ($fromDesc ? " — {$fromDesc}" : ''),
                    'currency'       => $toIsForeign ? $foreignCur : null,
                    'foreign_amount' => $toIsForeign ? $foreignAmt : null,
                ],
                [
                    'account_code'   => $from->account->code,
                    'debit'          => 0,
                    'credit'         => $tzsAmt,
                    'description'    => "Transferred to {$to->name}" . ($fromDesc ? " — {$fromDesc}" : ''),
                    'currency'       => $fromIsForeign ? $foreignCur : null,
                    'foreign_amount' => $fromIsForeign ? $foreignAmt : null,
                ],
            ],
            $transfer->transfer_date->toDateString(),
            auth()->id(),
            $transfer->reference
        );
    }
}
