<?php

use App\Models\Account;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cross-currency payments: `amount` stays in the invoice currency (it settles the
        // invoice); these columns capture what actually hit the bank.
        Schema::table('invoice_payments', function (Blueprint $table) {
            $table->char('payment_currency', 3)->nullable()->after('amount');
            $table->decimal('amount_received', 14, 2)->nullable()->after('payment_currency');
            $table->decimal('payment_exchange_rate', 12, 4)->nullable()->after('amount_received');
            $table->decimal('amount_tzs', 16, 2)->nullable()->after('payment_exchange_rate');
        });

        // Supplementary (extra-charge) invoices linked to the original invoice.
        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('parent_invoice_id')->nullable()->after('converted_from_id')
                ->constrained('invoices')->nullOnDelete();
        });

        Schema::create('invoice_currency_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->char('from_currency', 3);
            $table->char('to_currency', 3);
            $table->decimal('from_rate', 12, 4);
            $table->decimal('to_rate', 12, 4);
            $table->boolean('converted_amounts')->default(true);
            $table->decimal('old_total', 14, 2);
            $table->decimal('new_total', 14, 2);
            $table->string('reason', 500);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $income = Account::where('code', '4000')->first();
        Account::firstOrCreate(['code' => '4200'], [
            'name' => 'Foreign Exchange Gain', 'type' => 'revenue', 'sub_type' => 'other',
            'normal_balance' => 'credit', 'is_system' => true, 'parent_id' => $income?->id,
        ]);
        $fin = Account::where('code', '5300')->first();
        Account::firstOrCreate(['code' => '5340'], [
            'name' => 'Foreign Exchange Loss', 'type' => 'expense', 'sub_type' => 'financial',
            'normal_balance' => 'debit', 'is_system' => true, 'parent_id' => $fin?->id,
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_currency_changes');

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropForeign(['parent_invoice_id']);
            $table->dropColumn('parent_invoice_id');
        });

        Schema::table('invoice_payments', function (Blueprint $table) {
            $table->dropColumn(['payment_currency', 'amount_received', 'payment_exchange_rate', 'amount_tzs']);
        });
    }
};
