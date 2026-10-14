<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pharmacy_enquiries', function (Blueprint $table) {
            $table->id();
            $table->date('enquiry_date')->nullable();
            $table->foreignId('pharmacy_customer_id')->nullable()->constrained('pharmacy_customers')->nullOnDelete();
            $table->string('phone_number')->nullable();
            $table->string('address')->nullable();
            $table->string('state')->default('draft');
            $table->timestamps();

            $table->index('state');
            $table->index('enquiry_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacy_enquiries');
    }
};
