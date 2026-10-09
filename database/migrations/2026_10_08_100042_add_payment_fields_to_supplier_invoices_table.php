<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supplier_invoices', function (Blueprint $table) {
            $table->string('payment_mode', 30)->nullable()->after('balance');
            $table->decimal('payment_amount', 14, 2)->nullable()->after('payment_mode');
            $table->decimal('cash_given', 14, 2)->nullable()->after('payment_amount');
            $table->date('payment_date')->nullable()->after('cash_given');
            $table->string('payment_ref', 100)->nullable()->after('payment_date');
        });
    }

    public function down(): void
    {
        Schema::table('supplier_invoices', function (Blueprint $table) {
            $table->dropColumn([
                'payment_mode',
                'payment_amount',
                'cash_given',
                'payment_date',
                'payment_ref',
            ]);
        });
    }
};
