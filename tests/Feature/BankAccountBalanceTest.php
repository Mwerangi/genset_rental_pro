<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use Tests\TestCase;

class BankAccountBalanceTest extends TestCase
{
    public function test_bank_account_calculation_includes_posted_expense_outflows(): void
    {
        $computed = BankAccount::calculateNetBalanceFromTotals([
            'money_in' => 1000000,
            'money_out' => 0,
            'cash_out' => 0,
            'expense_out' => 350000,
            'transfer_in' => 0,
            'transfer_out' => 0,
        ]);

        $this->assertSame(650000.0, $computed);
    }
}
