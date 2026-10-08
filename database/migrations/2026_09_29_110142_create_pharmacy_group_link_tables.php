<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pharmacy_group_product_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_group_id')->constrained('pharmacy_groups')->cascadeOnDelete();
            $table->foreignId('medicine_id')->nullable()->constrained('pharmacy_medicines')->nullOnDelete();
            $table->foreignId('potency_id')->nullable()->constrained('pharmacy_potencies')->nullOnDelete();
            $table->foreignId('packing_id')->nullable()->constrained('pharmacy_packings')->nullOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('pharmacy_companies')->nullOnDelete();
            $table->decimal('tax', 8, 2)->default(0);
            $table->string('hsn')->nullable();
            $table->timestamps();
        });

        Schema::create('pharmacy_group_potency_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pharmacy_group_id')->constrained('pharmacy_groups')->cascadeOnDelete();
            $table->foreignId('potency_id')->nullable()->constrained('pharmacy_potencies')->nullOnDelete();
            $table->decimal('tax', 8, 2)->default(0);
            $table->string('hsn')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacy_group_potency_links');
        Schema::dropIfExists('pharmacy_group_product_links');
    }
};
