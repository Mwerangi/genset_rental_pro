<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Services\BankReconciliationReportService;
use Illuminate\Http\Request;

class BankReconciliationReportController extends Controller
{
    public function index(Request $request, BankReconciliationReportService $service)
    {
        $request->validate(['bank_account_id' => 'nullable|exists:bank_accounts,id', 'as_of' => 'nullable|date', 'statement_balance' => 'nullable|numeric']);

        $accounts = BankAccount::where('is_active', true)->orderBy('name')->get();
        $bank     = $request->filled('bank_account_id') ? $accounts->firstWhere('id', (int) $request->bank_account_id) : $accounts->first();
        $asOf     = $request->get('as_of', now()->toDateString());
        $stmtBal  = $request->filled('statement_balance') ? (float) $request->statement_balance : null;
        $rec      = $bank ? $service->build($bank, $asOf, $stmtBal) : null;

        return view('admin.accounting.reports.bank-reconciliation', compact('accounts', 'bank', 'asOf', 'rec'));
    }
}
