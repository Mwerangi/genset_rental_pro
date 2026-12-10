<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccountingPeriod;
use App\Models\FiscalYear;
use App\Services\YearEndCloseService;
use Illuminate\Http\Request;

class FiscalPeriodController extends Controller
{
    public function index()
    {
        $years = FiscalYear::with('periods')->orderByDesc('start_date')->get();

        $totals = [];
        foreach ($years as $year) {
            foreach ($year->periods as $period) {
                $totals[$period->id] = $period->postedTotals() + ['drafts' => $period->draftCount()];
            }
        }

        $currentPeriod = AccountingPeriod::forDate(now());

        return view('admin.accounting.fiscal-periods.index', compact('years', 'totals', 'currentPeriod'));
    }

    public function storeYear(Request $request)
    {
        $data = $request->validate([
            'name'       => 'required|string|max:50|unique:fiscal_years,name',
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after:start_date',
        ]);

        $overlap = FiscalYear::whereDate('start_date', '<=', $data['end_date'])
            ->whereDate('end_date', '>=', $data['start_date'])
            ->exists();
        if ($overlap) {
            return back()->withInput()->with('error', 'The dates overlap an existing fiscal year.');
        }

        FiscalYear::createWithPeriods($data['name'], $data['start_date'], $data['end_date']);

        return back()->with('success', "Fiscal year {$data['name']} created with its monthly periods.");
    }

    public function closePeriod(AccountingPeriod $period)
    {
        if ($period->isClosed()) {
            return back()->with('error', "{$period->name} is already closed.");
        }

        $drafts = $period->draftCount();
        if ($drafts > 0) {
            return back()->with('error', "{$period->name} has {$drafts} draft journal "
                . \Illuminate\Support\Str::plural('entry', $drafts) . '. Post or delete them before closing.');
        }

        $earlierOpen = AccountingPeriod::where('status', 'open')
            ->where('end_date', '<', $period->start_date)
            ->orderBy('start_date')
            ->first();
        if ($earlierOpen) {
            return back()->with('error', "Close {$earlierOpen->name} first — periods must be closed in order.");
        }

        $period->update([
            'status'    => 'closed',
            'closed_at' => now(),
            'closed_by' => auth()->id(),
        ]);

        return back()->with('success', "{$period->name} closed. No further postings are allowed in it.");
    }

    public function reopenPeriod(Request $request, AccountingPeriod $period)
    {
        $data = $request->validate(['reason' => 'required|string|max:255']);

        if (! $period->isClosed()) {
            return back()->with('error', "{$period->name} is already open.");
        }
        if ($period->fiscalYear->isClosed()) {
            return back()->with('error', "{$period->fiscalYear->name} is closed; reopen the fiscal year first.");
        }

        $laterClosed = AccountingPeriod::where('status', 'closed')
            ->where('start_date', '>', $period->end_date)
            ->orderByDesc('start_date')
            ->first();
        if ($laterClosed) {
            return back()->with('error', "Reopen {$laterClosed->name} first — periods must be reopened newest first.");
        }

        $period->update([
            'status'        => 'open',
            'reopened_at'   => now(),
            'reopened_by'   => auth()->id(),
            'reopen_reason' => $data['reason'],
        ]);

        return back()->with('success', "{$period->name} reopened.");
    }

    public function closeYearPreview(FiscalYear $fiscalYear, YearEndCloseService $service)
    {
        $preview  = $service->preview($fiscalYear);
        $blockers = $service->blockers($fiscalYear);
        $closingEntry = $fiscalYear->closing_entry_id ? \App\Models\JournalEntry::find($fiscalYear->closing_entry_id) : null;

        return view('admin.accounting.fiscal-periods.close-year', compact('fiscalYear', 'preview', 'blockers', 'closingEntry'));
    }

    public function closeYear(FiscalYear $fiscalYear, YearEndCloseService $service)
    {
        try {
            $service->close($fiscalYear, auth()->id());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.accounting.fiscal-periods.index')
            ->with('success', "{$fiscalYear->name} closed. Net " . ($fiscalYear->fresh()->net_profit >= 0 ? 'profit' : 'loss')
                . ' of TZS ' . number_format(abs($fiscalYear->fresh()->net_profit), 2) . ' transferred to Retained Earnings.');
    }

    public function reopenYear(FiscalYear $fiscalYear, YearEndCloseService $service)
    {
        try {
            $service->reopen($fiscalYear, auth()->id());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.accounting.fiscal-periods.index')
            ->with('success', "{$fiscalYear->name} reopened and its closing entry reversed. Its periods remain closed; reopen them individually to post again.");
    }
}
