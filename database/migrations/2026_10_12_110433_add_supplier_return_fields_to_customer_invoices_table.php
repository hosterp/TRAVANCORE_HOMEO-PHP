<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_invoices', function (Blueprint $table) {
            $table->foreignId('pharmacy_supplier_id')
                ->nullable()
                ->after('pharmacy_customer_id')
                ->constrained('pharmacy_suppliers')
                ->nullOnDelete();
            $table->foreignId('source_supplier_invoice_id')
                ->nullable()
                ->after('pharmacy_supplier_id')
                ->constrained('supplier_invoices')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('customer_invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('source_supplier_invoice_id');
            $table->dropConstrainedForeignId('pharmacy_supplier_id');
        });
    }
};
