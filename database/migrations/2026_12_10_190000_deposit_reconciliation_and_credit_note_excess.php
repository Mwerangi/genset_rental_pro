<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bank_transaction_allocations', function (Blueprint $table) {
            $table->foreignId('customer_deposit_id')->nullable()->after('invoice_payment_id')->constrained('customer_deposits')->nullOnDelete();
        });

        Schema::table('customer_deposits', function (Blueprint $table) {
            $table->unsignedBigInteger('bank_account_id')->nullable()->change();
            $table->foreignId('credit_note_id')->nullable()->after('journal_entry_id')->constrained('credit_notes')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('customer_deposits', function (Blueprint $table) {
            $table->dropConstrainedForeignId('credit_note_id');
        });
        Schema::table('bank_transaction_allocations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_deposit_id');
        });
    }
};
