<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_invoices', function (Blueprint $table) {
            $table->string('discount_type')->default('percentage')->after('discount_category_id');
            $table->decimal('discount_rate', 14, 2)->default(0)->after('discount_type');
            $table->decimal('discount_total', 14, 2)->default(0)->after('discount_rate');
            $table->decimal('expense_amt', 14, 2)->default(0)->after('expense');
            $table->foreignId('billed_by')->nullable()->after('verified_by')->constrained('users')->nullOnDelete();
        });

        Schema::table('customer_invoice_lines', function (Blueprint $table) {
            $table->foreignId('rack_id')->nullable()->after('group_id')->constrained('pharmacy_racks')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('customer_invoice_lines', function (Blueprint $table) {
            $table->dropConstrainedForeignId('rack_id');
        });

        Schema::table('customer_invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('billed_by');
            $table->dropColumn(['discount_type', 'discount_rate', 'discount_total', 'expense_amt']);
        });
    }
};
