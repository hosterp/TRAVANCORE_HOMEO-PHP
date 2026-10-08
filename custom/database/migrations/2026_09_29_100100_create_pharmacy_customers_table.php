<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pharmacy_customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_credit_customer')->default(false);
            $table->decimal('credit_limit', 14, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacy_customers');
    }
};
