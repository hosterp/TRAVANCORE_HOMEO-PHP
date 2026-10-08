<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_invoices', function (Blueprint $table) {
            $table->foreignId('pharmacy_doctor_id')->nullable()->after('responsible_person_id')->constrained('pharmacy_doctors')->nullOnDelete();
            $table->boolean('expiry_medicine')->default(false)->after('pharmacy_doctor_id');
        });
    }

    public function down(): void
    {
        Schema::table('customer_invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pharmacy_doctor_id');
            $table->dropColumn('expiry_medicine');
        });
    }
};
