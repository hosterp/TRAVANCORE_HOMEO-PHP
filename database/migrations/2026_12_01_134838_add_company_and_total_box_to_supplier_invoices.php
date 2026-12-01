<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supplier_invoices', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('pharmacy_supplier_id')->constrained('pharmacy_companies')->nullOnDelete();
            $table->unsignedInteger('total_box')->nullable()->after('company_id');
        });
    }

    public function down(): void
    {
        Schema::table('supplier_invoices', function (Blueprint $table) {
            $table->dropForeign(['company_id']);
            $table->dropColumn(['company_id', 'total_box']);
        });
    }
};
