<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->unsignedBigInteger('posted_by')->nullable()->after('posted_at');
        });
        Schema::table('company_settings', function (Blueprint $table) {
            $table->boolean('require_je_approval')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('journal_entries', fn (Blueprint $t) => $t->dropColumn('posted_by'));
        Schema::table('company_settings', fn (Blueprint $t) => $t->dropColumn('require_je_approval'));
    }
};
