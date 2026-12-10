<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DebitNote;
use App\Models\Invoice;
use App\Models\UserActivityLog;
use App\Services\JournalEntryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DebitNoteController extends Controller
{
    public function index(Request $request)
    {
        $query = DebitNote::with(['client', 'invoice'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn($q) => $q->where('dn_number', 'like', "%{$s}%")->orWhere('reason', 'like', "%{$s}%")
                ->orWhereHas('client', fn($c) => $c->where('full_name', 'like', "%{$s}%")->orWhere('company_name', 'like', "%{$s}%")));
        }

        $debitNotes = $query->paginate(25)->withQueryString();
        $totals = [];
        foreach (['draft', 'issued', 'voided'] as $s) {
            $totals[$s]             = DebitNote::where('status', $s)->count();
            $totals[$s . '_amount'] = DebitNote::where('status', $s)->sum('total_amount');
        }

        return view('admin.accounting.debit-notes.index', compact('debitNotes', 'totals'));
    }

    public function create(Request $request)
    {
        $invoices = Invoice::with('client')->whereIn('status', ['sent', 'partially_paid', 'paid'])
            ->where('currency', 'TZS')->orderByDesc('invoice_number')->get();
        $selected = $request->input('invoice_id');

        return view('admin.accounting.debit-notes.create', compact('invoices', 'selected'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'invoice_id'  => 'required|exists:invoices,id',
            'reason'      => 'required|string|max:500',
            'amount'      => 'required|numeric|min:0.01',
            'vat_amount'  => 'nullable|numeric|min:0',
            'issued_date' => 'required|date',
            'notes'       => 'nullable|string',
        ]);

        $invoice = Invoice::findOrFail($data['invoice_id']);
        if ($invoice->currency !== 'TZS') {
            return back()->withInput()->withErrors(['invoice_id' => 'Debit notes are supported for TZS invoices only.']);
        }

        $data['client_id']    = $invoice->client_id;
        $data['vat_amount']   = $data['vat_amount'] ?? 0;
        $data['total_amount'] = $data['amount'] + $data['vat_amount'];
        $data['status']       = 'draft';
        $data['issued_by']    = auth()->id();

        $dn = DebitNote::create($data);
        UserActivityLog::record(auth()->id(), 'created', 'Created debit note ' . $dn->dn_number, DebitNote::class, $dn->id);

        return redirect()->route('admin.accounting.debit-notes.show', $dn)->with('success', 'Debit note saved as draft.');
    }

    public function show(DebitNote $debitNote)
    {
        $debitNote->load(['client', 'invoice', 'issuedBy', 'journalEntry.lines.account']);
        return view('admin.accounting.debit-notes.show', compact('debitNote'));
    }

    /** Issue: post the JE and add the charge to the invoice total. */
    public function issue(DebitNote $debitNote)
    {
        if ($debitNote->status !== 'draft') {
            return back()->with('error', 'Only draft debit notes can be issued.');
        }
        $invoice = $debitNote->invoice;
        if (!in_array($invoice->status, ['sent', 'partially_paid', 'paid'])) {
            return back()->with('error', 'The linked invoice is ' . $invoice->status . '; a debit note cannot be issued against it.');
        }

        try {
            $je = DB::transaction(function () use ($debitNote, $invoice) {
                $je = app(JournalEntryService::class)->onDebitNoteIssued($debitNote);
                if (!$je) {
                    throw new \RuntimeException('Could not post the journal entry (check accounts 1140, 4100, 2120 and the open period).');
                }

                $newTotal = (float) $invoice->total_amount + (float) $debitNote->total_amount;
                $invoice->update([
                    'total_amount' => $newTotal,
                    'status'       => (float) $invoice->amount_paid >= $newTotal ? 'paid' : ((float) $invoice->amount_paid > 0 ? 'partially_paid' : $invoice->status),
                ]);
                $debitNote->update(['status' => 'issued', 'journal_entry_id' => $je->id]);
                return $je;
            });
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        UserActivityLog::record(auth()->id(), 'issued', 'Issued debit note ' . $debitNote->dn_number . ' (JE: ' . $je->entry_number . ')', DebitNote::class, $debitNote->id);

        return back()->with('success', "Debit note issued (JE: {$je->entry_number}). Invoice {$invoice->invoice_number} total increased.");
    }

    public function void(DebitNote $debitNote)
    {
        if (!in_array($debitNote->status, ['draft', 'issued'])) {
            return back()->with('error', 'Cannot void this debit note.');
        }

        DB::transaction(function () use ($debitNote) {
            if ($debitNote->status === 'issued') {
                $je = $debitNote->journalEntry;
                if ($je && $je->status === 'posted' && !$je->is_reversed) {
                    $je->reverse('Debit note voided', auth()->id());
                }
                $invoice = $debitNote->invoice;
                $newTotal = max(0, (float) $invoice->total_amount - (float) $debitNote->total_amount);
                $paid = (float) $invoice->amount_paid;
                $invoice->update([
                    'total_amount' => $newTotal,
                    'status'       => $paid <= 0 ? 'sent' : ($paid >= $newTotal ? 'paid' : 'partially_paid'),
                ]);
            }
            $debitNote->update(['status' => 'voided']);
        });

        UserActivityLog::record(auth()->id(), 'voided', 'Voided debit note ' . $debitNote->dn_number, DebitNote::class, $debitNote->id);

        return back()->with('success', 'Debit note voided.');
    }
}
