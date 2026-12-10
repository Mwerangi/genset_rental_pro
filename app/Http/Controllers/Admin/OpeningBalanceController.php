<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\JournalEntry;
use Illuminate\Http\Request;

class OpeningBalanceController extends Controller
{
    private const SOURCE = 'opening_balance';

    public function index()
    {
        $accounts = Account::where('is_active', true)
            ->whereIn('type', ['asset', 'liability', 'equity'])
            ->whereDoesntHave('children')
            ->orderBy('code')
            ->get();

        $existing = JournalEntry::where('source_type', self::SOURCE)->where('is_reversed', false)->orderByDesc('entry_date')->get();

        return view('admin.accounting.opening-balances.index', compact('accounts', 'existing'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'entry_date'        => 'required|date',
            'lines'             => 'required|array',
            'lines.*.debit'     => 'nullable|numeric|min:0',
            'lines.*.credit'    => 'nullable|numeric|min:0',
        ]);

        $lines = collect($data['lines'])
            ->map(fn ($l, $accountId) => ['account_id' => (int) $accountId, 'debit' => (float) ($l['debit'] ?? 0), 'credit' => (float) ($l['credit'] ?? 0)])
            ->filter(fn ($l) => $l['debit'] > 0 || $l['credit'] > 0)
            ->values();

        if ($lines->isEmpty()) {
            return back()->withInput()->with('error', 'Enter at least one opening balance.');
        }
        if ($lines->contains(fn ($l) => $l['debit'] > 0 && $l['credit'] > 0)) {
            return back()->withInput()->with('error', 'An account line cannot have both a debit and a credit.');
        }

        $debit  = round($lines->sum('debit'), 2);
        $credit = round($lines->sum('credit'), 2);
        if ($debit !== $credit) {
            return back()->withInput()->with('error', 'Opening balances must balance: debits ' . number_format($debit, 2)
                . ' vs credits ' . number_format($credit, 2) . ' (difference ' . number_format(abs($debit - $credit), 2) . ').');
        }

        $entry = JournalEntry::create([
            'entry_date'  => $data['entry_date'],
            'description' => 'Opening balances as at ' . \Carbon\Carbon::parse($data['entry_date'])->format('d M Y'),
            'source_type' => self::SOURCE,
            'status'      => 'draft',
            'created_by'  => auth()->id(),
        ]);
        $entry->lines()->createMany($lines->map(fn ($l) => $l + ['description' => 'Opening balance'])->all());
        $entry->post();

        return redirect()->route('admin.accounting.journal-entries.show', $entry)
            ->with('success', "Opening balances posted as {$entry->entry_number}.");
    }
}
