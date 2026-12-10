<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\PeriodClosedException;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\JournalEntry;
use App\Services\CashFlowService;
use App\Services\JournalEntryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TaxSettlementController extends Controller
{
    /** Net posted balances up to $asAt: output VAT (2120), input VAT (1180), WHT payable (2130). */
    private function balances(string $asAt): array
    {
        $net = fn (string $code, string $normal) => (float) DB::table('journal_entry_lines as l')
            ->join('journal_entries as je', 'je.id', '=', 'l.journal_entry_id')
            ->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->where('je.status', 'posted')->where('a.code', $code)->whereDate('je.entry_date', '<=', $asAt)
            ->selectRaw($normal === 'credit' ? 'COALESCE(SUM(l.credit) - SUM(l.debit), 0) AS n' : 'COALESCE(SUM(l.debit) - SUM(l.credit), 0) AS n')
            ->value('n');

        $output = round($net('2120', 'credit'), 2);
        $input  = round($net('1180', 'debit'), 2);

        return [
            'output' => $output,
            'input'  => $input,
            'offset' => round(min(max($output, 0), max($input, 0)), 2),
            'vat_due' => round(max($output - max($input, 0), 0), 2),
            'vat_carry' => round(max($input - max($output, 0), 0), 2),
            'wht'    => round(max($net('2130', 'credit'), 0), 2),
        ];
    }

    public function index(Request $request, CashFlowService $cash)
    {
        $request->validate(['as_at' => 'nullable|date']);
        $asAt = $request->get('as_at', now()->toDateString());

        return view('admin.accounting.tax-settlements.index', [
            'asAt'         => $asAt,
            'b'            => $this->balances($asAt),
            'cashAccounts' => Account::whereIn('id', $cash->cashAccountIds())->where('is_active', true)->orderBy('code')->get(),
            'history'      => JournalEntry::where('source_type', 'tax_settlement')->with('lines.account')->orderByDesc('entry_date')->orderByDesc('id')->limit(20)->get(),
        ]);
    }

    public function store(Request $request, CashFlowService $cash)
    {
        $data = $request->validate([
            'tax'        => 'required|in:vat,wht',
            'as_at'      => 'required|date',
            'pay_date'   => 'required|date',
            'account_id' => 'required|in:' . implode(',', $cash->cashAccountIds()),
            'reference'  => 'nullable|string|max:100',
        ]);

        $b    = $this->balances($data['as_at']);
        $acct = Account::findOrFail($data['account_id'])->code;
        $ref  = $data['reference'] ?: null;
        $date = $data['pay_date'];
        $lines = [];

        if ($data['tax'] === 'vat') {
            if ($b['offset'] <= 0 && $b['vat_due'] <= 0) return back()->with('error', 'No VAT to settle as at that date.');
            $lines[] = ['account_code' => '2120', 'debit' => $b['offset'] + $b['vat_due'], 'credit' => 0, 'description' => 'Clear output VAT'];
            if ($b['offset'] > 0) $lines[] = ['account_code' => '1180', 'debit' => 0, 'credit' => $b['offset'], 'description' => 'Offset input VAT'];
            if ($b['vat_due'] > 0) $lines[] = ['account_code' => $acct, 'debit' => 0, 'credit' => $b['vat_due'], 'description' => 'VAT paid to TRA'];
            $desc = 'VAT return settlement as at ' . $data['as_at'];
        } else {
            if ($b['wht'] <= 0) return back()->with('error', 'No WHT payable as at that date.');
            $lines = [
                ['account_code' => '2130', 'debit' => $b['wht'], 'credit' => 0, 'description' => 'Clear WHT payable'],
                ['account_code' => $acct, 'debit' => 0, 'credit' => $b['wht'], 'description' => 'WHT paid to TRA'],
            ];
            $desc = 'WHT remittance as at ' . $data['as_at'];
        }

        try {
            $je = app(JournalEntryService::class)->createAndPost($desc, 'tax_settlement', 0, $lines, $date, auth()->id(), $ref);
        } catch (PeriodClosedException $e) {
            return back()->with('error', $e->getMessage());
        }

        return $je ? back()->with('success', "Settled — {$je->entry_number}.") : back()->with('error', 'Could not post the settlement (missing account?).');
    }
}
