<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pharmacy_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('hsn')->nullable();
            $table->string('type')->default('rate'); // rate|mrp
            $table->decimal('tax', 5, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacy_groups');
    }
};