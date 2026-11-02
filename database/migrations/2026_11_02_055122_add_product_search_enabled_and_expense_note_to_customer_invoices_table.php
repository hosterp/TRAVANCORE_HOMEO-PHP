<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_invoices', function (Blueprint $table) {
            if (! Schema::hasColumn('customer_invoices', 'product_search_enabled')) {
                $table->boolean('product_search_enabled')->default(false)->after('expiry_medicine');
            }
            if (! Schema::hasColumn('customer_invoices', 'expense_note')) {
                $table->string('expense_note')->nullable()->after('expense');
            }
        });
    }

    public function down(): void
    {
        Schema::table('customer_invoices', function (Blueprint $table) {
            if (Schema::hasColumn('customer_invoices', 'product_search_enabled')) {
                $table->dropColumn('product_search_enabled');
            }
            if (Schema::hasColumn('customer_invoices', 'expense_note')) {
                $table->dropColumn('expense_note');
            }
        });
    }
};
