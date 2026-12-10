<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fiscal_years', function (Blueprint $table) {
            $table->unsignedBigInteger('closing_entry_id')->nullable();
            $table->decimal('net_profit', 15, 2)->nullable();
            $table->timestamp('reopened_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('fiscal_years', function (Blueprint $table) {
            $table->dropColumn(['closing_entry_id', 'net_profit', 'reopened_at']);
        });
    }
};
