<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\AccountTransfer;
use App\Models\BankAccount;
use App\Models\CashRequest;
use App\Models\Expense;
use App\Models\InvoicePayment;
use App\Models\SupplierPayment;
use Illuminate\Http\Request;

class BankAccountController extends Controller
{
    public function index()
    {
        $accounts = BankAccount::with('account')->orderBy('name')->get();

        return view('admin.accounting.bank-accounts.index', compact('accounts'));
    }

    public function create()
    {
        $coaAccounts = Account::where('type', 'asset')
                              ->where('is_active', true)
                              ->orderBy('code')
                              ->get(['id', 'code', 'name']);

        return view('admin.accounting.bank-accounts.create', compact('coaAccounts'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'            => 'required|string|max:200',
            'account_type'    => 'required|in:bank,cash,mobile_money',
            'bank_name'       => 'nullable|string|max:200',
            'account_number'  => 'nullable|string|max:100',
            'account_id'      => 'required|exists:accounts,id',
            'currency'        => 'required|string|max:10',
            'notes'           => 'nullable|string',
        ]);

        $bankAccount = BankAccount::create($data + ['current_balance' => 0, 'is_active' => true]);
        $bankAccount->syncCurrentBalance();

        return redirect()->route('admin.accounting.bank-accounts.index')
                         ->with('success', 'Bank account created.');
    }

    public function show(BankAccount $bankAccount)
    {
        $bankAccount->load('account');

        // Collect all transactions referencing this bank account
        $receipts = InvoicePayment::with('invoice.client')
                                  ->where('bank_account_id', $bankAccount->id)
                                  ->latest('payment_date')
                                  ->take(50)->get();

        $payments = SupplierPayment::with('supplier', 'purchaseOrder')
                                   ->where('bank_account_id', $bankAccount->id)
                                   ->latest('payment_date')
                                   ->take(50)->get();

        $cashDisbursements = CashRequest::with('requestedBy')
                                        ->where('bank_account_id', $bankAccount->id)
                                        ->whereIn('status', ['paid', 'retired'])
                                        ->latest('paid_at')
                                        ->take(50)->get();

        $expenses = Expense::with('category', 'createdBy')
                          ->where('bank_account_id', $bankAccount->id)
                          ->whereIn('status', ['approved', 'posted'])
                          ->latest('expense_date')
                          ->take(50)->get();

        $transfersOut = AccountTransfer::with('toAccount')
                                       ->where('from_bank_account_id', $bankAccount->id)
                                       ->latest('transfer_date')
                                       ->take(50)->get();

        $transfersIn = AccountTransfer::with('fromAccount')
                                      ->where('to_bank_account_id', $bankAccount->id)
                                      ->latest('transfer_date')
                                      ->take(50)->get();

        // Compute running balance in the account's own currency from all bank-linked activity.
        $computedBalance = $bankAccount->computeBalanceFromLedger();

        // Sync stored balance so future increments stay accurate
        if ($bankAccount->current_balance != $computedBalance) {
            $bankAccount->syncCurrentBalance();
            $bankAccount->current_balance = $computedBalance;
        }

        return view('admin.accounting.bank-accounts.show', compact('bankAccount', 'receipts', 'payments', 'cashDisbursements', 'expenses', 'transfersOut', 'transfersIn'));
    }

    public function edit(BankAccount $bankAccount)
    {
        $coaAccounts = Account::where('type', 'asset')
                              ->where('is_active', true)
                              ->orderBy('code')
                              ->get(['id', 'code', 'name']);

        return view('admin.accounting.bank-accounts.edit', compact('bankAccount', 'coaAccounts'));
    }

    public function update(Request $request, BankAccount $bankAccount)
    {
        $data = $request->validate([
            'name'            => 'required|string|max:200',
            'account_type'    => 'required|in:bank,cash,mobile_money',
            'bank_name'       => 'nullable|string|max:200',
            'account_number'  => 'nullable|string|max:100',
            'account_id'      => 'required|exists:accounts,id',
            'currency'        => 'required|string|max:10',
            'notes'           => 'nullable|string',
            'is_active'       => 'boolean',
        ]);

        $bankAccount->update($data);
        $bankAccount->syncCurrentBalance();

        return redirect()->route('admin.accounting.bank-accounts.index')
                         ->with('success', 'Bank account updated.');
    }

    public function topUp(Request $request)
    {
        $data = $request->validate([
            'bank_account_id' => 'required|exists:bank_accounts,id',
            'amount'          => 'required|numeric|min:0.01',
            'topup_date'      => 'required|date',
            'source'          => 'nullable|string|max:255',
            'description'     => 'nullable|string|max:255',
        ]);

        $bankAccount = BankAccount::findOrFail($data['bank_account_id']);
        $amount = round((float) $data['amount'], 2);

        $source = $data['source'] ?? 'External funding';
        $description = $data['description'] ?? "Account top-up — {$source}";

        $je = app(\App\Services\JournalEntryService::class)->onAccountTopUp(
            $bankAccount,
            $amount,
            $source,
            $data['topup_date'],
            $description
        );

        if (!$je) {
            return back()->with('error', 'Unable to post the account top-up. Please ensure the chart of accounts is configured for external funding.');
        }

        $bankAccount->syncCurrentBalance();

        return redirect()->route('admin.accounting.bank-accounts.index')
            ->with('success', "Account top-up posted successfully to {$bankAccount->name}. ");
    }

    public function destroy(BankAccount $bankAccount)
    {
        if ($bankAccount->invoicePayments()->exists() || $bankAccount->supplierPayments()->exists()) {
            return back()->with('error', 'Cannot delete bank account with existing transactions.');
        }

        $bankAccount->delete();

        return redirect()->route('admin.accounting.bank-accounts.index')
                         ->with('success', 'Bank account deleted.');
    }
}
