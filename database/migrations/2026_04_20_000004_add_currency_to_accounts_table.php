<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('accounts', 'currency')) {
        Schema::table('accounts', function (Blueprint $table) {
            // Currency this account operates in. NULL / 'TZS' = base currency.
            $table->string('currency', 10)->nullable()->default('TZS')->after('normal_balance');
        });
        }

        // Back-fill from linked bank accounts
        if (DB::getDriverName() === 'sqlite') {
            DB::statement("
                UPDATE accounts
                SET currency = (SELECT ba.currency FROM bank_accounts ba WHERE ba.account_id = accounts.id)
                WHERE EXISTS (
                    SELECT 1 FROM bank_accounts ba
                    WHERE ba.account_id = accounts.id AND ba.currency IS NOT NULL AND ba.currency <> ''
                )
            ");
        } else {
            DB::statement("
                UPDATE accounts a
                INNER JOIN bank_accounts ba ON ba.account_id = a.id
                SET a.currency = ba.currency
                WHERE ba.currency IS NOT NULL AND ba.currency <> ''
            ");
        }
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropColumn('currency');
        });
    }
};
