<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_invoices', function (Blueprint $table) {
            if (! Schema::hasColumn('customer_invoices', 'po_number')) {
                $table->string('po_number')->nullable()->after('delivery_date');
            }
            if (! Schema::hasColumn('customer_invoices', 'invoice_amount')) {
                $table->decimal('invoice_amount', 14, 2)->default(0)->after('po_number');
            }
            if (! Schema::hasColumn('customer_invoices', 'previous_invoice')) {
                $table->string('previous_invoice')->nullable()->after('invoice_amount');
            }
        });

        Schema::table('customer_invoice_lines', function (Blueprint $table) {
            if (! Schema::hasColumn('customer_invoice_lines', 'ordered_qty')) {
                $table->decimal('ordered_qty', 14, 2)->default(0)->after('mrp');
            }
            if (! Schema::hasColumn('customer_invoice_lines', 'received_qty')) {
                $table->decimal('received_qty', 14, 2)->default(0)->after('ordered_qty');
            }
            if (! Schema::hasColumn('customer_invoice_lines', 'free_qty')) {
                $table->decimal('free_qty', 14, 2)->default(0)->after('received_qty');
            }
        });
    }

    public function down(): void
    {
        Schema::table('customer_invoice_lines', function (Blueprint $table) {
            $table->dropColumn(['ordered_qty', 'received_qty', 'free_qty']);
        });

        Schema::table('customer_invoices', function (Blueprint $table) {
            $table->dropColumn(['po_number', 'invoice_amount', 'previous_invoice']);
        });
    }
};
