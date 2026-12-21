<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_invoice_lines', function (Blueprint $table) {
            if (! Schema::hasColumn('customer_invoice_lines', 'stock_allocated')) {
                $table->boolean('stock_allocated')->default(false)->after('stock_in_hand');
            }
        });
    }

    public function down(): void
    {
        Schema::table('customer_invoice_lines', function (Blueprint $table) {
            if (Schema::hasColumn('customer_invoice_lines', 'stock_allocated')) {
                $table->dropColumn('stock_allocated');
            }
        });
    }
};
