<?php

namespace App\Console\Commands;

use App\Models\BankAccount;
use Illuminate\Console\Command;

class ReconcileBankBalances extends Command
{
    protected $signature = 'bank:reconcile
                            {--fix : Write the recalculated balance back to current_balance}
                            {--dry-run : Preview only, do not write anything}';

    protected $description = 'Recalculate each bank account from its ledger activity and print the mismatch against current_balance.';

    public function handle(): int
    {
        $accounts = BankAccount::with('account')->orderBy('name')->get();

        if ($accounts->isEmpty()) {
            $this->warn('No bank accounts found.');
            return self::SUCCESS;
        }

        $rows = [];
        $needsFix = 0;
        $writeEnabled = $this->option('fix') && !$this->option('dry-run');

        foreach ($accounts as $account) {
            $computed = round((float) $account->computeBalanceFromLedger(), 2);
            $stored = round((float) $account->current_balance, 2);
            $diff = round($computed - $stored, 2);

            if (abs($diff) > 0.01) {
                $needsFix++;
            }

            if ($writeEnabled && abs($diff) > 0.01) {
                $account->updateQuietly(['current_balance' => $computed]);
                $stored = $computed;
            }

            $rows[] = [
                'name' => $account->name,
                'currency' => $account->currency,
                'stored' => number_format($stored, 2),
                'computed' => number_format($computed, 2),
                'diff' => number_format($diff, 2),
                'status' => abs($diff) > 0.01 ? 'MISMATCH' : 'OK',
            ];
        }

        $this->table(['Account', 'Currency', 'Stored', 'Computed', 'Diff', 'Status'], $rows);

        if ($this->option('dry-run')) {
            $this->info("Dry run complete. {$needsFix} account(s) would be reconciled.");
            return self::SUCCESS;
        }

        if ($writeEnabled) {
            $this->info("Reconciliation complete. {$needsFix} account(s) were updated to their ledger-derived balance.");
            return self::SUCCESS;
        }

        $this->info("Review complete. {$needsFix} account(s) are out of sync with the ledger. Re-run with --fix to write the corrected balances.");

        return self::SUCCESS;
    }
}
