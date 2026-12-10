<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bank_transaction_allocations', function (Blueprint $table) {
            $table->foreignId('expense_id')->nullable()->change();
            $table->foreignId('invoice_payment_id')->nullable()->after('expense_id')->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('bank_transaction_allocations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invoice_payment_id');
        });
    }
};
