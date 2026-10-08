<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_customer_id')->nullable()->constrained('pharmacy_customers')->nullOnDelete();
            $table->string('invoice_number')->nullable();
            $table->date('invoice_date')->nullable();
            $table->decimal('balance', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->string('payment_mode')->nullable();
            $table->string('status')->nullable();
            $table->string('state')->default('draft');
            $table->string('payment_state')->nullable();
            $table->boolean('is_credit_customer')->default(false);
            $table->boolean('is_holding_invoice')->default(false);
            $table->boolean('is_packing_invoice')->default(false);
            $table->boolean('is_quotation_invoice')->default(false);
            $table->boolean('is_b2b_invoice')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_invoices');
    }
};
