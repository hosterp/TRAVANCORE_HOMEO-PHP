<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_invoice_lines', function (Blueprint $table) {
            $table->decimal('stock_in_hand', 14, 2)->default(0)->after('entry_stock_id');
        });
    }

    public function down(): void
    {
        Schema::table('customer_invoice_lines', function (Blueprint $table) {
            $table->dropColumn('stock_in_hand');
        });
    }
};
