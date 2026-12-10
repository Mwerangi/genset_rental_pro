<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recurring_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('kind')->default('recurring'); // recurring | accrual | prepayment
            $table->string('frequency')->default('monthly'); // monthly | quarterly | yearly
            $table->date('next_run_date');
            $table->date('end_date')->nullable();
            $table->unsignedSmallInteger('runs_remaining')->nullable();
            $table->boolean('auto_reverse')->default(false);
            $table->json('lines');
            $table->decimal('total_amount', 15, 2)->nullable();   // prepayments: amount to amortise
            $table->decimal('amortized', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->date('last_run_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('recurring_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recurring_template_id')->constrained()->cascadeOnDelete();
            $table->date('run_date');
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->date('reversal_date')->nullable();
            $table->foreignId('reversal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recurring_runs');
        Schema::dropIfExists('recurring_templates');
    }
};
