<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_invoices', function (Blueprint $table) {
            $table->boolean('is_debit_note')->default(false)->after('is_credit_note');
            $table->foreignId('source_customer_invoice_id')
                ->nullable()
                ->after('source_supplier_invoice_id')
                ->constrained('customer_invoices')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('customer_invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('source_customer_invoice_id');
            $table->dropColumn('is_debit_note');
        });
    }
};
