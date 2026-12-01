<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_discounts', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->constrained('pharmacy_companies')->nullOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('pharmacy_groups')->nullOnDelete();
            $table->foreignId('potency_id')->nullable()->constrained('pharmacy_potencies')->nullOnDelete();
            $table->foreignId('packing_id')->nullable()->constrained('pharmacy_packings')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('customer_discounts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('company_id');
            $table->dropConstrainedForeignId('group_id');
            $table->dropConstrainedForeignId('potency_id');
            $table->dropConstrainedForeignId('packing_id');
        });
    }
};
