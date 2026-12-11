<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $statuses = ['draft', 'sent', 'partially_paid', 'paid', 'void', 'declined', 'disputed', 'written_off', 'expired'];

    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            if (! Schema::hasColumn('invoices', 'payment_terms_days')) {
                $table->unsignedSmallInteger('payment_terms_days')->nullable();
                $table->timestamp('expired_at')->nullable();
                $table->foreignId('expired_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('expiry_reason')->nullable();
            }
        });

        if (DB::getDriverName() === 'sqlite') {
            Schema::table('invoices', function (Blueprint $table) {
                $table->enum('status', $this->statuses)->default('draft')->change();
            });
        } else {
            $list = "'" . implode("','", $this->statuses) . "'";
            DB::statement("ALTER TABLE invoices MODIFY COLUMN status ENUM({$list}) NOT NULL DEFAULT 'draft'");
        }

        if (! Schema::hasTable('invoice_due_extensions')) {
            Schema::create('invoice_due_extensions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
                $table->date('old_due_date');
                $table->date('new_due_date');
                $table->string('reason')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_due_extensions');

        // Expired invoices cannot exist once the enum value is removed
        DB::table('invoices')->where('status', 'expired')->update(['status' => 'sent']);

        if (DB::getDriverName() !== 'sqlite') {
            $list = "'" . implode("','", array_diff($this->statuses, ['expired'])) . "'";
            DB::statement("ALTER TABLE invoices MODIFY COLUMN status ENUM({$list}) NOT NULL DEFAULT 'draft'");
        }

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('expired_by');
            $table->dropColumn(['payment_terms_days', 'expired_at', 'expiry_reason']);
        });
    }
};
