<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Add discount and new status values to invoices
        if (! Schema::hasColumn('invoices', 'discount_amount')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->decimal('discount_amount', 12, 2)->default(0)->after('subtotal');
                $table->string('discount_reason')->nullable()->after('discount_amount');
            });
        }

        // Expand the status enum to include disputed and written_off
        if (DB::getDriverName() === 'sqlite') {
            Schema::table('invoices', function (Blueprint $table) {
                $table->enum('status', ['draft','sent','partially_paid','paid','void','declined','disputed','written_off'])->default('draft')->change();
            });
        } else {
            DB::statement("ALTER TABLE invoices MODIFY COLUMN status ENUM(
                'draft','sent','partially_paid','paid','void','declined','disputed','written_off'
            ) NOT NULL DEFAULT 'draft'");
        }

        // Expand item_type enum to include extra_days, damage, penalty, credit
        if (DB::getDriverName() === 'sqlite') {
            Schema::table('invoice_items', function (Blueprint $table) {
                $table->enum('item_type', ['genset_rental','delivery','fuel','maintenance','extra_days','damage','penalty','credit','other'])->default('genset_rental')->change();
            });
        } else {
            DB::statement("ALTER TABLE invoice_items MODIFY COLUMN item_type ENUM(
                'genset_rental','delivery','fuel','maintenance','extra_days','damage','penalty','credit','other'
            ) NOT NULL DEFAULT 'genset_rental'");
        }
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['discount_amount', 'discount_reason']);
        });

        if (DB::getDriverName() === 'sqlite') {
            Schema::table('invoices', function (Blueprint $table) {
                $table->enum('status', ['draft','sent','partially_paid','paid','void','declined'])->default('draft')->change();
            });
            Schema::table('invoice_items', function (Blueprint $table) {
                $table->enum('item_type', ['genset_rental','delivery','fuel','maintenance','other'])->default('genset_rental')->change();
            });
        } else {
            DB::statement("ALTER TABLE invoices MODIFY COLUMN status ENUM(
                'draft','sent','partially_paid','paid','void','declined'
            ) NOT NULL DEFAULT 'draft'");
            DB::statement("ALTER TABLE invoice_items MODIFY COLUMN item_type ENUM(
                'genset_rental','delivery','fuel','maintenance','other'
            ) NOT NULL DEFAULT 'genset_rental'");
        }
    }
};
