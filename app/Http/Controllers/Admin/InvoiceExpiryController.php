<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\InvoiceDueExtension;
use App\Models\UserActivityLog;
use App\Services\JournalEntryService;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceExpiryController extends Controller
{
    public function index(Request $request)
    {
        $user   = auth()->user();
        $seeAll = PermissionService::can($user, 'view_all_invoices');
        $scope  = fn ($q) => $seeAll ? $q : $q->where('created_by', $user->id);
        $today  = now()->toDateString();

        $with = ['client', 'booking'];

        $pending = $scope(Invoice::with($with)->pendingExpiry())->orderBy('due_date')->get();

        $dueSoon = $scope(Invoice::with($with)->whereIn('status', ['sent', 'partially_paid'])
            ->whereDate('due_date', '>=', $today)
            ->whereDate('due_date', '<=', now()->addDays(Invoice::DUE_SOON_DAYS)->toDateString()))
            ->orderBy('due_date')->get();

        // Overdue but partly paid: cannot expire automatically, can only be extended or chased
        $partial = $scope(Invoice::with($with)->where('status', 'partially_paid')->whereDate('due_date', '<', $today))
            ->orderBy('due_date')->get();

        $expired = $scope(Invoice::with(['client', 'booking', 'dueExtensions'])->where('status', 'expired'))
            ->orderByDesc('expired_at')->get();

        $tab = in_array($request->get('tab'), ['pending', 'due_soon', 'partial', 'expired']) ? $request->get('tab') : 'pending';

        return view('admin.invoices.expiry', compact('pending', 'dueSoon', 'partial', 'expired', 'tab'));
    }

    public function confirm(Request $request, Invoice $invoice, JournalEntryService $je)
    {
        $data = $request->validate(['expiry_reason' => 'nullable|string|max:255']);

        if (! Invoice::pendingExpiry()->whereKey($invoice->id)->exists()) {
            return back()->with('error', 'Only unpaid, past-due invoices can be expired.');
        }

        DB::transaction(function () use ($invoice, $data, $je) {
            $invoice->update([
                'status'        => 'expired',
                'expired_at'    => now(),
                'expired_by'    => auth()->id(),
                'expiry_reason' => $data['expiry_reason'] ?? 'Not paid by due date',
            ]);
            $je->onInvoiceVoided($invoice, 'expired');
        });

        UserActivityLog::record(auth()->id(), 'voided', 'Expired invoice ' . $invoice->invoice_number, Invoice::class, $invoice->id);

        return back()->with('success', "Invoice {$invoice->invoice_number} marked as expired and removed from receivables.");
    }

    public function extend(Request $request, Invoice $invoice)
    {
        if (! in_array($invoice->status, ['draft', 'sent', 'partially_paid', 'disputed'])) {
            return back()->with('error', 'The due date of this invoice cannot be changed.');
        }

        $data = $request->validate([
            'new_due_date' => 'required|date|after_or_equal:today',
            'reason'       => 'nullable|string|max:255',
        ]);

        $this->moveDueDate($invoice, $data['new_due_date'], $data['reason'] ?? null);

        return back()->with('success', 'Due date moved to ' . $invoice->due_date->format('d M Y') . '.');
    }

    public function reinstate(Request $request, Invoice $invoice, JournalEntryService $je)
    {
        if ($invoice->status !== 'expired') {
            return back()->with('error', 'Only expired invoices can be reinstated.');
        }

        $data = $request->validate([
            'new_due_date' => 'required|date|after_or_equal:today',
            'reason'       => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($invoice, $data, $je) {
            $invoice->update(['status' => 'sent', 'expired_at' => null, 'expired_by' => null, 'expiry_reason' => null]);
            $this->moveDueDate($invoice, $data['new_due_date'], $data['reason'] ?? 'Reinstated after expiry');
            $je->onInvoiceReinstated($invoice);
        });

        UserActivityLog::record(auth()->id(), 'updated', 'Reinstated expired invoice ' . $invoice->invoice_number, Invoice::class, $invoice->id);

        return redirect()->route('admin.invoices.show', $invoice)->with('success', 'Invoice reinstated and back in receivables.');
    }

    private function moveDueDate(Invoice $invoice, string $newDate, ?string $reason): void
    {
        InvoiceDueExtension::create([
            'invoice_id'   => $invoice->id,
            'old_due_date' => $invoice->due_date,
            'new_due_date' => $newDate,
            'reason'       => $reason,
            'created_by'   => auth()->id(),
        ]);

        $invoice->update([
            'due_date'           => $newDate,
            'payment_terms_days' => max(0, (int) $invoice->issue_date->diffInDays($newDate, false)),
        ]);

        UserActivityLog::record(
            auth()->id(), 'updated',
            "Moved due date of {$invoice->invoice_number} to {$invoice->due_date->format('d M Y')}" . ($reason ? ": {$reason}" : ''),
            Invoice::class, $invoice->id
        );
    }
}
