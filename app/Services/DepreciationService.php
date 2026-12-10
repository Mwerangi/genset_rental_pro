<?php

namespace App\Services;

use App\Models\DepreciationEntry;
use App\Models\FixedAsset;
use App\Models\JournalEntry;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Straight-line depreciation. One journal entry per month-end:
 *   Dr 5260 Depreciation Expense / Cr 1230 Accumulated Depreciation
 */
class DepreciationService
{
    /** Month-ends (<= $upTo) with unposted charges, grouped as [date => [asset, amount][]]. */
    public function preview(Carbon $upTo): array
    {
        $plan = [];
        foreach (FixedAsset::where('status', 'active')->get() as $asset) {
            $remaining = $asset->remaining_depreciable;
            foreach ($asset->pendingMonths($upTo) as $month) {
                $amt = min($asset->monthly_depreciation, $remaining);
                if ($amt <= 0) break;
                $remaining = round($remaining - $amt, 2);
                $plan[$month->toDateString()][] = ['asset' => $asset, 'amount' => $amt];
            }
        }
        ksort($plan);

        return $plan;
    }

    /**
     * Post all pending depreciation up to $upTo. Returns [months posted, total amount].
     * Throws PeriodClosedException (rolling back that month) if a period is locked.
     */
    public function run(Carbon $upTo, ?int $userId = null): array
    {
        $months = 0;
        $total  = 0.0;

        foreach ($this->preview($upTo) as $date => $rows) {
            $sum = round(array_sum(array_column($rows, 'amount')), 2);

            DB::transaction(function () use ($date, $rows, $sum, $userId) {
                $je = app(JournalEntryService::class)->createAndPost(
                    'Depreciation — ' . Carbon::parse($date)->format('F Y'),
                    'depreciation',
                    (int) Carbon::parse($date)->format('Ym'),
                    [
                        ['account_code' => '5260', 'debit' => $sum, 'credit' => 0, 'description' => 'Depreciation expense'],
                        ['account_code' => '1230', 'debit' => 0, 'credit' => $sum, 'description' => 'Accumulated depreciation'],
                    ],
                    $date,
                    $userId
                );

                if (! $je) {
                    throw new \RuntimeException('Accounts 5260 / 1230 are missing. Run ChartOfAccountsSeeder.');
                }

                foreach ($rows as $row) {
                    /** @var FixedAsset $asset */
                    $asset = $row['asset']->fresh();
                    DepreciationEntry::create([
                        'fixed_asset_id'   => $asset->id,
                        'period_end'       => $date,
                        'amount'           => $row['amount'],
                        'journal_entry_id' => $je->id,
                    ]);
                    $asset->accumulated_depreciation = round((float) $asset->accumulated_depreciation + $row['amount'], 2);
                    if ($asset->remaining_depreciable <= 0) $asset->status = 'fully_depreciated';
                    $asset->save();
                }
            });

            $months++;
            $total += $sum;
        }

        return [$months, round($total, 2)];
    }
}
