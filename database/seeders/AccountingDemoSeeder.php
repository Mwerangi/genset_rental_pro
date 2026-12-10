<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\Budget;
use App\Models\FiscalYear;
use App\Models\FixedAsset;
use App\Models\JournalEntry;
use App\Models\RecurringTemplate;
use App\Services\DepreciationService;
use App\Services\RecurringEntryService;
use App\Services\YearEndCloseService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Demo data for the accounting module. Safe to re-run: each section is
 * skipped when its marker data already exists. Requires ChartOfAccountsSeeder.
 *
 * Run on its own with: php artisan db:seed --class=AccountingDemoSeeder
 */
class AccountingDemoSeeder extends Seeder
{
    private const REF = 'DEMO-ACC';

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            $this->command?->error('AccountingDemoSeeder writes fake data and only runs in local/testing environments.');
            return;
        }

        if (! Account::where('code', '1110')->exists()) {
            $this->command?->warn('Chart of accounts missing — run ChartOfAccountsSeeder first.');
            return;
        }

        $this->seedFiscalYearsAndActivity();
        $this->seedFixedAssets();
        $this->seedOwnerEquity();
        $this->seedRecurringEntries();
        $this->seedTaxSettlement();
        $this->seedBudgets();
        $this->seedSplitReconciliationDemo();
        $this->seedBankReconciliationReportDemo();
        $this->seedCustomerSplitDemo();
        $this->seedApprovalDemo();
        $this->seedDepositsAndDebitNoteDemo();
    }

    /** Fiscal years 2025 + 2026 with a realistic ledger, then lock past periods. */
    private function seedFiscalYearsAndActivity(): void
    {
        foreach ([2025, 2026] as $y) {
            if (! FiscalYear::where('name', "FY{$y}")->exists()) {
                FiscalYear::createWithPeriods("FY{$y}", "{$y}-01-01", "{$y}-12-31");
            }
        }

        if (! JournalEntry::where('reference', self::REF)->exists()) {
            $this->post('2025-01-02', 'Owner capital injection', [['1110', 80_000_000, 0], ['3100', 0, 80_000_000]]);
            $this->post('2025-01-05', 'Purchase of generator fleet (cash)', [['1210', 45_000_000, 0], ['1110', 0, 45_000_000]]);

            $today  = Carbon::today();
            $cursor = Carbon::create(2025, 1, 1);
            $i = 0;
            while ($cursor->lte($today)) {
                $m      = $cursor->copy();
                $growth = 1 + $i * 0.04;
                $rental = (int) round(14_000_000 * $growth, -3);
                $deliv  = (int) round(1_200_000 * $growth, -3);
                $last   = $m->copy()->endOfMonth()->min($today)->toDateString();

                $this->post($m->copy()->day(10)->toDateString(), 'Rental revenue invoiced — ' . $m->format('M Y'), [
                    ['1140', $rental + $deliv, 0], ['4100', 0, $rental], ['4110', 0, $deliv],
                ]);
                if ($m->copy()->day(20)->lte($today)) {
                    $this->post($m->copy()->day(20)->toDateString(), 'Customer collections — ' . $m->format('M Y'), [
                        ['1110', (int) round(($rental + $deliv) * 0.9, -3), 0], ['1140', 0, (int) round(($rental + $deliv) * 0.9, -3)],
                    ]);
                }
                $this->post($m->copy()->day(15)->min($today)->toDateString(), 'Fuel & maintenance — ' . $m->format('M Y'), [
                    ['5110', (int) round(3_500_000 * $growth, -3), 0], ['5120', (int) round(1_800_000 * $growth, -3), 0],
                    ['1110', 0, (int) round(3_500_000 * $growth, -3) + (int) round(1_800_000 * $growth, -3)],
                ]);
                $this->post($last, 'Salaries & rent — ' . $m->format('M Y'), [
                    ['5210', 4_200_000, 0], ['5220', 1_500_000, 0], ['1110', 0, 5_700_000],
                ]);

                $cursor->addMonth();
                $i++;
            }

            // A draft left open in the current month so the period screen shows it
            $draft = JournalEntry::create([
                'entry_date'  => $today->toDateString(),
                'description' => 'Draft: year-end accrual awaiting approval',
                'source_type' => 'manual',
                'reference'   => self::REF,
                'status'      => 'draft',
            ]);
            $draft->lines()->createMany([
                ['account_id' => Account::where('code', '5240')->value('id'), 'debit' => 650_000, 'credit' => 0],
                ['account_id' => Account::where('code', '2140')->value('id'), 'debit' => 0, 'credit' => 650_000],
            ]);
        }

        // Lock everything before October 2026, in chronological order.
        AccountingPeriod::where('status', 'open')
            ->where('end_date', '<', '2026-10-01')
            ->orderBy('start_date')
            ->get()
            ->each(fn ($p) => $p->update(['status' => 'closed', 'closed_at' => now()]));

        // Year-end close FY2025: closing entry moves 2025 profit into Retained Earnings.
        $fy2025 = FiscalYear::where('name', 'FY2025')->first();
        if ($fy2025 && ! $fy2025->isClosed()) {
            app(YearEndCloseService::class)->close($fy2025);
        }
    }

    /** Asset register + monthly depreciation posted for 2026 (demo bypasses the lock on closed months). */
    private function seedFixedAssets(): void
    {
        if (FixedAsset::exists()) return;

        AccountingPeriod::withoutLock(function () {
            // Purchase of a vehicle in March 2026 (the 45M fleet purchase already exists in the 2025 ledger)
            $this->post('2026-03-12', 'Purchase of delivery truck (cash)', [['1220', 30_000_000, 0], ['1110', 0, 30_000_000]]);

            FixedAsset::create([
                'asset_number' => 'FA-0001', 'name' => 'Generator fleet (initial purchase)', 'category' => 'generator_fleet',
                'asset_account_code' => '1210', 'acquisition_date' => '2025-01-05', 'depreciation_start_date' => '2026-01-01',
                'cost' => 45_000_000, 'salvage_value' => 4_500_000, 'useful_life_months' => 60,
                'notes' => 'Register opened 1 Jan 2026; depreciation starts then.',
            ]);
            FixedAsset::create([
                'asset_number' => 'FA-0002', 'name' => 'Delivery truck — Isuzu FRR', 'category' => 'vehicle',
                'asset_account_code' => '1220', 'acquisition_date' => '2026-03-12', 'depreciation_start_date' => '2026-04-01',
                'cost' => 30_000_000, 'salvage_value' => 3_000_000, 'useful_life_months' => 48,
            ]);

            app(DepreciationService::class)->run(Carbon::today()->subMonthNoOverflow()->endOfMonth());
        });
    }

    /** Owner top-up and drawings in 2026 so the equity statement has movements. */
    private function seedOwnerEquity(): void
    {
        if (JournalEntry::where('source_type', 'owner_equity')->exists()) return;

        AccountingPeriod::withoutLock(function () {
            foreach ([
                ['2026-02-10', 'Owner capital top-up', [['1110', 20_000_000, 0], ['3100', 0, 20_000_000]]],
                ['2026-06-30', 'Owner drawings — mid-year', [['3300', 8_000_000, 0], ['1110', 0, 8_000_000]]],
                ['2026-11-15', 'Owner drawings — November', [['3300', 5_000_000, 0], ['1110', 0, 5_000_000]]],
            ] as [$date, $desc, $lines]) {
                $this->post($date, $desc, $lines, 'owner_equity');
            }
        });
    }

    /** Subscription, auto-reversing accrual and a prepayment (Oct–Nov posted), plus one template left due. */
    private function seedRecurringEntries(): void
    {
        if (RecurringTemplate::exists()) return;

        $this->post('2026-10-05', 'Prepayment — Annual equipment insurance', [['1170', 14_400_000, 0], ['1110', 0, 14_400_000]], 'recurring');

        RecurringTemplate::create([
            'name' => 'Accounting software subscription', 'kind' => 'recurring', 'frequency' => 'monthly',
            'next_run_date' => '2026-10-31',
            'lines' => [['account_code' => '5240', 'debit' => 350_000, 'credit' => 0], ['account_code' => '1110', 'debit' => 0, 'credit' => 350_000]],
        ]);
        RecurringTemplate::create([
            'name' => 'Accrued electricity & water', 'kind' => 'accrual', 'frequency' => 'monthly', 'auto_reverse' => true,
            'next_run_date' => '2026-10-31',
            'lines' => [['account_code' => '5220', 'debit' => 900_000, 'credit' => 0], ['account_code' => '2140', 'debit' => 0, 'credit' => 900_000]],
            'notes' => 'Month-end accrual for unbilled utilities; reverses on the 1st.',
        ]);
        RecurringTemplate::create([
            'name' => 'Amortise: Annual equipment insurance', 'kind' => 'prepayment', 'frequency' => 'monthly',
            'next_run_date' => '2026-10-31', 'runs_remaining' => 12, 'total_amount' => 14_400_000,
            'lines' => [['account_code' => '5240', 'debit' => 1, 'credit' => 0], ['account_code' => '1170', 'debit' => 0, 'credit' => 1]],
            'notes' => 'Paid 5 Oct 2026',
        ]);

        app(RecurringEntryService::class)->runDue(Carbon::parse('2026-11-30'));

        // Left due so the "Run Due Entries" button has something to do.
        RecurringTemplate::create([
            'name' => 'Quarterly security retainer', 'kind' => 'recurring', 'frequency' => 'quarterly',
            'next_run_date' => '2026-12-05',
            'lines' => [['account_code' => '5240', 'debit' => 1_500_000, 'credit' => 0], ['account_code' => '1110', 'debit' => 0, 'credit' => 1_500_000]],
        ]);
    }

    /** Output/input VAT and WHT for Oct–Nov; October VAT and WHT are settled, November is left due. */
    private function seedTaxSettlement(): void
    {
        if (JournalEntry::where('source_type', 'tax_settlement')->exists()) return;

        $this->post('2026-10-12', 'VAT on October rental invoices', [['1140', 3_600_000, 0], ['2120', 0, 3_600_000]], 'manual');
        $this->post('2026-10-15', 'Input VAT on October purchases', [['1180', 1_100_000, 0], ['1110', 0, 1_100_000]], 'manual');
        $this->post('2026-10-18', 'WHT withheld from supplier payments — October', [['2110', 450_000, 0], ['2130', 0, 450_000]], 'manual');
        $this->post('2026-11-07', 'VAT return settlement — October 2026', [['2120', 3_600_000, 0], ['1180', 0, 1_100_000], ['1110', 0, 2_500_000]], 'tax_settlement');
        $this->post('2026-11-07', 'WHT remittance — October 2026', [['2130', 450_000, 0], ['1110', 0, 450_000]], 'tax_settlement');
        $this->post('2026-11-12', 'VAT on November rental invoices', [['1140', 3_960_000, 0], ['2120', 0, 3_960_000]], 'manual');
        $this->post('2026-11-15', 'Input VAT on November purchases', [['1180', 1_250_000, 0], ['1110', 0, 1_250_000]], 'manual');
    }

    /** 2026 budget: revenue and main expense lines, a little above/below the demo run-rate. */
    private function seedBudgets(): void
    {
        if (Budget::where('year', 2026)->exists()) return;

        $plan = ['4100' => 17_500_000, '4110' => 1_500_000, '5110' => 4_000_000, '5120' => 2_000_000, '5210' => 4_200_000, '5220' => 2_000_000, '5240' => 1_200_000, '5260' => 1_200_000];
        foreach ($plan as $code => $monthly) {
            $id = Account::where('code', $code)->value('id');
            if (! $id) continue;
            foreach (range(1, 12) as $m) {
                Budget::create(['year' => 2026, 'month' => $m, 'account_id' => $id, 'amount' => $monthly]);
            }
        }
    }

    private function post(string $date, string $description, array $lines, string $source = 'manual'): void
    {
        $je = JournalEntry::create([
            'entry_date'  => $date,
            'description' => $description,
            'source_type' => $source,
            'reference'   => self::REF,
            'status'      => 'draft',
        ]);

        foreach ($lines as [$code, $debit, $credit]) {
            $je->lines()->create([
                'account_id' => Account::where('code', $code)->value('id'),
                'debit'      => $debit,
                'credit'     => $credit,
            ]);
        }

        $je->post();
    }

    /** Five 1M fuel expenses paid by ONE 5M bank debit — reconcile via the "Split" button. */
    private function seedSplitReconciliationDemo(): void
    {
        if (\App\Models\BankStatement::where('reference', 'SPLIT-DEMO-STMT')->exists()) return;
        $uid = \App\Models\User::where('email', 'admin@milelepower.co.tz')->value('id');

        $bank = \App\Models\BankAccount::where('name', 'CRDB TZS')->first();
        $cat  = \App\Models\ExpenseCategory::where('name', 'Fuel Purchase')->first();
        if (! $bank || ! $cat) return;

        $date = now()->startOfMonth()->addDays(2);
        foreach (range(1, 5) as $i) {
            $e = new \App\Models\Expense([
                'expense_number' => 'EXP-SPLIT-' . $i, 'expense_category_id' => $cat->id, 'account_id' => $cat->account_id,
                'bank_account_id' => $bank->id, 'description' => "Fuel for generator #{$i}",
                'amount' => 1000000, 'vat_amount' => 0, 'total_amount' => 1000000, 'amount_reconciled' => 0,
                'expense_date' => $date, 'reference' => 'SPLIT-DEMO-' . $i, 'status' => 'approved', 'created_by' => $uid,
            ]);
            $e->saveQuietly();
        }

        $st = \App\Models\BankStatement::create([
            'bank_account_id' => $bank->id, 'reference' => 'SPLIT-DEMO-STMT', 'created_by' => $uid,
            'period_from' => $date->copy()->startOfMonth(), 'period_to' => $date->copy()->endOfMonth(),
            'notes' => 'Demo: one 5,000,000 payment covering five fuel expenses',
        ]);
        \App\Models\BankTransaction::create([
            'bank_statement_id' => $st->id, 'transaction_date' => $date->copy()->addDay(), 'description' => 'FUEL STATION - batch payment (5 generators)',
            'reference' => 'TRF-SPLIT-001', 'amount' => 5000000, 'type' => 'debit', 'status' => 'pending',
        ]);
    }

    /** An uncleared payment in the books plus bank charges/interest on the statement that aren't booked yet. */
    private function seedBankReconciliationReportDemo(): void
    {
        if (\App\Models\Expense::where('expense_number', 'EXP-OUTSTANDING-1')->exists()) return;

        $bank = \App\Models\BankAccount::where('name', 'CRDB TZS')->first();
        $cat  = \App\Models\ExpenseCategory::where('name', 'Fuel Purchase')->first();
        $st   = \App\Models\BankStatement::where('reference', 'SPLIT-DEMO-STMT')->first();
        if (! $bank || ! $cat || ! $st) return;

        $uid  = \App\Models\User::where('email', 'admin@milelepower.co.tz')->value('id');
        $date = now()->startOfMonth()->addDays(8);

        $e = new \App\Models\Expense([
            'expense_number' => 'EXP-OUTSTANDING-1', 'expense_category_id' => $cat->id, 'account_id' => $cat->account_id,
            'bank_account_id' => $bank->id, 'description' => 'Cheque to fuel supplier (not yet cleared by bank)',
            'amount' => 450000, 'vat_amount' => 0, 'total_amount' => 450000, 'amount_reconciled' => 0,
            'expense_date' => $date, 'reference' => 'CHQ-0001', 'status' => 'posted', 'created_by' => $uid,
        ]);
        $e->saveQuietly();

        $je = app(\App\Services\JournalEntryService::class)->createAndPost(
            'Cheque to fuel supplier', 'expense', $e->id,
            [
                ['account_code' => Account::find($cat->account_id)->code, 'debit' => 450000, 'credit' => 0, 'description' => 'Fuel'],
                ['account_code' => Account::find($bank->account_id)->code, 'debit' => 0, 'credit' => 450000, 'description' => 'CRDB TZS'],
            ],
            $date->toDateString(), $uid, 'CHQ-0001'
        );
        $e->forceFill(['journal_entry_id' => $je?->id])->saveQuietly();

        foreach ([['Bank charges', 'debit', 8500, 'CHG-001'], ['Interest earned', 'credit', 12000, 'INT-001']] as [$d, $t, $a, $r]) {
            \App\Models\BankTransaction::create([
                'bank_statement_id' => $st->id, 'transaction_date' => $date->copy()->addDay(), 'description' => $d,
                'reference' => $r, 'amount' => $a, 'type' => $t, 'status' => 'pending',
            ]);
        }
    }

    /** Three customer payments received separately, then banked as ONE 3,000,000 credit — use Split on the credit line. */
    private function seedCustomerSplitDemo(): void
    {
        if (\App\Models\Invoice::where('invoice_number', 'INV-SPLIT-1')->exists()) return;

        $bank = \App\Models\BankAccount::where('name', 'CRDB TZS')->first();
        $st   = \App\Models\BankStatement::where('reference', 'SPLIT-DEMO-STMT')->first();
        $uid  = \App\Models\User::where('email', 'admin@milelepower.co.tz')->value('id');
        $client = \App\Models\Invoice::first()?->client_id;
        $ar = Account::where('code', '1140')->first();
        if (! $bank || ! $st || ! $client || ! $ar) return;

        $date = now()->startOfMonth()->addDays(4);
        foreach (range(1, 3) as $i) {
            $inv = new \App\Models\Invoice([
                'invoice_number' => 'INV-SPLIT-' . $i, 'invoice_type' => 'tax_invoice', 'client_id' => $client, 'status' => 'paid',
                'issue_date' => $date, 'due_date' => $date, 'subtotal' => 1000000, 'discount_amount' => 0, 'vat_rate' => 0, 'vat_amount' => 0,
                'total_amount' => 1000000, 'amount_paid' => 1000000, 'currency' => 'TZS', 'exchange_rate_to_tzs' => 1, 'created_by' => $uid,
            ]);
            $inv->saveQuietly();

            $pay = new \App\Models\InvoicePayment([
                'invoice_id' => $inv->id, 'payment_date' => $date, 'amount' => 1000000, 'payment_method' => 'bank_transfer',
                'bank_account_id' => $bank->id, 'receipt_number' => 'RCT-SPLIT-' . $i, 'recorded_by' => $uid, 'is_reversed' => false,
            ]);
            $pay->saveQuietly();

            $je = app(\App\Services\JournalEntryService::class)->createAndPost(
                "Payment {$inv->invoice_number}", 'invoice_payment', $pay->id,
                [
                    ['account_code' => Account::find($bank->account_id)->code, 'debit' => 1000000, 'credit' => 0, 'description' => 'CRDB TZS'],
                    ['account_code' => $ar->code, 'debit' => 0, 'credit' => 1000000, 'description' => 'Receivable'],
                ],
                $date->toDateString(), $uid, $pay->receipt_number
            );
            $pay->forceFill(['journal_entry_id' => $je?->id])->saveQuietly();
        }

        \App\Models\BankTransaction::create([
            'bank_statement_id' => $st->id, 'transaction_date' => $date->copy()->addDay(), 'description' => 'CUSTOMER DEPOSIT - batch (3 invoices)',
            'reference' => 'DEP-SPLIT-001', 'amount' => 3000000, 'type' => 'credit', 'status' => 'pending',
        ]);
    }

    /** Open invoice + a customer deposit (partly applied) + a draft debit note. */
    private function seedDepositsAndDebitNoteDemo(): void
    {
        if (\App\Models\Invoice::where('invoice_number', 'INV-DEP-DEMO')->exists()) return;

        $bank = \App\Models\BankAccount::where('name', 'CRDB TZS')->first();
        $uid  = \App\Models\User::where('email', 'admin@milelepower.co.tz')->value('id');
        $client = \App\Models\Invoice::first()?->client_id;
        if (! $bank || ! $client || ! Account::where('code', '2150')->exists()) return;

        $svc  = app(\App\Services\JournalEntryService::class);
        $date = now()->toDateString();

        $inv = new \App\Models\Invoice([
            'invoice_number' => 'INV-DEP-DEMO', 'invoice_type' => 'tax_invoice', 'client_id' => $client, 'status' => 'sent',
            'issue_date' => $date, 'due_date' => $date, 'subtotal' => 3000000, 'discount_amount' => 0, 'vat_rate' => 0, 'vat_amount' => 0,
            'total_amount' => 3000000, 'amount_paid' => 0, 'currency' => 'TZS', 'exchange_rate_to_tzs' => 1, 'created_by' => $uid,
        ]);
        $inv->saveQuietly();
        $svc->createAndPost('Invoice INV-DEP-DEMO', 'invoice', $inv->id, [
            ['account_code' => '1140', 'debit' => 3000000, 'credit' => 0, 'description' => 'Receivable'],
            ['account_code' => '4100', 'debit' => 0, 'credit' => 3000000, 'description' => 'Rental revenue'],
        ], $date, $uid);

        $dep = \App\Models\CustomerDeposit::create([
            'client_id' => $client, 'bank_account_id' => $bank->id, 'amount' => 2000000, 'received_date' => $date,
            'payment_method' => 'bank_transfer', 'reference' => 'ADV-DEMO-001', 'status' => 'open', 'created_by' => $uid,
        ]);
        $dep->update(['journal_entry_id' => $svc->onCustomerDepositReceived($dep)?->id]);

        $je = $svc->onCustomerDepositApplied($dep, $inv, 1000000, $date, $uid);
        \App\Models\CustomerDepositApplication::create([
            'customer_deposit_id' => $dep->id, 'type' => 'invoice', 'invoice_id' => $inv->id, 'amount' => 1000000,
            'applied_date' => $date, 'journal_entry_id' => $je?->id, 'created_by' => $uid,
        ]);
        $dep->update(['amount_applied' => 1000000]);
        $inv->forceFill(['amount_paid' => 1000000, 'status' => 'partially_paid'])->saveQuietly();

        \App\Models\DebitNote::create([
            'invoice_id' => $inv->id, 'client_id' => $client, 'reason' => 'Extra running hours beyond contract',
            'amount' => 200000, 'vat_amount' => 36000, 'total_amount' => 236000, 'status' => 'draft',
            'issued_date' => $date, 'issued_by' => $uid,
        ]);
    }

    /** A second user drafts an entry; with maker-checker ON the admin must approve it. */
    private function seedApprovalDemo(): void
    {
        $maker = \App\Models\User::firstOrCreate(
            ['email' => 'accountant@milelepower.co.tz'],
            ['name' => 'Demo Accountant', 'password' => \Illuminate\Support\Facades\Hash::make('password123'), 'role' => 'accountant', 'status' => 'active']
        );
        \App\Models\CompanySetting::current()->update(['require_je_approval' => true]);

        if (JournalEntry::where('reference', 'APPR-DEMO-1')->exists()) return;

        $entry = JournalEntry::create([
            'entry_number' => 'JE-APPR-0001', 'entry_date' => now()->startOfMonth()->addDays(5), 'description' => 'Reclass: office supplies bought on staff card (awaiting approval)',
            'reference' => 'APPR-DEMO-1', 'source_type' => 'manual', 'status' => 'draft', 'created_by' => $maker->id,
        ]);
        foreach ([['5240', 120000, 0], ['1110', 0, 120000]] as [$code, $d, $c]) {
            $entry->lines()->create(['account_id' => Account::where('code', $code)->value('id'), 'debit' => $d, 'credit' => $c, 'description' => 'Office supplies']);
        }
    }
}
