<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\PeriodClosedException;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\JournalEntry;
use App\Services\CashFlowService;
use App\Services\EquityStatementService;
use App\Services\JournalEntryService;
use Illuminate\Http\Request;

class EquityController extends Controller
{
    public function index(Request $request, EquityStatementService $service, CashFlowService $cash)
    {
        $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from']);
        $from = $request->get('from', now()->startOfYear()->toDateString());
        $to   = $request->get('to', now()->toDateString());

        $statement    = $service->build($from, $to);
        $cashAccounts = Account::whereIn('id', $cash->cashAccountIds())->where('is_active', true)->orderBy('code')->get();
        $transactions = JournalEntry::where('source_type', 'owner_equity')->with('lines.account')->orderByDesc('entry_date')->limit(15)->get();

        return view('admin.accounting.reports.equity-statement', compact('statement', 'from', 'to', 'cashAccounts', 'transactions'));
    }

    public function store(Request $request, CashFlowService $cash)
    {
        $data = $request->validate([
            'type'        => 'required|in:contribution,drawing',
            'entry_date'  => 'required|date',
            'amount'      => 'required|numeric|min:0.01',
            'account_id'  => 'required|in:' . implode(',', $cash->cashAccountIds()),
            'description' => 'nullable|string|max:200',
        ]);

        $account   = Account::findOrFail($data['account_id']);
        $amount    = (float) $data['amount'];
        $isContrib = $data['type'] === 'contribution';
        $label     = $data['description'] ?: ($isContrib ? 'Owner capital contribution' : 'Owner drawings');

        try {
            $je = app(JournalEntryService::class)->createAndPost($label, 'owner_equity', 0, $isContrib
                ? [['account_code' => $account->code, 'debit' => $amount], ['account_code' => '3100', 'credit' => $amount]]
                : [['account_code' => '3300', 'debit' => $amount], ['account_code' => $account->code, 'credit' => $amount]],
                $data['entry_date'], auth()->id());
        } catch (PeriodClosedException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if (! $je) {
            return back()->withInput()->with('error', 'Accounts 3100/3300 are missing. Run ChartOfAccountsSeeder.');
        }

        return back()->with('success', "Recorded {$je->entry_number}.");
    }
}
