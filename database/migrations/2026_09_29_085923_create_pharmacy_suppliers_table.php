<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pharmacy_suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('place')->nullable();
            $table->boolean('is_b2b')->default(false);
            $table->boolean('is_b2c')->default(false);
            $table->string('gst_no')->nullable();
            $table->text('address')->nullable();
            $table->string('mobile')->nullable();
            $table->string('email')->nullable();
            $table->decimal('credit_limit_amount', 14, 2)->default(0);
            $table->unsignedInteger('credit_limit_days')->default(0);
            $table->foreignId('discount_category_id')->nullable()->constrained('customer_discounts')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacy_suppliers');
    }
};