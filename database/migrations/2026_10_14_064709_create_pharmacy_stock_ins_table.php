<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pharmacy_stock_ins', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->date('date')->nullable();
            $table->foreignId('stock_location_id')->nullable()->constrained('pharmacy_stock_locations')->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->string('state')->default('draft');
            $table->timestamps();
        });

        Schema::create('pharmacy_stock_in_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_stock_in_id')->constrained('pharmacy_stock_ins')->cascadeOnDelete();
            $table->foreignId('medicine_id')->nullable()->constrained('pharmacy_medicines')->nullOnDelete();
            $table->foreignId('potency_id')->nullable()->constrained('pharmacy_potencies')->nullOnDelete();
            $table->foreignId('packing_id')->nullable()->constrained('pharmacy_packings')->nullOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('pharmacy_companies')->nullOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('pharmacy_groups')->nullOnDelete();
            $table->foreignId('rack_id')->nullable()->constrained('pharmacy_racks')->nullOnDelete();
            $table->string('batch')->nullable();
            $table->decimal('qty', 14, 2)->default(0);
            $table->decimal('mrp', 14, 2)->default(0);
            $table->string('mfd_date')->nullable();
            $table->date('exp_date')->nullable();
            $table->string('hsn_code')->nullable();
            $table->decimal('gst_percent', 8, 2)->default(0);
            $table->string('line_uid')->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacy_stock_in_lines');
        Schema::dropIfExists('pharmacy_stock_ins');
    }
};
