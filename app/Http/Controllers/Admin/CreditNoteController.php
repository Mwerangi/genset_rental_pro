<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\CreditNote;
use App\Models\CustomerDeposit;
use App\Models\Invoice;
use App\Models\UserActivityLog;
use App\Services\JournalEntryService;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CreditNoteController extends Controller
{
    public function index(Request $request)
    {
        $user   = auth()->user();
        // Full accounting managers see all credit notes; others see only ones they issued
        $seeAll = PermissionService::can($user, 'view_all_credit_notes');

        $query = CreditNote::with(['client', 'invoice', 'issuedBy'])->latest();

        if (!$seeAll) {
            $query->where('issued_by', $user->id);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        if ($request->filled('client_id')) {
            $query->where('client_id', $request->client_id);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('cn_number', 'like', "%{$s}%")
                  ->orWhere('reason', 'like', "%{$s}%")
                  ->orWhereHas('client', fn($q) => $q->where('full_name', 'like', "%{$s}%")
                                                      ->orWhere('company_name', 'like', "%{$s}%"));
            });
        }

        $creditNotes = $query->paginate(25)->withQueryString();
        $clients     = Client::orderBy('full_name')->get(['id', 'full_name', 'company_name']);

        $base   = $seeAll ? CreditNote::query() : CreditNote::where('issued_by', $user->id);
        $totals = [];
        foreach (['draft', 'issued', 'applied', 'voided'] as $s) {
            $totals[$s]             = (clone $base)->where('status', $s)->count();
            $totals[$s . '_amount'] = (clone $base)->where('status', $s)->sum('total_amount');
        }

        return view('admin.accounting.credit-notes.index', compact('creditNotes', 'clients', 'totals', 'seeAll'));
    }

    public function create(Request $request)
    {
        $clients  = Client::orderBy('full_name')->get(['id', 'full_name', 'company_name']);

        // Pre-select invoice if provided
        $invoice = $request->filled('invoice') ? Invoice::find($request->invoice) : null;

        // Paid/partial invoices that can be credited
        $invoices = Invoice::with('client')
                           ->whereIn('status', ['paid', 'partially_paid', 'sent'])
                           ->orderBy('invoice_number', 'desc')
                           ->get();

        return view('admin.accounting.credit-notes.create', compact('clients', 'invoice', 'invoices'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'invoice_id'  => 'nullable|exists:invoices,id',
            'client_id'   => 'required|exists:clients,id',
            'reason'      => 'required|string|max:500',
            'amount'      => 'required|numeric|min:0.01',
            'vat_amount'  => 'nullable|numeric|min:0',
            'issued_date' => 'required|date',
            'notes'       => 'nullable|string',
        ]);

        // If an invoice is linked, enforce client must match — prevent mismatch
        if (!empty($data['invoice_id'])) {
            $invoice = \App\Models\Invoice::find($data['invoice_id']);
            if ($invoice && (int) $invoice->client_id !== (int) $data['client_id']) {
                return back()->withInput()
                    ->withErrors(['client_id' => 'The selected client does not match the invoice\'s client.']);
            }
        }

        $data['total_amount'] = $data['amount'] + ($data['vat_amount'] ?? 0);
        $data['status']       = 'draft';
        $data['issued_by']    = auth()->id();

        $creditNote = CreditNote::create($data);

        UserActivityLog::record(
            auth()->id(), 'created',
            'Created credit note ' . $creditNote->cn_number . ' for ' . ($creditNote->client?->display_name ?? 'client'),
            CreditNote::class, $creditNote->id
        );

        return redirect()->route('admin.accounting.credit-notes.index')
                         ->with('success', 'Credit note saved as draft.');
    }

    public function show(CreditNote $creditNote)
    {
        $user = auth()->user();
        if (!PermissionService::can($user, 'view_all_credit_notes') && $creditNote->issued_by !== $user->id) {
            abort(403, 'You do not have permission to view this credit note.');
        }
        $creditNote->load(['client', 'invoice', 'issuedBy', 'journalEntry.lines.account']);
        return view('admin.accounting.credit-notes.show', compact('creditNote'));
    }

    /**
     * Issue (finalize) a draft credit note — creates the JE.
     * Whatever part of the credit the invoice still owed reduces the invoice; any excess
     * (or the whole amount for a standalone note) becomes a customer credit in 2150.
     */
    public function issue(CreditNote $creditNote)
    {
        if ($creditNote->status !== 'draft') {
            return back()->with('error', 'Only draft credit notes can be issued.');
        }

        try {
            $je = DB::transaction(function () use ($creditNote) {
                $je    = app(JournalEntryService::class)->onCreditNoteIssued($creditNote);
                if (!$je) {
                    throw new \RuntimeException('Could not post the journal entry (check accounts 1140, 4100, 2120 and that the period is open).');
                }
                $total = round((float) $creditNote->total_amount, 2);

                $excess = $total;
                if ($creditNote->invoice_id) {
                    $invoice     = Invoice::lockForUpdate()->find($creditNote->invoice_id);
                    $outstanding = max(0, round((float) $invoice->total_amount - (float) $invoice->amount_paid, 2));
                    $applied     = min($total, $outstanding);
                    $excess      = round($total - $applied, 2);
                    $newPaid     = (float) $invoice->amount_paid + $applied;
                    $invoice->update(['amount_paid' => $newPaid, 'status' => $newPaid >= (float) $invoice->total_amount ? 'paid' : ($newPaid > 0 ? 'partially_paid' : $invoice->status)]);
                }

                if ($excess > 0) {
                    $dep = CustomerDeposit::create([
                        'client_id' => $creditNote->client_id, 'bank_account_id' => null, 'amount' => $excess,
                        'received_date' => $creditNote->issued_date, 'payment_method' => 'credit_note', 'reference' => $creditNote->cn_number,
                        'status' => 'open', 'credit_note_id' => $creditNote->id, 'created_by' => auth()->id(),
                        'notes' => 'Credit balance from ' . $creditNote->cn_number,
                    ]);
                    $exJe = app(JournalEntryService::class)->onCreditNoteExcess($creditNote, $dep, $excess);
                    if (!$exJe) {
                        throw new \RuntimeException('Could not post the customer-credit journal entry (account 2150 missing?).');
                    }
                    $dep->update(['journal_entry_id' => $exJe->id]);
                }

                $creditNote->update([
                    'status'           => $creditNote->invoice_id ? 'applied' : 'issued',
                    'journal_entry_id' => $je->id,
                ]);
                return $je;
            });
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        UserActivityLog::record(
            auth()->id(), 'issued',
            'Issued credit note ' . $creditNote->cn_number . ' (JE: ' . $je->entry_number . ')',
            CreditNote::class, $creditNote->id
        );

        $dep = CustomerDeposit::where('credit_note_id', $creditNote->id)->first();
        return back()->with('success', 'Credit note issued (JE: ' . $je->entry_number . ').'
            . ($dep ? ' ' . number_format($dep->amount, 0) . ($creditNote->invoice_id ? ' exceeded what the invoice owed and' : '') . ' was kept as a customer credit (' . $dep->deposit_number . ').' : ''));
    }

    /** Void a credit note */
    public function void(CreditNote $creditNote)
    {
        if (!in_array($creditNote->status, ['issued', 'applied', 'draft'])) {
            return back()->with('error', 'Cannot void this credit note.');
        }

        $dep = CustomerDeposit::where('credit_note_id', $creditNote->id)->where('status', '!=', 'voided')->first();
        if ($dep && ((float) $dep->amount_applied > 0 || (float) $dep->amount_refunded > 0)) {
            return back()->with('error', "The customer credit {$dep->deposit_number} from this note has already been used or refunded; reverse that first.");
        }

        DB::transaction(function () use ($creditNote, $dep) {
            if ($dep) {
                $depJe = $dep->journalEntry;
                if ($depJe && $depJe->status === 'posted' && !$depJe->is_reversed) {
                    $depJe->reverse('Credit note voided', auth()->id());
                }
                $dep->update(['status' => 'voided']);
            }

            if ($creditNote->journalEntry && $creditNote->journalEntry->status === 'posted' && !$creditNote->journalEntry->is_reversed) {
                $creditNote->journalEntry->reverse('Credit note voided', auth()->id());
            }

            // Take back only the part that was applied to the invoice
            if ($creditNote->status === 'applied' && $creditNote->invoice) {
                $invoice = $creditNote->invoice;
                $applied = (float) $creditNote->total_amount - (float) ($dep?->amount ?? 0);
                $paid    = max(0, (float) $invoice->amount_paid - $applied);
                $invoice->update([
                    'amount_paid' => $paid,
                    'status'      => $paid <= 0 ? 'sent' : ($paid >= (float) $invoice->total_amount ? 'paid' : 'partially_paid'),
                ]);
            }

            $creditNote->update(['status' => 'voided']);
        });

        UserActivityLog::record(
            auth()->id(), 'voided',
            'Voided credit note ' . $creditNote->cn_number,
            CreditNote::class, $creditNote->id
        );

        return back()->with('success', 'Credit note voided.');
    }
}
