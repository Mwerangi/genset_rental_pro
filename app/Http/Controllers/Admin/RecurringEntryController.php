<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\PeriodClosedException;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\RecurringRun;
use App\Models\RecurringTemplate;
use App\Services\CashFlowService;
use App\Services\JournalEntryService;
use App\Services\RecurringEntryService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class RecurringEntryController extends Controller
{
    public function index(CashFlowService $cash)
    {
        $templates = RecurringTemplate::orderByDesc('is_active')->orderBy('next_run_date')->get();
        $today     = Carbon::today();
        $dueCount  = $templates->where('is_active', true)->filter(fn ($t) => $t->next_run_date->lte($today))->count()
            + RecurringRun::whereNull('reversal_entry_id')->whereNotNull('reversal_date')->whereDate('reversal_date', '<=', $today->toDateString())->count();

        $runs         = RecurringRun::with(['template', 'journalEntry', 'reversalEntry'])->orderByDesc('run_date')->orderByDesc('id')->limit(20)->get();
        $accounts     = Account::where('is_active', true)->whereNotIn('code', ['1000', '2000', '3000'])->orderBy('code')->get();
        $cashAccounts = $accounts->whereIn('id', $cash->cashAccountIds());

        return view('admin.accounting.recurring-entries.index', compact('templates', 'dueCount', 'runs', 'accounts', 'cashAccounts', 'today'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'           => 'required|string|max:150',
            'kind'           => 'required|in:recurring,accrual',
            'frequency'      => 'required|in:monthly,quarterly,yearly',
            'next_run_date'  => 'required|date',
            'end_date'       => 'nullable|date|after_or_equal:next_run_date',
            'auto_reverse'   => 'nullable|boolean',
            'debit_account'  => 'required|exists:accounts,code',
            'credit_account' => 'required|exists:accounts,code|different:debit_account',
            'amount'         => 'required|numeric|min:0.01',
        ]);

        RecurringTemplate::create([
            'name'          => $data['name'],
            'kind'          => $data['kind'],
            'frequency'     => $data['frequency'],
            'next_run_date' => $data['next_run_date'],
            'end_date'      => $data['end_date'] ?? null,
            'auto_reverse'  => $request->boolean('auto_reverse'),
            'lines'         => [
                ['account_code' => $data['debit_account'], 'debit' => (float) $data['amount'], 'credit' => 0],
                ['account_code' => $data['credit_account'], 'debit' => 0, 'credit' => (float) $data['amount']],
            ],
        ]);

        return back()->with('success', 'Template saved.');
    }

    public function storePrepayment(Request $request)
    {
        $data = $request->validate([
            'name'            => 'required|string|max:150',
            'payment_date'    => 'required|date',
            'amount'          => 'required|numeric|min:0.01',
            'months'          => 'required|integer|min:2|max:120',
            'payment_account' => 'required|exists:accounts,code',
            'expense_account' => 'required|exists:accounts,code',
        ]);

        $date = Carbon::parse($data['payment_date']);
        $amt  = (float) $data['amount'];

        try {
            $je = app(JournalEntryService::class)->createAndPost(
                'Prepayment — ' . $data['name'], 'recurring', 0,
                [['account_code' => '1170', 'debit' => $amt, 'credit' => 0], ['account_code' => $data['payment_account'], 'debit' => 0, 'credit' => $amt]],
                $date->toDateString(), auth()->id()
            );
        } catch (PeriodClosedException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
        if (! $je) return back()->withInput()->with('error', 'Could not post the payment (missing account 1170?).');

        RecurringTemplate::create([
            'name'           => 'Amortise: ' . $data['name'],
            'kind'           => 'prepayment',
            'frequency'      => 'monthly',
            'next_run_date'  => $date->copy()->endOfMonth(),
            'runs_remaining' => (int) $data['months'],
            'total_amount'   => $amt,
            'lines'          => [
                ['account_code' => $data['expense_account'], 'debit' => 1, 'credit' => 0],
                ['account_code' => '1170', 'debit' => 0, 'credit' => 1],
            ],
            'notes' => "Paid {$je->entry_number} on {$date->format('d M Y')}",
        ]);

        return back()->with('success', "Prepayment posted ({$je->entry_number}); amortisation scheduled over {$data['months']} months.");
    }

    public function toggle(RecurringTemplate $template)
    {
        $template->update(['is_active' => ! $template->is_active]);

        return back()->with('success', $template->is_active ? 'Template resumed.' : 'Template paused.');
    }

    public function run(Request $request, RecurringEntryService $service)
    {
        $data = $request->validate(['up_to' => 'required|date']);
        $r    = $service->runDue(Carbon::parse($data['up_to']), auth()->id());

        $msg = "Posted {$r['posted']} entr" . ($r['posted'] === 1 ? 'y' : 'ies') . " and {$r['reversed']} reversal(s).";
        if ($r['errors']) {
            return back()->with('error', $msg . ' Issues: ' . implode(' | ', $r['errors']));
        }

        return back()->with('success', $msg);
    }
}
