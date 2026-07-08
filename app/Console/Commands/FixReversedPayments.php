<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\JournalEntry;
use App\Services\JournalEntryService;
use Illuminate\Console\Command;

/**
 * One-time repair command for invoice payments that were reversed before
 * the bug-fix (2026-07-08). Those reversals:
 *   - did NOT post a counter journal entry
 *   - did NOT decrement the bank account balance
 *   - left the invoice status as 'paid' (recalculatePayments had a bug)
 *
 * Usage (on the server):
 *   php artisan payments:fix-reversed              -- dry-run, shows what would change
 *   php artisan payments:fix-reversed --commit     -- actually applies the fixes
 *   php artisan payments:fix-reversed --invoice=INV-2026-0002 --commit
 */
class FixReversedPayments extends Command
{
    protected $signature = 'payments:fix-reversed
                            {--invoice= : Limit to a single invoice number}
                            {--commit   : Actually apply the fixes (omit for dry-run)}';

    protected $description = 'Repair reversed invoice payments that missed their counter JE / bank balance update';

    public function handle(JournalEntryService $jeService): int
    {
        $commit  = $this->option('commit');
        $invNum  = $this->option('invoice');

        $this->info($commit ? '🔧 Running in COMMIT mode' : '🔍 Dry-run mode — pass --commit to apply');
        $this->newLine();

        // Find all reversed payments that have NO counter journal entry
        // (source_type = 'payment_reversal', source_id = payment.id)
        $query = InvoicePayment::with(['invoice', 'bankAccount'])
            ->where('is_reversed', true)
            ->whereNotNull('bank_account_id');

        if ($invNum) {
            $query->whereHas('invoice', fn ($q) => $q->where('invoice_number', $invNum));
        }

        $payments = $query->get();

        if ($payments->isEmpty()) {
            $this->warn('No reversed payments found.');
            return 0;
        }

        $fixedCount = 0;

        foreach ($payments as $payment) {
            $invoice = $payment->invoice;
            $label   = sprintf(
                'Payment #%d | %s | %s %s | reversed %s',
                $payment->id,
                $invoice?->invoice_number ?? '?',
                $payment->bankAccount?->currency ?? '',
                number_format($payment->amount, 2),
                $payment->reversed_at?->format('Y-m-d') ?? '?'
            );

            // Check if a counter JE already exists for this reversal
            $hasReversal = JournalEntry::where('source_type', 'payment_reversal')
                ->where('source_id', $payment->id)
                ->exists();

            if ($hasReversal) {
                $this->line("  <fg=gray>SKIP (JE exists):</> {$label}");
                continue;
            }

            $this->line("  <fg=yellow>FIX:</> {$label}");

            if ($commit) {
                // 1. Post the counter JE + decrement bank balance
                $je = $jeService->onPaymentReversed($payment);
                if ($je) {
                    $this->line("       → JE #{$je->id} posted, bank balance decremented");
                } else {
                    $this->warn("       → JE creation skipped (COA not set up for this account) — balance decremented manually");
                    // Even if JE failed, still fix the bank balance
                    $bankAccount = $payment->bankAccount;
                    if ($bankAccount) {
                        $inv     = $payment->invoice;
                        $rate    = $inv ? (float) ($inv->exchange_rate_to_tzs ?? 1.0) : 1.0;
                        $decrement = ($bankAccount->currency !== 'TZS' && $inv && $bankAccount->currency === $inv->currency)
                            ? round((float) $payment->amount, 2)
                            : round((float) $payment->amount * $rate, 2);
                        $bankAccount->decrement('current_balance', $decrement);
                    }
                }

                // 2. Fix invoice status (recalculatePayments now handles paid→reversed correctly)
                if ($invoice) {
                    $before = $invoice->status;
                    $invoice->recalculatePayments();
                    $invoice->refresh();
                    $this->line("       → Invoice status: {$before} → {$invoice->status}");
                }
            }

            $fixedCount++;
        }

        $this->newLine();

        if ($commit) {
            $this->info("✅ Fixed {$fixedCount} payment(s).");
        } else {
            $this->info("Would fix {$fixedCount} payment(s). Run with --commit to apply.");
        }

        return 0;
    }
}
