<?php

namespace App\Console\Commands;

use App\Models\AppNotification;
use App\Models\Invoice;
use Illuminate\Console\Command;

class CheckInvoiceExpiry extends Command
{
    protected $signature = 'invoices:check-expiry';

    protected $description = 'Alert on invoices that are due soon or past due and waiting for expiry confirmation';

    public function handle(): int
    {
        $today = now()->toDateString();

        $dueSoon = Invoice::with('client')
            ->whereIn('status', ['sent', 'partially_paid'])
            ->whereDate('due_date', '>=', $today)
            ->whereDate('due_date', '<=', now()->addDays(Invoice::DUE_SOON_DAYS)->toDateString())
            ->get();

        foreach ($dueSoon as $invoice) {
            $days = (int) now()->startOfDay()->diffInDays($invoice->due_date->startOfDay(), false);
            $this->alertOnce(
                'invoice_due_soon', $invoice,
                "Invoice {$invoice->invoice_number} " . ($days === 0 ? 'is due today' : "is due in {$days} day(s)"),
                ($invoice->client?->display_name ?? $invoice->client?->name ?? 'Client') . " — balance {$invoice->currency} " . number_format($invoice->balance_due, 2)
            );
        }

        $pending = Invoice::with('client')->pendingExpiry()->get();

        foreach ($pending as $invoice) {
            $this->alertOnce(
                'invoice_expiry_pending', $invoice,
                "Invoice {$invoice->invoice_number} is past due — confirm expiry or extend",
                ($invoice->client?->display_name ?? $invoice->client?->name ?? 'Client') . ' — due ' . $invoice->due_date->format('d M Y')
            );
        }

        $this->info("Due soon: {$dueSoon->count()}, pending expiry: {$pending->count()}");

        return self::SUCCESS;
    }

    /** One alert per invoice, per due date, per stage — so extending the date re-arms it. */
    private function alertOnce(string $type, Invoice $invoice, string $title, string $body): void
    {
        // The link doubles as the dedupe key, so the invoice and due date are encoded in it
        $link = route('admin.invoices.expiry', [
            'tab' => $type === 'invoice_due_soon' ? 'due_soon' : 'pending',
            'inv' => $invoice->id,
            'due' => $invoice->due_date->toDateString(),
        ]);

        if (AppNotification::where('type', $type)->where('link', $link)->exists()) {
            return;
        }

        AppNotification::notify(null, $type, $title, $body, $link, 'invoice');
    }
}
