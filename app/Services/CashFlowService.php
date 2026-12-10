<?php

namespace App\Services;

use App\Models\Account;
use App\Models\BankAccount;
use Illuminate\Support\Facades\DB;

/**
 * Cash Flow Statement (indirect method) built from posted journal lines.
 *
 * For every non-cash account the cash effect of the period is -(debits - credits).
 * Revenue/expense accounts together make up net profit; the remaining balance-sheet
 * accounts are classified by code into operating, investing and financing.
 * Opening-balance and year-end-close entries are non-cash and never counted as flows.
 */
class CashFlowService
{
    private const EXCLUDED_FLOW_SOURCES = ['year_end_close', 'opening_balance'];

    public function cashAccountIds(): array
    {
        $codes = ['1110', '1115', '1120', '1130'];

        return Account::whereIn('code', $codes)
            ->orWhereIn('id', BankAccount::whereNotNull('account_id')->pluck('account_id'))
            ->pluck('id')
            ->unique()
            ->all();
    }

    public function build(string $from, string $to): array
    {
        $cashIds = $this->cashAccountIds();

        $lines = $this->lineQuery()
            ->whereDate('je.entry_date', '>=', $from)
            ->whereDate('je.entry_date', '<=', $to)
            ->where(fn ($q) => $q->whereNull('je.source_type')->orWhereNotIn('je.source_type', self::EXCLUDED_FLOW_SOURCES))
            ->groupBy('a.id', 'a.code', 'a.name', 'a.type')
            ->selectRaw('a.id, a.code, a.name, a.type, SUM(l.debit) - SUM(l.credit) AS dr_net')
            ->orderBy('a.code')
            ->get();

        $netProfit = 0.0;
        $operating = $investing = $financing = $depreciation = [];
        $cashMovement = 0.0;

        foreach ($lines as $r) {
            $dr = round((float) $r->dr_net, 2);

            if (in_array($r->id, $cashIds)) {
                $cashMovement += $dr;
                continue;
            }
            if (in_array($r->type, ['revenue', 'expense'])) {
                $netProfit -= $dr;
                continue;
            }
            if ($dr == 0.0) continue;

            $item = ['code' => $r->code, 'name' => $r->name, 'amount' => -$dr];

            if ($r->code === '1230' || str_starts_with($r->code, '1230')) {
                $depreciation[] = $item;
            } elseif ($r->type === 'asset' && str_starts_with($r->code, '12')) {
                $item['name'] = ($dr > 0 ? 'Purchase of ' : 'Disposal of ') . $r->name;
                $investing[] = $item;
            } elseif ($r->type === 'asset') {
                $item['name'] = ($dr > 0 ? 'Increase in ' : 'Decrease in ') . $r->name;
                $operating[] = $item;
            } elseif ($r->type === 'liability' && str_starts_with($r->code, '22')) {
                $item['name'] = ($dr < 0 ? 'Proceeds: ' : 'Repayment: ') . $r->name;
                $financing[] = $item;
            } elseif ($r->type === 'liability') {
                $item['name'] = ($dr < 0 ? 'Increase in ' : 'Decrease in ') . $r->name;
                $operating[] = $item;
            } elseif ($r->type === 'equity') {
                $item['name'] = ($dr < 0 ? 'Contribution: ' : 'Withdrawal: ') . $r->name;
                $financing[] = $item;
            }
        }

        $netProfit = round($netProfit, 2);
        $adjustments = round(array_sum(array_column($depreciation, 'amount')), 2);
        $wcChanges   = round(array_sum(array_column($operating, 'amount')), 2);

        $cfo = round($netProfit + $adjustments + $wcChanges, 2);
        $cfi = round(array_sum(array_column($investing, 'amount')), 2);
        $cff = round(array_sum(array_column($financing, 'amount')), 2);
        $netChange = round($cfo + $cfi + $cff, 2);

        $opening = $this->cashBalance($cashIds, $from, true);
        $closing = $this->cashBalance($cashIds, $to, false);

        return [
            'from' => $from, 'to' => $to,
            'net_profit' => $netProfit,
            'depreciation' => $depreciation, 'adjustments' => $adjustments,
            'working_capital' => $operating, 'wc_total' => $wcChanges,
            'operating' => $cfo, 'investing_items' => $investing, 'investing' => $cfi,
            'financing_items' => $financing, 'financing' => $cff,
            'net_change' => $netChange,
            'opening_cash' => $opening, 'closing_cash' => $closing,
            'ledger_cash_movement' => round($cashMovement, 2),
            'reconciled' => abs(($opening + $netChange) - $closing) < 0.01,
            'cash_accounts' => $this->cashAccountBalances($cashIds, $from, $to),
        ];
    }

    private function lineQuery()
    {
        return DB::table('journal_entry_lines as l')
            ->join('journal_entries as je', 'je.id', '=', 'l.journal_entry_id')
            ->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->where('je.status', 'posted');
    }

    /**
     * Cash held at the start (before $date, plus opening-balance entries) or at the end (up to $date).
     */
    private function cashBalance(array $cashIds, string $date, bool $before): float
    {
        $q = $this->lineQuery()->whereIn('l.account_id', $cashIds);

        if ($before) {
            $q->where(fn ($w) => $w->whereDate('je.entry_date', '<', $date)->orWhere('je.source_type', 'opening_balance'));
        } else {
            $q->whereDate('je.entry_date', '<=', $date);
        }

        return round((float) $q->selectRaw('COALESCE(SUM(l.debit) - SUM(l.credit), 0) AS bal')->value('bal'), 2);
    }

    private function cashAccountBalances(array $cashIds, string $from, string $to): array
    {
        return Account::whereIn('id', $cashIds)->orderBy('code')->get()->map(function ($a) use ($from, $to) {
            return [
                'code' => $a->code, 'name' => $a->name,
                'opening' => $this->cashBalance([$a->id], $from, true),
                'closing' => $this->cashBalance([$a->id], $to, false),
            ];
        })->filter(fn ($r) => $r['opening'] != 0 || $r['closing'] != 0)->values()->all();
    }
}
