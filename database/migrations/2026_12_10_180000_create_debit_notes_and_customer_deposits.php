<?php

use App\Models\Account;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('debit_notes', function (Blueprint $table) {
            $table->id();
            $table->string('dn_number', 30)->unique();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->string('reason');
            $table->decimal('amount', 12, 2);
            $table->decimal('vat_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->string('status', 20)->default('draft');
            $table->date('issued_date');
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('customer_deposits', function (Blueprint $table) {
            $table->id();
            $table->string('deposit_number', 30)->unique();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('bank_account_id')->constrained('bank_accounts')->restrictOnDelete();
            $table->decimal('amount', 14, 2);
            $table->decimal('amount_applied', 14, 2)->default(0);
            $table->decimal('amount_refunded', 14, 2)->default(0);
            $table->date('received_date');
            $table->string('payment_method', 30)->nullable();
            $table->string('reference')->nullable();
            $table->string('status', 20)->default('open');
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('customer_deposit_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_deposit_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10); // invoice | refund
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('bank_account_id')->nullable()->constrained('bank_accounts')->nullOnDelete();
            $table->decimal('amount', 14, 2);
            $table->date('applied_date');
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $parent = Account::where('code', '2100')->first();
        Account::firstOrCreate(['code' => '2150'], [
            'name' => 'Customer Deposits', 'type' => 'liability', 'sub_type' => 'current_liability',
            'normal_balance' => 'credit', 'is_system' => true, 'parent_id' => $parent?->id,
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_deposit_applications');
        Schema::dropIfExists('customer_deposits');
        Schema::dropIfExists('debit_notes');
    }
};
