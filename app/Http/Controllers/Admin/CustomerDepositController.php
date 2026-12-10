<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\Client;
use App\Models\CustomerDeposit;
use App\Models\CustomerDepositApplication;
use App\Models\Invoice;
use App\Models\UserActivityLog;
use App\Services\JournalEntryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerDepositController extends Controller
{
    public function index(Request $request)
    {
        $query = CustomerDeposit::with('client')->latest('received_date')->latest('id');
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn($q) => $q->where('deposit_number', 'like', "%{$s}%")->orWhere('reference', 'like', "%{$s}%")
                ->orWhereHas('client', fn($c) => $c->where('full_name', 'like', "%{$s}%")->orWhere('company_name', 'like', "%{$s}%")));
        }

        $deposits = $query->paginate(25)->withQueryString();
        $held = CustomerDeposit::where('status', '!=', 'voided')
            ->selectRaw('COALESCE(SUM(amount - amount_applied - amount_refunded),0) as held')->value('held');

        return view('admin.accounting.customer-deposits.index', compact('deposits', 'held'));
    }

    public function create(Request $request)
    {
        $clients = Client::orderBy('full_name')->get(['id', 'full_name', 'company_name']);
        $banks   = BankAccount::where('is_active', true)->where('currency', 'TZS')->whereNotNull('account_id')->orderBy('name')->get();

        return view('admin.accounting.customer-deposits.create', compact('clients', 'banks'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'client_id'       => 'required|exists:clients,id',
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'amount'          => 'required|numeric|min:0.01',
            'received_date'   => 'required|date',
            'payment_method'  => 'nullable|string|max:30',
            'reference'       => 'nullable|string|max:255',
            'notes'           => 'nullable|string',
        ]);

        $bank = BankAccount::findOrFail($data['bank_account_id']);
        if ($bank->currency !== 'TZS') {
            return back()->withInput()->withErrors(['bank_account_id' => 'Deposits are supported for TZS bank accounts only.']);
        }

        try {
            $deposit = DB::transaction(function () use ($data) {
                $deposit = CustomerDeposit::create($data + ['status' => 'open', 'created_by' => auth()->id()]);
                $je = app(JournalEntryService::class)->onCustomerDepositReceived($deposit);
                if (!$je) {
                    throw new \RuntimeException('Could not post the journal entry (bank account needs a linked GL account, and the period must be open).');
                }
                $deposit->update(['journal_entry_id' => $je->id]);
                return $deposit;
            });
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        UserActivityLog::record(auth()->id(), 'created', 'Recorded customer deposit ' . $deposit->deposit_number, CustomerDeposit::class, $deposit->id);

        return redirect()->route('admin.accounting.customer-deposits.show', $deposit)->with('success', 'Deposit recorded and posted to the ledger.');
    }

    public function show(CustomerDeposit $customerDeposit)
    {
        $customerDeposit->load(['client', 'bankAccount', 'journalEntry', 'applications.invoice', 'applications.bankAccount', 'applications.journalEntry']);

        $invoices = $customerDeposit->balance > 0 && $customerDeposit->status === 'open'
            ? Invoice::where('client_id', $customerDeposit->client_id)->where('currency', 'TZS')
                ->whereIn('status', ['sent', 'partially_paid'])->whereColumn('amount_paid', '<', 'total_amount')->orderBy('invoice_number')->get()
            : collect();
        $banks = BankAccount::where('is_active', true)->where('currency', 'TZS')->whereNotNull('account_id')->orderBy('name')->get();

        return view('admin.accounting.customer-deposits.show', ['deposit' => $customerDeposit, 'invoices' => $invoices, 'banks' => $banks]);
    }

    public function apply(Request $request, CustomerDeposit $customerDeposit)
    {
        $data = $request->validate([
            'invoice_id' => 'required|exists:invoices,id',
            'amount'     => 'required|numeric|min:0.01',
        ]);

        try {
            DB::transaction(function () use ($data, $customerDeposit) {
                $dep     = CustomerDeposit::lockForUpdate()->findOrFail($customerDeposit->id);
                $invoice = Invoice::lockForUpdate()->findOrFail($data['invoice_id']);
                $amount  = round((float) $data['amount'], 2);
                $outstanding = round((float) $invoice->total_amount - (float) $invoice->amount_paid, 2);

                if ($dep->status !== 'open') throw new \RuntimeException('This deposit is not open.');
                if ((int) $invoice->client_id !== (int) $dep->client_id) throw new \RuntimeException('The invoice belongs to a different client.');
                if ($invoice->currency !== 'TZS' || !in_array($invoice->status, ['sent', 'partially_paid'])) throw new \RuntimeException('That invoice cannot receive a deposit payment.');
                if ($amount > $dep->balance) throw new \RuntimeException('Amount exceeds the remaining deposit balance (' . number_format($dep->balance, 2) . ').');
                if ($amount > $outstanding) throw new \RuntimeException('Amount exceeds the invoice outstanding balance (' . number_format($outstanding, 2) . ').');

                $date = now()->toDateString();
                $je = app(JournalEntryService::class)->onCustomerDepositApplied($dep, $invoice, $amount, $date, auth()->id());
                if (!$je) throw new \RuntimeException('Could not post the journal entry (check the open period).');

                $paid = (float) $invoice->amount_paid + $amount;
                $invoice->update(['amount_paid' => $paid, 'status' => $paid >= (float) $invoice->total_amount ? 'paid' : 'partially_paid']);

                CustomerDepositApplication::create([
                    'customer_deposit_id' => $dep->id, 'type' => 'invoice', 'invoice_id' => $invoice->id,
                    'amount' => $amount, 'applied_date' => $date, 'journal_entry_id' => $je->id, 'created_by' => auth()->id(),
                ]);
                $dep->amount_applied = (float) $dep->amount_applied + $amount;
                $dep->status = $dep->balance <= 0 ? 'closed' : 'open';
                $dep->save();
            });
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Deposit applied to the invoice.');
    }

    public function refund(Request $request, CustomerDeposit $customerDeposit)
    {
        $data = $request->validate([
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'amount'          => 'required|numeric|min:0.01',
        ]);

        try {
            DB::transaction(function () use ($data, $customerDeposit) {
                $dep    = CustomerDeposit::lockForUpdate()->findOrFail($customerDeposit->id);
                $bank   = BankAccount::findOrFail($data['bank_account_id']);
                $amount = round((float) $data['amount'], 2);

                if ($dep->status !== 'open') throw new \RuntimeException('This deposit is not open.');
                if ($bank->currency !== 'TZS') throw new \RuntimeException('Refunds are supported from TZS bank accounts only.');
                if ($amount > $dep->balance) throw new \RuntimeException('Amount exceeds the remaining deposit balance (' . number_format($dep->balance, 2) . ').');

                $date = now()->toDateString();
                $je = app(JournalEntryService::class)->onCustomerDepositRefunded($dep, $bank, $amount, $date, auth()->id());
                if (!$je) throw new \RuntimeException('Could not post the journal entry (bank account needs a GL account, and the period must be open).');

                CustomerDepositApplication::create([
                    'customer_deposit_id' => $dep->id, 'type' => 'refund', 'bank_account_id' => $bank->id,
                    'amount' => $amount, 'applied_date' => $date, 'journal_entry_id' => $je->id, 'created_by' => auth()->id(),
                ]);
                $dep->amount_refunded = (float) $dep->amount_refunded + $amount;
                $dep->status = $dep->balance <= 0 ? 'closed' : 'open';
                $dep->save();
            });
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Refund recorded.');
    }

    /** Void an unused deposit (entered by mistake). */
    public function void(CustomerDeposit $customerDeposit)
    {
        if ($customerDeposit->credit_note_id) {
            return back()->with('error', 'This credit comes from a credit note; void the credit note instead.');
        }
        if ($customerDeposit->applications()->exists() || $customerDeposit->status !== 'open') {
            return back()->with('error', 'Only deposits with no applications or refunds can be voided.');
        }

        DB::transaction(function () use ($customerDeposit) {
            $je = $customerDeposit->journalEntry;
            if ($je && $je->status === 'posted' && !$je->is_reversed) {
                $je->reverse('Customer deposit voided', auth()->id());
            }
            $customerDeposit->update(['status' => 'voided']);
            $customerDeposit->bankAccount?->syncCurrentBalance();
        });

        return back()->with('success', 'Deposit voided and the ledger entry reversed.');
    }
}
