<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_discount_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_discount_id')->constrained('supplier_discounts')->cascadeOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('pharmacy_groups')->nullOnDelete();
            $table->decimal('discount_percent', 8, 2)->default(0);
            $table->foreignId('company_id')->nullable()->constrained('pharmacy_companies')->nullOnDelete();
            $table->foreignId('medicine_id')->nullable()->constrained('pharmacy_medicines')->nullOnDelete();
            $table->foreignId('potency_id')->nullable()->constrained('pharmacy_potencies')->nullOnDelete();
            $table->foreignId('packing_id')->nullable()->constrained('pharmacy_packings')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_discount_lines');
    }
};