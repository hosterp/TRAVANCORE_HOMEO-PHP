<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entry_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->nullable()->constrained('pharmacy_medicines')->nullOnDelete();
            $table->foreignId('potency_id')->nullable()->constrained('pharmacy_potencies')->nullOnDelete();
            $table->foreignId('packing_id')->nullable()->constrained('pharmacy_packings')->nullOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('pharmacy_companies')->nullOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('pharmacy_groups')->nullOnDelete();
            $table->foreignId('rack_id')->nullable()->constrained('pharmacy_racks')->nullOnDelete();
            $table->decimal('item_qty', 14, 2)->default(0);
            $table->decimal('stock', 14, 2)->default(0);
            $table->decimal('hold_qty', 14, 2)->default(0);
            $table->date('stock_date')->nullable();
            $table->decimal('mrp', 14, 2)->default(0);
            $table->decimal('unit_price', 14, 2)->default(0);
            $table->string('batch')->nullable();
            $table->string('mfd_date')->nullable();
            $table->date('exp_date')->nullable();
            $table->string('hsn_code')->nullable();
            $table->decimal('gst_percent', 5, 2)->default(0);
            $table->string('line_uid')->nullable()->unique();
            $table->string('expiry_color_state')->nullable();
            $table->timestamps();
            $table->index(['rack_id', 'batch']);
            $table->index('exp_date');
        });

        Schema::create('pharmacy_stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->date('date')->nullable();
            $table->foreignId('from_rack_id')->nullable()->constrained('pharmacy_racks')->nullOnDelete();
            $table->foreignId('to_rack_id')->nullable()->constrained('pharmacy_racks')->nullOnDelete();
            $table->string('state')->default('draft');
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('pharmacy_stock_transfer_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_stock_transfer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('entry_stock_id')->constrained('entry_stocks')->cascadeOnDelete();
            $table->decimal('quantity', 14, 2)->default(0);
            $table->decimal('transfer_qty', 14, 2)->default(0);
            $table->timestamps();
        });

        Schema::table('customer_invoices', function (Blueprint $table) {
            $table->string('phone_no')->nullable();
            $table->text('address')->nullable();
            $table->string('gst_type')->default('minus');
            $table->foreignId('responsible_person_id')->nullable()->constrained('pharmacy_responsibles')->nullOnDelete();
            $table->foreignId('discount_category_id')->nullable()->constrained('customer_discounts')->nullOnDelete();
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('expense', 14, 2)->default(0);
            $table->decimal('cgst', 14, 2)->default(0);
            $table->decimal('sgst', 14, 2)->default(0);
            $table->decimal('tax_total', 14, 2)->default(0);
            $table->timestamp('staff_verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('delivery_date')->nullable();
            $table->boolean('holding_is_open')->default(false);
            $table->boolean('packing_is_open')->default(false);
            $table->boolean('quotation_is_open')->default(false);
            $table->string('sequence_name')->nullable();
        });

        Schema::create('customer_invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_invoice_id')->constrained('customer_invoices')->cascadeOnDelete();
            $table->foreignId('medicine_id')->nullable()->constrained('pharmacy_medicines')->nullOnDelete();
            $table->foreignId('potency_id')->nullable()->constrained('pharmacy_potencies')->nullOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('pharmacy_companies')->nullOnDelete();
            $table->foreignId('packing_id')->nullable()->constrained('pharmacy_packings')->nullOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('pharmacy_groups')->nullOnDelete();
            $table->foreignId('entry_stock_id')->nullable()->constrained('entry_stocks')->nullOnDelete();
            $table->string('batch')->nullable();
            $table->string('mfg')->nullable();
            $table->date('exp')->nullable();
            $table->decimal('mrp', 14, 2)->default(0);
            $table->decimal('qty', 14, 2)->default(0);
            $table->decimal('discount_percent', 8, 2)->default(0);
            $table->decimal('unit_tp', 14, 2)->default(0);
            $table->decimal('unit_p', 14, 2)->default(0);
            $table->decimal('tax_percent', 5, 2)->default(0);
            $table->decimal('tax_amt', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->string('hsn')->nullable();
            $table->timestamps();
        });

        Schema::create('supplier_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_supplier_id')->nullable()->constrained('pharmacy_suppliers')->nullOnDelete();
            $table->string('supplier_invoice_no')->nullable();
            $table->date('invoice_date')->nullable();
            $table->date('delivery_date')->nullable();
            $table->string('state')->default('draft');
            $table->decimal('tax', 14, 2)->default(0);
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('bill_discount', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('supplier_invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('medicine_id')->nullable()->constrained('pharmacy_medicines')->nullOnDelete();
            $table->foreignId('potency_id')->nullable()->constrained('pharmacy_potencies')->nullOnDelete();
            $table->foreignId('packing_id')->nullable()->constrained('pharmacy_packings')->nullOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('pharmacy_companies')->nullOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('pharmacy_groups')->nullOnDelete();
            $table->foreignId('rack_id')->nullable()->constrained('pharmacy_racks')->nullOnDelete();
            $table->string('batch')->nullable();
            $table->string('mfd')->nullable();
            $table->date('exp')->nullable();
            $table->decimal('mrp', 14, 2)->default(0);
            $table->decimal('qty', 14, 2)->default(0);
            $table->decimal('u_price', 14, 2)->default(0);
            $table->decimal('discount_percent', 8, 2)->default(0);
            $table->decimal('tax_percent', 5, 2)->default(0);
            $table->decimal('tax_amt', 14, 2)->default(0);
            $table->decimal('grand_total', 14, 2)->default(0);
            $table->string('hsn')->nullable();
            $table->string('line_uid')->nullable()->unique();
            $table->text('qr_payload')->nullable();
            $table->timestamps();
        });

        Schema::create('partner_payments', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->date('date')->nullable();
            $table->foreignId('pharmacy_customer_id')->nullable()->constrained('pharmacy_customers')->nullOnDelete();
            $table->foreignId('responsible_person_id')->nullable()->constrained('pharmacy_responsibles')->nullOnDelete();
            $table->string('payment_mode')->default('cash');
            $table->decimal('received_amount', 14, 2)->default(0);
            $table->string('state')->default('draft');
            $table->text('remarks')->nullable();
            $table->string('cheque_no')->nullable();
            $table->date('cheque_date')->nullable();
            $table->date('deposit_date')->nullable();
            $table->foreignId('bank_detail_id')->nullable()->constrained('bank_details')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('partner_payment_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_invoice_id')->nullable()->constrained('customer_invoices')->nullOnDelete();
            $table->string('invoice_number')->nullable();
            $table->decimal('total', 14, 2)->default(0);
            $table->decimal('balance_due', 14, 2)->default(0);
            $table->decimal('amount_to_pay', 14, 2)->default(0);
            $table->decimal('balance_after', 14, 2)->default(0);
            $table->boolean('selected')->default(true);
            $table->timestamps();
        });

        Schema::create('cheque_entries', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('cheque_no')->nullable();
            $table->foreignId('pharmacy_customer_id')->nullable()->constrained('pharmacy_customers')->nullOnDelete();
            $table->foreignId('partner_payment_id')->nullable()->constrained('partner_payments')->nullOnDelete();
            $table->decimal('cheque_amount', 14, 2)->default(0);
            $table->date('cheque_date')->nullable();
            $table->date('deposit_date')->nullable();
            $table->foreignId('bank_detail_id')->nullable()->constrained('bank_details')->nullOnDelete();
            $table->string('branch')->nullable();
            $table->string('ifsc')->nullable();
            $table->string('state')->default('draft');
            $table->timestamps();
            $table->index(['deposit_date', 'state']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cheque_entries');
        Schema::dropIfExists('partner_payment_lines');
        Schema::dropIfExists('partner_payments');
        Schema::dropIfExists('supplier_invoice_lines');
        Schema::dropIfExists('supplier_invoices');
        Schema::dropIfExists('customer_invoice_lines');
        Schema::table('customer_invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('responsible_person_id');
            $table->dropConstrainedForeignId('discount_category_id');
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn([
                'phone_no', 'address', 'gst_type', 'subtotal', 'expense', 'cgst', 'sgst', 'tax_total',
                'staff_verified_at', 'delivery_date', 'holding_is_open', 'packing_is_open',
                'quotation_is_open', 'sequence_name',
            ]);
        });
        Schema::dropIfExists('pharmacy_stock_transfer_lines');
        Schema::dropIfExists('pharmacy_stock_transfers');
        Schema::dropIfExists('entry_stocks');
    }
};
