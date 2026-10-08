<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supplier_invoices', function (Blueprint $table) {
            $table->string('pharmacy_inv_no')->nullable()->after('id');
            $table->string('po_number')->nullable()->after('supplier_invoice_no');
            $table->decimal('invoice_amount', 14, 2)->default(0)->after('delivery_date');
            $table->string('previous_invoice')->nullable()->after('invoice_amount');
            $table->text('address')->nullable()->after('previous_invoice');
            $table->decimal('discount_total', 14, 2)->default(0)->after('bill_discount');
            $table->decimal('balance', 14, 2)->default(0)->after('total');
            $table->string('validated_by')->nullable()->after('remarks');
        });

        Schema::table('supplier_invoice_lines', function (Blueprint $table) {
            $table->decimal('ordered_qty', 14, 2)->default(0)->after('mrp');
            $table->decimal('received_qty', 14, 2)->default(0)->after('ordered_qty');
            $table->decimal('free_qty', 14, 2)->default(0)->after('received_qty');
        });
    }

    public function down(): void
    {
        Schema::table('supplier_invoice_lines', function (Blueprint $table) {
            $table->dropColumn(['ordered_qty', 'received_qty', 'free_qty']);
        });

        Schema::table('supplier_invoices', function (Blueprint $table) {
            $table->dropColumn([
                'pharmacy_inv_no',
                'po_number',
                'invoice_amount',
                'previous_invoice',
                'address',
                'discount_total',
                'balance',
                'validated_by',
            ]);
        });
    }
};
