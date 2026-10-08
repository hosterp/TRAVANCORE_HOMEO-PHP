<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_additional_discounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_supplier_id')->constrained('pharmacy_suppliers')->cascadeOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('pharmacy_groups')->nullOnDelete();
            $table->foreignId('potency_id')->nullable()->constrained('pharmacy_potencies')->nullOnDelete();
            $table->foreignId('packing_id')->nullable()->constrained('pharmacy_packings')->nullOnDelete();
            $table->decimal('discount_percent', 8, 2)->default(0);
            $table->unsignedInteger('expiry_months')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_additional_discounts');
    }
};