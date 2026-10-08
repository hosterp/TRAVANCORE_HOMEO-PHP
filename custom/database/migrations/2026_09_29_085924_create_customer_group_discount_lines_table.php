<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_group_discount_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_group_discount_id')->constrained('customer_group_discounts')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('pharmacy_companies')->nullOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('pharmacy_groups')->nullOnDelete();
            $table->foreignId('potency_id')->nullable()->constrained('pharmacy_potencies')->nullOnDelete();
            $table->foreignId('packing_id')->nullable()->constrained('pharmacy_packings')->nullOnDelete();
            $table->decimal('discount_percent', 8, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_group_discount_lines');
    }
};